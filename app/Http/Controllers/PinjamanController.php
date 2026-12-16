<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Pinjaman;
use App\Models\PinjamanCicilan;
use App\Models\PinjamanPembayaran;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PinjamanController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', '');
        $pinjaman = Pinjaman::with(['karyawan.divisi', 'cicilan'])
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->orderByDesc('tanggal_pinjam')
            ->paginate(15)
            ->withQueryString();

        $karyawanList = Karyawan::where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $stats = [
            'aktif' => Pinjaman::where('status', 'aktif')->count(),
            'total_pinjaman' => Pinjaman::sum('jumlah_pinjaman'),
            'total_sisa' => Pinjaman::where('status', 'aktif')->sum('sisa_pinjaman'),
            'lunas' => Pinjaman::where('status', 'lunas')->count(),
        ];

        return view('operasional.pinjaman.index', compact('pinjaman', 'karyawanList', 'stats', 'status'));
    }

    public function show(Pinjaman $pinjaman)
    {
        $pinjaman->load(['karyawan.divisi', 'karyawan.jabatan', 'cicilan', 'pembayaran']);

        $rencanaList = $pinjaman->cicilan;
        $historiPembayaran = $pinjaman->pembayaran->isNotEmpty()
            ? $pinjaman->pembayaran
            : $rencanaList
                ->where('status', 'lunas')
                ->sortByDesc(fn ($c) => ($c->tanggal_bayar?->format('Y-m-d') ?? '0000-00-00') . '-' . str_pad((string) $c->id, 8, '0', STR_PAD_LEFT))
                ->values();

        $totalPinjaman = (int) $pinjaman->jumlah_pinjaman;
        $totalLunas = (int) $rencanaList->sum(fn ($c) => $c->status === 'lunas' ? $c->nominal : (int) ($c->nominal_terbayar ?? 0));
        $totalTerjadwal = (int) $rencanaList->sum(fn ($c) => max(0, (int) $c->nominal - ($c->status === 'lunas' ? (int) $c->nominal : (int) ($c->nominal_terbayar ?? 0))));
        $sisaTagihan = max(0, $totalPinjaman - $totalLunas);
        $persenLunas = $totalPinjaman > 0 ? min(100, (int) round(($totalLunas / $totalPinjaman) * 100)) : 0;
        $maxLunasKe = (int) ($rencanaList->where('status', 'lunas')->max('cicilan_ke') ?? 0);

        return view('operasional.pinjaman.show', compact(
            'pinjaman',
            'rencanaList',
            'historiPembayaran',
            'totalPinjaman',
            'totalLunas',
            'totalTerjadwal',
            'sisaTagihan',
            'persenLunas',
            'maxLunasKe'
        ));
    }

    public function store(Request $request)
    {
        Money::cleanRequest($request, ['jumlah_pinjaman', 'cicilan_per_bulan']);
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawan,id'],
            'tanggal_pinjam' => ['required', 'date'],
            'jumlah_pinjaman' => ['required', 'integer', 'min:1'],
            'tenor_bulan' => ['nullable', 'integer', 'min:1', 'max:120'],
            'cicilan_per_bulan' => ['nullable', 'integer', 'min:1'],
            'mulai_cicilan_bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'karyawan_id.required' => 'Karyawan wajib dipilih.',
            'jumlah_pinjaman.min' => 'Jumlah pinjaman minimal Rp 1.',
            'tenor_bulan.min' => 'Jumlah cicilan minimal 1 kali.',
            'mulai_cicilan_bulan.regex' => 'Format bulan mulai cicilan harus YYYY-MM.',
        ]);

        $jumlah = (int) $data['jumlah_pinjaman'];
        $tenor = !empty($data['tenor_bulan']) ? (int) $data['tenor_bulan'] : null;

        if ($tenor) {
            $cicilanPerBulan = (int) floor($jumlah / $tenor);
            if ($cicilanPerBulan < 1) {
                $cicilanPerBulan = 1;
            }
        } elseif (!empty($data['cicilan_per_bulan'])) {
            $cicilanPerBulan = (int) $data['cicilan_per_bulan'];
        } else {
            return back()->with('error', 'Isi berapa kali cicilan (tenor) terlebih dahulu.');
        }

        $mulaiBulan = $data['mulai_cicilan_bulan'] ?: substr($data['tanggal_pinjam'], 0, 7);

        DB::transaction(function () use ($data, $jumlah, $tenor, $cicilanPerBulan, $mulaiBulan) {
            $pinjaman = Pinjaman::create([
                'karyawan_id' => $data['karyawan_id'],
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'jumlah_pinjaman' => $jumlah,
                'cicilan_per_bulan' => $cicilanPerBulan,
                'mulai_cicilan_bulan' => $mulaiBulan,
                'sisa_pinjaman' => $jumlah,
                'status' => 'aktif',
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            $sisa = $jumlah;
            $cursor = Carbon::parse($mulaiBulan . '-01');
            $ke = 1;

            if ($tenor) {
                for ($ke = 1; $ke <= $tenor && $sisa > 0; $ke++) {
                    $nom = $ke === $tenor ? $sisa : min($cicilanPerBulan, $sisa);
                    PinjamanCicilan::create([
                        'pinjaman_id' => $pinjaman->id,
                        'cicilan_ke' => $ke,
                        'tanggal_bayar' => null,
                        'nominal' => $nom,
                        'periode_bulan' => $cursor->format('Y-m'),
                        'status' => 'terjadwal',
                        'keterangan' => "Cicilan ke-{$ke}",
                    ]);
                    $sisa -= $nom;
                    $cursor->addMonth();
                }
            } else {
                while ($sisa > 0 && $ke <= 120) {
                    $nom = min($cicilanPerBulan, $sisa);
                    PinjamanCicilan::create([
                        'pinjaman_id' => $pinjaman->id,
                        'cicilan_ke' => $ke,
                        'tanggal_bayar' => null,
                        'nominal' => $nom,
                        'periode_bulan' => $cursor->format('Y-m'),
                        'status' => 'terjadwal',
                        'keterangan' => "Cicilan ke-{$ke}",
                    ]);
                    $sisa -= $nom;
                    $cursor->addMonth();
                    $ke++;
                }
            }
        });

        return back()->with('success', 'Pinjaman & rencana cicilan bulanan berhasil dibuat.');
    }

    public function updateJadwalCicilan(Request $request, Pinjaman $pinjaman)
    {
        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.periode_bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'items.*.nominal' => ['required'],
            'items.*.keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        $totalLunas = (int) $pinjaman->cicilan()->where('status', 'lunas')->sum('nominal');
        $lunasCount = $pinjaman->cicilan()->where('status', 'lunas')->count();

        $cleanedItems = [];
        $totalTerjadwal = 0;
        foreach ($data['items'] ?? [] as $row) {
            $nom = (int) preg_replace('/[^0-9]/', '', (string) ($row['nominal'] ?? 0));
            if ($nom <= 0) {
                continue;
            }
            $totalTerjadwal += $nom;
            $cleanedItems[] = [
                'periode_bulan' => $row['periode_bulan'],
                'nominal' => $nom,
                'keterangan' => trim((string) ($row['keterangan'] ?? '')) ?: null,
            ];
        }

        if ($totalLunas + $totalTerjadwal !== (int) $pinjaman->jumlah_pinjaman) {
            $selisih = (int) $pinjaman->jumlah_pinjaman - ($totalLunas + $totalTerjadwal);
            return back()->with('error', 'Total cicilan (Lunas + Terjadwal) harus sama dengan jumlah pinjaman. Selisih: Rp ' . number_format(abs($selisih), 0, ',', '.'));
        }

        DB::transaction(function () use ($pinjaman, $cleanedItems, $lunasCount, $totalLunas) {
            $pinjaman->cicilan()->where('status', 'terjadwal')->delete();

            usort($cleanedItems, fn ($a, $b) => strcmp($a['periode_bulan'], $b['periode_bulan']));
            $ke = $lunasCount + 1;
            foreach ($cleanedItems as $item) {
                PinjamanCicilan::create([
                    'pinjaman_id' => $pinjaman->id,
                    'cicilan_ke' => $ke,
                    'tanggal_bayar' => null,
                    'nominal' => $item['nominal'],
                    'periode_bulan' => $item['periode_bulan'],
                    'status' => 'terjadwal',
                    'keterangan' => $item['keterangan'] ?: "Cicilan ke-{$ke}",
                ]);
                $ke++;
            }

            $sisaBaru = max(0, (int) $pinjaman->jumlah_pinjaman - $totalLunas);
            $pinjaman->update([
                'sisa_pinjaman' => $sisaBaru,
                'status' => $sisaBaru === 0 ? 'lunas' : 'aktif',
            ]);
        });

        return back()->with('success', 'Rincian jadwal cicilan per bulan berhasil disesuaikan.');
    }

    public function tandaiLunas(PinjamanCicilan $cicilan)
    {
        $pinjaman = $cicilan->pinjaman;
        if (!$pinjaman) {
            return back()->with('error', 'Data pinjaman tidak ditemukan.');
        }

        if ($cicilan->status !== 'lunas') {
            $sisaRow = max(0, (int) $cicilan->nominal - (int) ($cicilan->nominal_terbayar ?? 0));
            DB::transaction(function () use ($cicilan, $pinjaman, $sisaRow) {
                $cicilan->update([
                    'nominal_terbayar' => $cicilan->nominal,
                    'status' => 'lunas',
                    'tanggal_bayar' => now()->toDateString(),
                ]);
                if ($sisaRow > 0) {
                    PinjamanPembayaran::create([
                        'pinjaman_id' => $pinjaman->id,
                        'tanggal_bayar' => now()->toDateString(),
                        'nominal' => $sisaRow,
                        'keterangan' => "Pelunasan cicilan ke-{$cicilan->cicilan_ke} ({$cicilan->periode_bulan})",
                    ]);
                }
            });
        }

        $sisaBaru = $this->syncPinjamanBalance($pinjaman);

        return back()->with('success', "Cicilan bulan {$cicilan->periode_bulan} ditandai lunas. Sisa pinjaman: Rp " . number_format($sisaBaru, 0, ',', '.'));
    }

    public function batalLunas(PinjamanCicilan $cicilan)
    {
        $pinjaman = $cicilan->pinjaman;
        if (!$pinjaman) {
            return back()->with('error', 'Data pinjaman tidak ditemukan.');
        }

        if ($cicilan->status !== 'lunas') {
            return back()->with('error', 'Cicilan ini belum berstatus lunas.');
        }

        $adaBerikutnyaLunas = $pinjaman->cicilan()
            ->where('status', 'lunas')
            ->where('cicilan_ke', '>', (int) $cicilan->cicilan_ke)
            ->exists();

        if ($adaBerikutnyaLunas) {
            return back()->with('error', 'Tidak dapat membatalkan karena cicilan berikutnya sudah dibayar/lunas.');
        }

        $cicilan->update([
            'nominal_terbayar' => 0,
            'status' => 'terjadwal',
            'tanggal_bayar' => null,
        ]);

        $sisaBaru = $this->syncPinjamanBalance($pinjaman);

        return back()->with('success', "Status lunas cicilan bulan {$cicilan->periode_bulan} dibatalkan. Sisa pinjaman: Rp " . number_format($sisaBaru, 0, ',', '.'));
    }

    private function syncPinjamanBalance(Pinjaman $pinjaman): int
    {
        return self::syncBalance($pinjaman);
    }

    public static function syncBalance(Pinjaman $pinjaman): int
    {
        $totalTerbayar = (int) $pinjaman->cicilan()
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'lunas' THEN nominal ELSE nominal_terbayar END), 0) as total")
            ->value('total');
        $sisaBaru = max(0, (int) $pinjaman->jumlah_pinjaman - $totalTerbayar);
        $pinjaman->update([
            'sisa_pinjaman' => $sisaBaru,
            'status' => $sisaBaru === 0 ? 'lunas' : 'aktif',
        ]);

        return $sisaBaru;
    }

    public function bayarCicilan(Request $request, Pinjaman $pinjaman)
    {
        Money::cleanRequest($request, ['nominal']);
        $data = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'nominal' => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:300'],
        ], [
            'nominal.min' => 'Nominal cicilan minimal Rp 1.',
        ]);

        $bayar = min((int) $data['nominal'], (int) $pinjaman->sisa_pinjaman);
        if ($bayar <= 0) {
            return back()->with('error', 'Pinjaman sudah lunas.');
        }

        $sisaBaru = DB::transaction(function () use ($pinjaman, $data, $bayar) {
            $rem = $bayar;
            $rows = $pinjaman->cicilan()->orderBy('cicilan_ke')->orderBy('id')->get();
            $allocParts = [];

            if ($rows->isEmpty()) {
                PinjamanCicilan::create([
                    'pinjaman_id' => $pinjaman->id,
                    'cicilan_ke' => 1,
                    'tanggal_bayar' => $data['tanggal_bayar'],
                    'nominal' => $bayar,
                    'nominal_terbayar' => $bayar,
                    'periode_bulan' => substr($data['tanggal_bayar'], 0, 7),
                    'status' => 'lunas',
                    'keterangan' => $data['keterangan'] ?? 'Pembayaran cicilan',
                ]);
                $allocParts[] = 'Cicilan ke-1: Rp ' . number_format($bayar, 0, ',', '.') . ' (Lunas)';
            } else {
                $allocParts = $this->allocatePaymentFifo($rows, $rem, $data['tanggal_bayar']);
            }

            $userKet = trim((string) ($data['keterangan'] ?? ''));
            $autoKet = implode(', ', $allocParts);
            if ($userKet !== '' && !in_array(strtolower($userKet), ['pembayaran cicilan', 'cicilan bulanan'], true)) {
                $finalKet = $autoKet !== '' ? "{$userKet} — {$autoKet}" : $userKet;
            } else {
                $finalKet = $autoKet ?: 'Pembayaran cicilan';
            }

            PinjamanPembayaran::create([
                'pinjaman_id' => $pinjaman->id,
                'tanggal_bayar' => $data['tanggal_bayar'],
                'nominal' => $bayar,
                'keterangan' => mb_substr($finalKet, 0, 500),
            ]);

            return $this->syncPinjamanBalance($pinjaman);
        });

        return back()->with('success', 'Pembayaran Rp ' . number_format($bayar, 0, ',', '.') . ' dialokasikan ke cicilan. Sisa pinjaman: Rp ' . number_format($sisaBaru, 0, ',', '.'));
    }

    public function generatePotongGaji(Request $request)
    {
        $data = $request->validate([
            'periode_bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'tanggal_bayar' => ['required', 'date'],
        ]);

        $bulan = $data['periode_bulan'];
        $tglBayar = $data['tanggal_bayar'];

        $res = self::processPotongGaji($bulan, $tglBayar);

        if ($res['count_pinjaman'] === 0) {
            return back()->with('error', "Tidak ada sisa cicilan terjadwal untuk periode {$bulan}.");
        }

        return back()->with('success', "Berhasil generate potong gaji {$bulan} untuk {$res['count_pinjaman']} pinjaman (Total Rp " . number_format($res['total_nominal'], 0, ',', '.') . ').');
    }

    public static function processPotongGaji(string $bulan, string $tglBayar, ?int $karyawanId = null): array
    {
        $dueRows = PinjamanCicilan::with('pinjaman')
            ->where('periode_bulan', $bulan)
            ->where('status', '!=', 'lunas')
            ->whereHas('pinjaman', function ($q) use ($karyawanId) {
                $q->where('status', 'aktif');
                if ($karyawanId !== null) {
                    $q->where('karyawan_id', $karyawanId);
                }
            })
            ->orderBy('cicilan_ke')
            ->get();

        if ($dueRows->isEmpty()) {
            return ['count_pinjaman' => 0, 'total_nominal' => 0];
        }

        $countPinjaman = 0;
        $totalNominal = 0;

        $run = function () use ($dueRows, $bulan, $tglBayar, &$countPinjaman, &$totalNominal) {
            foreach ($dueRows->groupBy('pinjaman_id') as $group) {
                $pinjaman = $group->first()->pinjaman;
                if (!$pinjaman) {
                    continue;
                }

                $parts = [];
                $sumBayar = 0;
                foreach ($group as $row) {
                    $sudah = (int) ($row->nominal_terbayar ?? 0);
                    $sisaRow = max(0, (int) $row->nominal - $sudah);
                    if ($sisaRow <= 0) {
                        continue;
                    }
                    $row->update([
                        'nominal_terbayar' => $row->nominal,
                        'status' => 'lunas',
                        'tanggal_bayar' => $tglBayar,
                    ]);
                    $sumBayar += $sisaRow;
                    $parts[] = 'Cicilan ke-' . ($row->cicilan_ke ?: '?') . ': Rp ' . number_format($sisaRow, 0, ',', '.') . ' (Lunas)';
                }

                if ($sumBayar <= 0) {
                    continue;
                }

                PinjamanPembayaran::create([
                    'pinjaman_id' => $pinjaman->id,
                    'tanggal_bayar' => $tglBayar,
                    'nominal' => $sumBayar,
                    'sumber' => 'potong_gaji',
                    'periode_gaji' => $bulan,
                    'keterangan' => mb_substr("Potong Gaji {$bulan} — " . implode(', ', $parts), 0, 500),
                ]);

                self::syncBalance($pinjaman);
                $countPinjaman++;
                $totalNominal += $sumBayar;
            }
        };

        if (DB::transactionLevel() > 0) {
            $run();
        } else {
            DB::transaction($run);
        }

        return ['count_pinjaman' => $countPinjaman, 'total_nominal' => $totalNominal];
    }

    public function destroyPembayaran(PinjamanPembayaran $pembayaran)
    {
        $pinjaman = $pembayaran->pinjaman;
        if (!$pinjaman) {
            return back()->with('error', 'Data pinjaman tidak ditemukan.');
        }

        $tglStr = $pembayaran->tanggal_bayar?->format('Y-m-d') ?? '0000-00-00';
        $adaBerikutnya = $pinjaman->pembayaran()
            ->where(function ($q) use ($tglStr, $pembayaran) {
                $q->whereDate('tanggal_bayar', '>', $tglStr)
                  ->orWhere(function ($q2) use ($tglStr, $pembayaran) {
                      $q2->whereDate('tanggal_bayar', '=', $tglStr)
                         ->where('id', '>', $pembayaran->id);
                  });
            })
            ->exists();

        if ($adaBerikutnya) {
            return back()->with('error', 'Tidak dapat menghapus karena sudah ada pembayaran berikutnya.');
        }

        $sisaBaru = DB::transaction(function () use ($pinjaman, $pembayaran) {
            $pembayaran->delete();

            $rows = $pinjaman->cicilan()->orderBy('cicilan_ke')->orderBy('id')->get();
            foreach ($rows as $r) {
                $r->update([
                    'nominal_terbayar' => 0,
                    'status' => 'terjadwal',
                    'tanggal_bayar' => null,
                ]);
            }

            $remainingPayments = $pinjaman->pembayaran()
                ->orderBy('tanggal_bayar')
                ->orderBy('id')
                ->get();

            foreach ($remainingPayments as $pay) {
                $this->allocatePaymentFifo($rows, (int) $pay->nominal, $pay->tanggal_bayar?->format('Y-m-d') ?? now()->toDateString());
            }

            return $this->syncPinjamanBalance($pinjaman);
        });

        return back()->with('success', 'Pembayaran terakhir berhasil dihapus. Sisa pinjaman: Rp ' . number_format($sisaBaru, 0, ',', '.'));
    }

    private function allocatePaymentFifo($rows, int $amount, string $tanggalBayar): array
    {
        $rem = $amount;
        $parts = [];
        foreach ($rows as $row) {
            if ($rem <= 0) {
                break;
            }
            $sudah = $row->status === 'lunas' ? (int) $row->nominal : (int) ($row->nominal_terbayar ?? 0);
            $butuh = max(0, (int) $row->nominal - $sudah);
            if ($butuh <= 0) {
                continue;
            }
            $alokasi = min($rem, $butuh);
            $newPaid = $sudah + $alokasi;
            $rowLunas = $newPaid >= (int) $row->nominal;
            $row->update([
                'nominal_terbayar' => $newPaid,
                'status' => $rowLunas ? 'lunas' : 'sebagian',
                'tanggal_bayar' => $rowLunas ? $tanggalBayar : $row->tanggal_bayar,
            ]);
            $parts[] = 'Cicilan ke-' . ($row->cicilan_ke ?: '?') . ': Rp ' . number_format($alokasi, 0, ',', '.') . ' (' . ($rowLunas ? 'Lunas' : 'Sebagian') . ')';
            $rem -= $alokasi;
        }

        return $parts;
    }

    public function destroy(Pinjaman $pinjaman)
    {
        $pinjaman->delete();
        return back()->with('success', 'Data pinjaman berhasil dihapus.');
    }
}
