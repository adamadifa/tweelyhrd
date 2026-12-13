<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Jadwal Host Live</title>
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
            gap: 8px;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }
        .btn-print {
            background: #C2185B;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
        }
        .btn-close {
            background: #fff;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 7px 14px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
        }
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .doc-title { font-size: 16px; font-weight: 800; margin: 0; letter-spacing: -0.01em; }
        .doc-sub { font-size: 11px; color: #475569; margin-top: 2px; }
        .doc-meta { text-align: right; font-size: 11px; color: #334155; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
            text-align: left;
        }
        th {
            background: #f1f5f9;
            font-weight: 700;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: center;
        }
        .shift-col {
            background: #f8fafc;
            font-weight: 700;
            width: 120px;
            white-space: nowrap;
        }
        .shift-time { font-size: 10px; font-weight: 500; color: #64748b; }
        .host-name { font-weight: 700; color: #0f172a; }
        .backup-note {
            display: inline-block;
            margin-top: 3px;
            padding: 1px 5px;
            border-radius: 4px;
            background: #fef3c7;
            color: #92400e;
            font-size: 9.5px;
            font-weight: 700;
        }
        .empty-cell { color: #94a3b8; text-align: center; font-style: italic; }
        .summary-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 8px 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            font-size: 11px;
        }
        .footer-sign {
            margin-top: 18px;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            color: #475569;
        }
        @media print {
            body { padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @php
        $platformObj = $platforms->firstWhere('kode', $activePlatform);
        $hostFilterObj = $karyawanId ? $hosts->firstWhere('id', (int) $karyawanId) : null;
    @endphp

    <div class="no-print">
        <span style="font-weight: 600; color: #475569;">Pratinjau Cetak Jadwal Host Live</span>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
            <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="doc-header">
        <div>
            <h1 class="doc-title">
                {{ $viewMode === 'roster' ? 'ROSTER JADWAL MINGGUAN HOST LIVE' : 'DAFTAR JADWAL HARIAN HOST LIVE' }}
            </h1>
            <div class="doc-sub">
                {{ $general_setting->nama_perusahaan ?? 'CV Tweely Jaya Group' }}
                · Platform: <strong>{{ $viewMode === 'roster' ? ($platformObj?->nama ?? strtoupper($activePlatform)) : ($platform ? strtoupper($platform) : 'Semua Platform') }}</strong>
                @if($hostFilterObj) · Filter Host: <strong>{{ $hostFilterObj->nama_lengkap }}</strong> @endif
            </div>
        </div>
        <div class="doc-meta">
            <div>
                <strong>Periode:</strong>
                @if($viewMode === 'roster')
                    {{ $weekStart->translatedFormat('d M') }} – {{ $weekEnd->translatedFormat('d M Y') }}
                @else
                    {{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}
                @endif
            </div>
            <div>Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
        </div>
    </div>

    @if($viewMode === 'roster')
        <table>
            <thead>
                <tr>
                    <th class="shift-col" style="text-align: left;">Shift &amp; Jam</th>
                    @foreach($weekDays as $day)
                        <th>
                            {{ $day->translatedFormat('D') }}<br>
                            <span style="font-weight: 500;">{{ $day->format('d/m/Y') }}</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($shifts as $sh)
                    <tr>
                        <td class="shift-col">
                            Shift {{ $sh->shift_ke }}<br>
                            <span class="shift-time">{{ substr($sh->jam_mulai, 0, 5) }} – {{ substr($sh->jam_selesai, 0, 5) }}</span>
                        </td>
                        @foreach($weekDays as $day)
                            @php
                                $sc = $rosterMap->get($day->format('Y-m-d') . '_' . $sh->id);
                                $scColor = $sc?->karyawan?->badgeColor();
                            @endphp
                            <td @if($sc && $scColor) style="background-color: {{ $scColor }}1F; border-left: 3px solid {{ $scColor }};" @endif>
                                @if($sc)
                                    <div class="host-name" style="display: flex; align-items: center; gap: 5px;">
                                        @if($scColor)<span style="width: 7px; height: 7px; border-radius: 999px; background-color: {{ $scColor }}; display: inline-block; flex-shrink: 0;"></span>@endif
                                        <span>{{ $sc->karyawan->nama_lengkap ?? '-' }}</span>
                                    </div>
                                    @if($sc->backup_tipe !== 'none')
                                        <span class="backup-note">
                                            Backup{{ $sc->backupOleh ? ': ' . $sc->backupOleh->nama_lengkap : ' (' . str_replace('_', ' ', $sc->backup_tipe) . ')' }}
                                        </span>
                                    @endif
                                    @if($sc->catatan)
                                        <div style="font-size: 9.5px; color: #64748b; margin-top: 2px;">{{ $sc->catatan }}</div>
                                    @endif
                                @else
                                    <div class="empty-cell">-</div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="summary-bar">
            <strong>Beban Shift Minggu Ini:</strong>
            @foreach($hosts as $h)
                @php $hc = $h->badgeColor(); @endphp
                <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; background: {{ $hc }}1A; border: 1px solid {{ $hc }}55;">
                    <span style="width: 7px; height: 7px; border-radius: 999px; background: {{ $hc }}; display: inline-block;"></span>
                    <span>{{ $h->nama_lengkap }}: <strong>{{ $hostCounts[$h->id] ?? 0 }} shift</strong></span>
                </span>
            @endforeach
        </div>
    @else
        <table>
            <thead>
                <tr>
                    <th>Platform</th>
                    <th>Shift &amp; Jam</th>
                    <th>Host Utama</th>
                    <th>Backup Oleh</th>
                    <th>Status</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schedules as $sc)
                    <tr>
                        <td style="font-weight: 700; text-transform: uppercase;">{{ $sc->platform }}</td>
                        <td>Shift {{ $sc->shift->shift_ke ?? '-' }} ({{ substr($sc->shift->jam_mulai ?? '', 0, 5) }}–{{ substr($sc->shift->jam_selesai ?? '', 0, 5) }})</td>
                        <td class="host-name">{{ $sc->karyawan->nama_lengkap ?? '-' }}</td>
                        <td>
                            @if($sc->backup_tipe !== 'none')
                                {{ str_replace('_', ' ', ucfirst($sc->backup_tipe)) }}{{ $sc->backupOleh ? ': ' . $sc->backupOleh->nama_lengkap : '' }}
                            @else
                                -
                            @endif
                        </td>
                        <td style="text-align: center;">{{ ucfirst($sc->status) }}</td>
                        <td>{{ $sc->catatan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-cell">Belum ada jadwal pada tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="footer-sign">
        <span>Total Slot: <strong>{{ $viewMode === 'roster' ? $rosterMap->count() : $schedules->count() }}</strong></span>
        <span>Mengetahui, HRD / Leader Operasional</span>
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () { window.print(); }, 250);
        });
    </script>
</body>
</html>
