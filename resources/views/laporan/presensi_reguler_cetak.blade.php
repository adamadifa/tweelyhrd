<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Presensi Staff &amp; Content Creator</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 16px;
            font-size: 11px;
            line-height: 1.4;
        }
        .no-print {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        .btn-print { background: #C2185B; color: #fff; border: none; padding: 7px 14px; border-radius: 6px; font-weight: 700; font-size: 12px; cursor: pointer; }
        .btn-close { background: #fff; color: #334155; border: 1px solid #cbd5e1; padding: 7px 14px; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer; }
        .doc-header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .doc-title { font-size: 16px; font-weight: 800; margin: 0; }
        .doc-sub { font-size: 11px; color: #475569; margin-top: 2px; }
        .doc-meta { text-align: right; font-size: 11px; color: #334155; }
        h2 { font-size: 12px; font-weight: 800; margin: 14px 0 6px; text-transform: uppercase; letter-spacing: 0.03em; color: #334155; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        th { background: #f1f5f9; font-weight: 700; font-size: 10px; text-transform: uppercase; text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .footer-sign { margin-top: 18px; display: flex; justify-content: space-between; font-size: 10.5px; color: #475569; }
        @media print {
            body { padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @php $karFilterObj = $karyawanId ? $allKaryawan->firstWhere('id', (int) $karyawanId) : null; @endphp

    <div class="no-print">
        <span style="font-weight: 600; color: #475569;">Pratinjau Cetak Laporan Presensi Staff &amp; CC</span>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
            <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="doc-header">
        <div>
            <h1 class="doc-title">LAPORAN PRESENSI STAFF KANTOR &amp; CONTENT CREATOR</h1>
            <div class="doc-sub">
                {{ $general_setting->nama_perusahaan ?? 'CV Tweely Jaya Group' }}
                · Kategori: <strong>{{ $kategori === 'cc' ? 'Content Creator' : ($kategori === 'staff' ? 'Manajemen / Staff' : 'Semua Kategori') }}</strong>
                @if($karFilterObj) · Karyawan: <strong>{{ $karFilterObj->nama_lengkap }}</strong> @endif
            </div>
        </div>
        <div class="doc-meta">
            <div><strong>Periode:</strong> {{ $start->translatedFormat('F Y') }}</div>
            <div>Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
        </div>
    </div>

    @php
        $statusShortCetak = [
            'hadir' => 'H',
            'setengah_hari' => '½',
            'izin' => 'I',
            'sakit' => 'S',
            'cuti' => 'C',
            'alpha' => 'A',
        ];
    @endphp
    <h2>
        1. Matriks Detail Presensi {{ $start->translatedFormat('F Y') }}
        <span style="font-weight: 500; font-size: 9px; text-transform: none;">
            (Sub-kolom per tanggal: Jadwal, St = Status, Masuk, Pulang, Telat, Poin)
        </span>
    </h2>

    <div style="overflow-x: auto; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 14px;">
        <table style="font-size: 11px; margin-bottom: 0; width: max-content; min-width: 100%; border: none;">
            <thead>
                <tr>
                    <th rowspan="2" style="position: sticky; left: 0; z-index: 3; background: #f1f5f9; min-width: 155px; vertical-align: middle; border-right: 2px solid #94a3b8; padding: 7px 10px; font-size: 11px;">Karyawan</th>
                    @foreach($days as $day)
                        <th colspan="6" class="text-center" style="padding: 6px 6px; font-size: 11px; border-left: 1px solid #94a3b8; {{ $day->isSunday() ? 'background:#fee2e2;color:#991b1b;' : '' }}">
                            {{ $day->format('d') }} {{ $day->translatedFormat('D') }}
                        </th>
                    @endforeach
                    <th rowspan="2" class="text-center" style="position: sticky; right: 306px; z-index: 3; background: #f1f5f9; width: 30px; min-width: 30px; padding: 6px 2px; border-left: 2px solid #94a3b8; box-shadow: -3px 0 6px -3px rgba(15,23,42,0.12);">H</th>
                    <th rowspan="2" class="text-center" style="position: sticky; right: 278px; z-index: 3; background: #f1f5f9; width: 28px; min-width: 28px; padding: 6px 2px;">½</th>
                    <th rowspan="2" class="text-center" style="position: sticky; right: 250px; z-index: 3; background: #f1f5f9; width: 28px; min-width: 28px; padding: 6px 2px;">I</th>
                    <th rowspan="2" class="text-center" style="position: sticky; right: 222px; z-index: 3; background: #f1f5f9; width: 28px; min-width: 28px; padding: 6px 2px;">S</th>
                    <th rowspan="2" class="text-center" style="position: sticky; right: 194px; z-index: 3; background: #f1f5f9; width: 28px; min-width: 28px; padding: 6px 2px;">C</th>
                    <th rowspan="2" class="text-center" style="position: sticky; right: 166px; z-index: 3; background: #f1f5f9; width: 28px; min-width: 28px; padding: 6px 2px;">A</th>
                    <th rowspan="2" class="text-center" style="position: sticky; right: 112px; z-index: 3; background: #f1f5f9; width: 54px; min-width: 54px; padding: 6px 4px;">Telat</th>
                    <th rowspan="2" class="text-center" style="position: sticky; right: 58px; z-index: 3; background: #f1f5f9; width: 54px; min-width: 54px; padding: 6px 4px;">Lembur</th>
                    <th rowspan="2" class="text-right" style="position: sticky; right: 0; z-index: 3; background: #f1f5f9; width: 58px; min-width: 58px; padding: 6px 8px;">Poin</th>
                </tr>
                <tr>
                    @foreach($days as $day)
                        @php $sunStyle = $day->isSunday() ? 'background:#fef2f2;color:#991b1b;' : ''; @endphp
                        <th class="text-center" style="padding: 4px 7px; font-size: 10px; border-left: 1px solid #94a3b8; {{ $sunStyle }}">Jadwal</th>
                        <th class="text-center" style="padding: 4px 6px; font-size: 10px; {{ $sunStyle }}">St</th>
                        <th class="text-center" style="padding: 4px 7px; font-size: 10px; {{ $sunStyle }}">Masuk</th>
                        <th class="text-center" style="padding: 4px 7px; font-size: 10px; {{ $sunStyle }}">Pulang</th>
                        <th class="text-center" style="padding: 4px 6px; font-size: 10px; {{ $sunStyle }}">Telat</th>
                        <th class="text-center" style="padding: 4px 6px; font-size: 10px; {{ $sunStyle }}">Poin</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rekapKaryawan as $r)
                    @php
                        $kar = $r['karyawan'];
                        $jadwalStr = $kar->isContentCreator() ? "{$ccJamMasuk}–{$ccJamPulang}" : "{$staffJamMasuk}–{$staffJamPulang}";
                    @endphp
                    <tr>
                        <td style="position: sticky; left: 0; z-index: 2; background: #ffffff; white-space: nowrap; padding: 6px 10px; border-right: 2px solid #94a3b8;">
                            <strong style="font-size: 11.5px;">{{ $kar->nama_lengkap }}</strong><br>
                            <span style="font-size: 10px; color: #64748b;">{{ $kar->nik }} · {{ $kar->isContentCreator() ? 'CC' : ($kar->jabatan?->nama_jabatan ?? 'Manajemen') }}</span>
                        </td>
                        @foreach($days as $day)
                            @php
                                $tglStr = $day->format('Y-m-d');
                                $sch = $jadwalMatrix[$kar->id][$tglStr] ?? null;
                                $p = $presensiMatrix[$kar->id][$tglStr] ?? null;
                                $pn = $poinMatrix[$kar->id][$tglStr] ?? 0;
                                if ($p?->jamKerja) {
                                    $schText = substr($p->jamKerja->jam_masuk, 0, 5) . '–' . substr($p->jamKerja->jam_pulang, 0, 5);
                                } elseif ($sch) {
                                    $schText = $sch['is_libur'] ? 'Libur' : ($sch['jam_masuk'] . '–' . $sch['jam_pulang']);
                                } else {
                                    $schText = $day->isSunday() ? 'Libur' : $jadwalStr;
                                }
                                $kode = $p ? ($statusShortCetak[$p->status] ?? '?') : '-';
                                $inStr = $p?->jam_masuk ? substr($p->jam_masuk, 0, 5) : '';
                                $outStr = $p?->jam_pulang ? substr($p->jam_pulang, 0, 5) : '';
                                $sunBg = ($sch['is_libur'] ?? $day->isSunday()) ? 'background:#fef2f2;' : '';
                            @endphp
                            <td class="text-center" style="padding: 5px 7px; font-size: 10px; color: #475569; white-space: nowrap; border-left: 1px solid #cbd5e1; {{ $sunBg }}">
                                {{ $schText }}
                            </td>
                            <td class="text-center" style="padding: 5px 6px; font-size: 11px; {{ $sunBg }} {{ $p && $p->status === 'alpha' ? 'color:#be123c;font-weight:700;' : ($p ? 'font-weight:700;' : 'color:#cbd5e1;') }}">
                                {{ $kode }}
                            </td>
                            <td class="text-center" style="padding: 5px 7px; font-size: 10.5px; white-space: nowrap; {{ $sunBg }} {{ $inStr ? '' : 'color:#cbd5e1;' }}">
                                {{ $inStr ?: '-' }}
                            </td>
                            <td class="text-center" style="padding: 5px 7px; font-size: 10.5px; white-space: nowrap; {{ $sunBg }} {{ $outStr ? '' : 'color:#cbd5e1;' }}">
                                {{ $outStr ?: '-' }}
                            </td>
                            <td class="text-center" style="padding: 5px 6px; font-size: 10.5px; white-space: nowrap; {{ $sunBg }} {{ ($p?->menit_telat ?? 0) > 0 ? 'color:#be123c;font-weight:700;' : 'color:#94a3b8;' }}">
                                {{ ($p?->menit_telat ?? 0) > 0 ? $p->menit_telat . ' mnt' : '-' }}
                            </td>
                            <td class="text-center" style="padding: 5px 6px; font-size: 10.5px; white-space: nowrap; {{ $sunBg }} {{ $pn > 0 ? 'color:#be123c;font-weight:700;' : 'color:#94a3b8;' }}">
                                {{ $pn > 0 ? $pn . ' poin' : '-' }}
                            </td>
                        @endforeach
                        <td class="text-center" style="position: sticky; right: 306px; z-index: 2; background: #f8fafc; width: 30px; min-width: 30px; padding: 5px 2px; border-left: 2px solid #94a3b8; box-shadow: -3px 0 6px -3px rgba(15,23,42,0.12);"><strong>{{ $r['hadir'] }}</strong></td>
                        <td class="text-center" style="position: sticky; right: 278px; z-index: 2; background: #f8fafc; width: 28px; min-width: 28px; padding: 5px 2px;">{{ $r['setengah_hari'] }}</td>
                        <td class="text-center" style="position: sticky; right: 250px; z-index: 2; background: #f8fafc; width: 28px; min-width: 28px; padding: 5px 2px;">{{ $r['izin'] }}</td>
                        <td class="text-center" style="position: sticky; right: 222px; z-index: 2; background: #f8fafc; width: 28px; min-width: 28px; padding: 5px 2px;">{{ $r['sakit'] }}</td>
                        <td class="text-center" style="position: sticky; right: 194px; z-index: 2; background: #f8fafc; width: 28px; min-width: 28px; padding: 5px 2px;">{{ $r['cuti'] }}</td>
                        <td class="text-center" style="position: sticky; right: 166px; z-index: 2; background: #f8fafc; width: 28px; min-width: 28px; padding: 5px 2px;">{{ $r['alpha'] }}</td>
                        <td class="text-center" style="position: sticky; right: 112px; z-index: 2; background: #f8fafc; width: 54px; min-width: 54px; padding: 5px 4px; white-space: nowrap;">{{ $r['total_menit_telat'] }} mnt</td>
                        <td class="text-center" style="position: sticky; right: 58px; z-index: 2; background: #f8fafc; width: 54px; min-width: 54px; padding: 5px 4px; white-space: nowrap;">{{ $r['total_menit_lembur'] }} mnt</td>
                        <td class="text-right" style="position: sticky; right: 0; z-index: 2; background: #f8fafc; width: 58px; min-width: 58px; padding: 5px 8px; white-space: nowrap;"><strong>{{ $r['total_poin'] }} poin</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ (count($days) * 6) + 10 }}" class="text-center">Belum ada data karyawan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @php $secNo = 2; @endphp
    @if($ccWeeklySummary->isNotEmpty())
        <h2>{{ $secNo++ }}. Rekap Mingguan Content Creator (Target {{ $ccEval['target_minggu'] }} Hr/Mgg)</h2>
        <table>
            <thead>
                <tr>
                    <th>Content Creator</th>
                    @foreach($ccEval['weeks'] as $w)
                        <th class="text-center">{{ $w['label'] }}</th>
                    @endforeach
                    <th class="text-center">Kurang</th>
                    <th class="text-center">Lebih</th>
                </tr>
            </thead>
            <tbody>
                @foreach($ccWeeklySummary as $row)
                    <tr>
                        <td><strong>{{ $row['karyawan']->nama_lengkap }}</strong></td>
                        @foreach($row['mingguan'] as $m)
                            <td class="text-center">{{ $m['target'] === null ? $m['hadir'] . ' hr' : $m['hadir'] . '/' . $m['target'] . ' hr' }}</td>
                        @endforeach
                        <td class="text-center">{{ $row['total_kurang'] }} hr</td>
                        <td class="text-center">+{{ $row['total_lebih'] }} hr</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>{{ $secNo++ }}. Rincian Poin Pelanggaran &amp; Keterlambatan ({{ $stats['total_poin'] }} Poin / -Rp {{ number_format($stats['total_potongan_poin'], 0, ',', '.') }})</h2>
    <table style="font-size: 9.5px;">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Karyawan</th>
                <th>Sumber</th>
                <th>Pelanggaran / Keterangan</th>
                <th class="text-center">Poin</th>
                <th class="text-right">Potongan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($poinList as $pt)
                <tr>
                    <td>{{ $pt->tanggal?->format('d/m/Y') ?? '-' }}</td>
                    <td><strong>{{ $pt->karyawan->nama_lengkap ?? '-' }}</strong></td>
                    <td>{{ str_replace('_', ' ', ucfirst($pt->sumber)) }}</td>
                    <td>{{ $pt->masterPelanggaran?->nama_pelanggaran ? $pt->masterPelanggaran->nama_pelanggaran . ' · ' : '' }}{{ $pt->keterangan ?? '-' }}</td>
                    <td class="text-center" style="color:#be123c;font-weight:700;">{{ $pt->poin }}</td>
                    <td class="text-right" style="color:#be123c;font-weight:700;">-Rp {{ number_format($pt->nilai_rupiah, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center" style="color:#64748b;">Tidak ada catatan poin pelanggaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-sign">
        <span>Total Hadir: <strong>{{ $stats['hadir'] }} hari</strong> · Total Poin: <strong>{{ $stats['total_poin'] }} poin</strong></span>
        <span>Mengetahui, HRD / Leader Operasional</span>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>
