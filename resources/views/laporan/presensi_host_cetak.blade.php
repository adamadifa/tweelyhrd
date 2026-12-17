<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Presensi Host Live</title>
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
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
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
    @php $hostFilterObj = $karyawanId ? $hosts->firstWhere('id', (int) $karyawanId) : null; @endphp

    <div class="no-print">
        <span style="font-weight: 600; color: #475569;">Pratinjau Cetak Laporan Presensi Host Live</span>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
            <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="doc-header">
        <div>
            <h1 class="doc-title">LAPORAN PRESENSI HOST LIVE</h1>
            <div class="doc-sub">
                {{ $general_setting->nama_perusahaan ?? 'CV Tweely Jaya Group' }}
                · Platform: <strong>{{ $platform ? strtoupper($platform) : 'Semua Platform' }}</strong>
                @if($hostFilterObj) · Host: <strong>{{ $hostFilterObj->nama_lengkap }}</strong> @endif
            </div>
        </div>
        <div class="doc-meta">
            <div><strong>Periode:</strong> {{ $start->translatedFormat('F Y') }}</div>
            <div>Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
        </div>
    </div>

    <h2>1. Rekapitulasi Per Host</h2>
    <table>
        <thead>
            <tr>
                <th>Host Live</th>
                <th class="text-center">Dijadwalkan</th>
                <th class="text-center">Hadir</th>
                <th class="text-center">Penuh</th>
                <th class="text-center">Pulang Cepat</th>
                <th class="text-center">Kosong</th>
                <th class="text-center">Rasio</th>
                <th class="text-center">Telat</th>
                <th class="text-center">Poin Pelanggaran</th>
                <th class="text-center">Total Durasi</th>
                <th class="text-right">Total Upah Sesi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rekapHost as $r)
                @php
                    $kar = $r['karyawan'];
                    $c = $kar->badgeColor();
                    $jam = intdiv($r['total_durasi'], 60);
                    $mnt = $r['total_durasi'] % 60;
                @endphp
                <tr>
                    <td style="border-left: 3px solid {{ $c }}; background: {{ $c }}12;">
                        <strong>{{ $kar->nama_lengkap }}</strong> <span style="color: #64748b; font-size: 10px;">({{ $kar->nik }})</span>
                    </td>
                    <td class="text-center">
                        {{ $r['dijadwalkan'] }}
                        @if(($r['dibackup'] ?? 0) > 0)
                            <div style="font-size: 9px; color: #b45309;">Dibackup: {{ $r['dibackup'] }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        <strong>{{ $r['hadir'] }}</strong>
                        @if(($r['backup_sesi'] ?? 0) > 0)
                            <div style="font-size: 9px; color: #0369a1;">+{{ $r['backup_sesi'] }} Backup</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $r['penuh'] }}</td>
                    <td class="text-center">{{ $r['pulang_cepat_sakit'] + $r['pulang_cepat_lain'] }}</td>
                    <td class="text-center">{{ $r['kosong'] }}</td>
                    <td class="text-center"><strong>{{ number_format($r['rasio'], 1, ',', '.') }}%</strong></td>
                    <td class="text-center">{{ $r['total_menit_telat'] }} mnt ({{ $r['sesi_telat'] }}x)</td>
                    <td class="text-center">{{ $r['total_poin'] }} poin (-Rp {{ number_format($r['total_potongan_poin'], 0, ',', '.') }})</td>
                    <td class="text-center">{{ $jam }}j {{ $mnt }}m</td>
                    <td class="text-right"><strong>Rp {{ number_format($r['total_upah'], 0, ',', '.') }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($poinList->isNotEmpty())
        <h2>2. Rincian Poin Pelanggaran ({{ $stats['total_poin'] }} Poin / -Rp {{ number_format($stats['total_potongan_poin'], 0, ',', '.') }})</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Host Live</th>
                    <th>Sumber</th>
                    <th>Pelanggaran / Keterangan</th>
                    <th class="text-center">Poin</th>
                    <th class="text-right">Potongan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($poinList as $pt)
                    <tr>
                        <td>{{ $pt->tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td><strong>{{ $pt->karyawan->nama_lengkap ?? '-' }}</strong></td>
                        <td>{{ str_replace('_', ' ', ucfirst($pt->sumber)) }}</td>
                        <td>{{ $pt->masterPelanggaran?->nama_pelanggaran ? $pt->masterPelanggaran->nama_pelanggaran . ' · ' : '' }}{{ $pt->keterangan ?? '-' }}</td>
                        <td class="text-center"><strong>{{ $pt->poin }}</strong></td>
                        <td class="text-right">-Rp {{ number_format($pt->nilai_rupiah, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>{{ $poinList->isNotEmpty() ? '3' : '2' }}. Rincian Sesi Presensi ({{ $sessions->count() }} Sesi)</h2>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Host Live</th>
                <th>Platform &amp; Shift</th>
                <th class="text-center">Check-in / Out</th>
                <th class="text-center">Durasi</th>
                <th class="text-center">Telat</th>
                <th class="text-center">Status</th>
                <th class="text-right">Upah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sessions as $s)
                @php
                    $isBackupSesi = $s->schedule && (int) $s->schedule->karyawan_id !== (int) $s->karyawan_id;
                @endphp
                <tr>
                    <td>{{ $s->tanggal->format('d/m/Y') }}</td>
                    <td>
                        <strong>{{ $s->karyawan->nama_lengkap ?? '-' }}</strong>
                        @if($isBackupSesi)
                            <div style="font-size: 9px; color: #b45309;">Backup: {{ $s->schedule->karyawan->nama_lengkap ?? '-' }}</div>
                        @endif
                    </td>
                    <td style="text-transform: uppercase;">{{ $s->platform }} · Shift {{ $s->shift->shift_ke ?? '-' }}</td>
                    <td class="text-center">{{ $s->jam_checkin?->format('H:i') ?? '--:--' }} – {{ $s->jam_checkout?->format('H:i') ?? 'Live' }}</td>
                    <td class="text-center">{{ $s->durasi_menit_aktual }} mnt</td>
                    <td class="text-center">{{ $s->menit_telat }} mnt</td>
                    <td class="text-center">{{ str_replace('_', ' ', ucfirst($s->status_selesai)) }}</td>
                    <td class="text-right">Rp {{ number_format($s->upah_terhitung, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center">Belum ada sesi presensi host pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-sign">
        <span>Total Upah Sesi: <strong>Rp {{ number_format($stats['total_upah'], 0, ',', '.') }}</strong></span>
        <span>Mengetahui, HRD / Leader Operasional</span>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>
