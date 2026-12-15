<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rekap Payroll - {{ $bulan }}</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 16px;
            font-size: 10.5px;
            line-height: 1.35;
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
        .btn-print { background: {{ $setting->theme_color_1 ?? '#C2185B' }}; color: #fff; border: none; padding: 7px 14px; border-radius: 6px; font-weight: 700; font-size: 12px; cursor: pointer; }
        .btn-close { background: #fff; color: #334155; border: 1px solid #cbd5e1; padding: 7px 14px; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer; }
        .doc-header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .doc-title { font-size: 15px; font-weight: 800; margin: 0; }
        .doc-sub { font-size: 10.5px; color: #475569; margin-top: 2px; }
        .doc-meta { text-align: right; font-size: 10.5px; color: #334155; }
        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 12px; }
        .summary-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 10px; background: #f8fafc; }
        .summary-lbl { font-size: 9px; text-transform: uppercase; font-weight: 700; color: #64748b; }
        .summary-val { font-size: 13px; font-weight: 800; margin-top: 2px; font-variant-numeric: tabular-nums; }
        h2 { font-size: 11px; font-weight: 800; margin: 14px 0 5px; text-transform: uppercase; letter-spacing: 0.03em; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; page-break-inside: auto; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; font-variant-numeric: tabular-nums; }
        th { background: #f1f5f9; font-weight: 700; font-size: 9.5px; text-transform: uppercase; text-align: left; }
        tfoot td { background: #f8fafc; font-weight: 800; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-green { color: #047857; }
        .text-red { color: #be123c; }
        .text-muted { color: #94a3b8; }
        .sub-note { display: block; font-size: 8.5px; color: #64748b; font-weight: 400; }
        .footer-sign { margin-top: 22px; display: flex; justify-content: space-between; font-size: 10.5px; color: #334155; page-break-inside: avoid; }
        .sign-box { width: 220px; text-align: center; }
        .sign-space { height: 52px; }
        @media print {
            body { padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <strong>Pratinjau Cetak Rekap Payroll ({{ $bulan }})</strong>
            <span style="color:#64748b; font-size:11px; margin-left:8px;">Format A4 Landscape</span>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
            <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="doc-header">
        <div>
            <h1 class="doc-title">{{ $setting->nama_perusahaan ?? 'TWEELY INDONESIA' }} — REKAP PAYROLL KARYAWAN</h1>
            <div class="doc-sub">{{ $setting->alamat ?? '' }}</div>
        </div>
        <div class="doc-meta">
            <div><strong>Periode:</strong> {{ \Carbon\Carbon::parse($bulan . '-01')->translatedFormat('F Y') }} ({{ $bulan }})</div>
            <div><strong>Status:</strong> {{ strtoupper($period->status ?? 'DRAFT') }} · <strong>Dicetak:</strong> {{ now()->format('d/m/Y H:i') }}</div>
        </div>
    </div>

    <div class="summary-grid">
        <div class="summary-box">
            <div class="summary-lbl">Total Slip</div>
            <div class="summary-val">{{ $stats['total_slip'] }} Karyawan</div>
        </div>
        <div class="summary-box">
            <div class="summary-lbl">Total Pendapatan Kotor</div>
            <div class="summary-val text-green">Rp {{ number_format($stats['total_pendapatan'], 0, ',', '.') }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-lbl">Total Potongan</div>
            <div class="summary-val text-red">-Rp {{ number_format($stats['total_potongan'], 0, ',', '.') }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-lbl">Total Gaji Bersih</div>
            <div class="summary-val">Rp {{ number_format($stats['total_bersih'], 0, ',', '.') }}</div>
        </div>
    </div>

    @foreach($categoryTables as $ct)
        @if($ct['slips']->isNotEmpty())
            @php
                $pendCols = $ct['pendapatan_cols'];
                $potCols = $ct['potongan_cols'];
                $sumGp = $ct['slips']->sum('gaji_pokok');
                $sumPendTotal = $ct['slips']->sum(fn ($s) => $s->gaji_pokok + $s->tunjangan + $s->total_pendapatan_lain);
                $sumPotTotal = $ct['slips']->sum('total_potongan');
                $sumPeny = $ct['slips']->sum('penyesuaian_nominal');
                $sumBersih = $ct['slips']->sum('gaji_bersih');
                $sumByPendKode = [];
                $sumByPotKode = [];
                foreach ($ct['slips'] as $sl) {
                    foreach ($sl->items as $it) {
                        $k = $it->kode ?: $it->nama_item;
                        if ($it->tipe === 'pendapatan') {
                            $sumByPendKode[$k] = ($sumByPendKode[$k] ?? 0) + (int) $it->subtotal;
                        } elseif ($it->tipe === 'potongan') {
                            $sumByPotKode[$k] = ($sumByPotKode[$k] ?? 0) + (int) $it->subtotal;
                        }
                    }
                }
            @endphp

            <h2>{{ $ct['title'] }} ({{ $ct['badge'] }}) · {{ $ct['slips']->count() }} Karyawan</h2>
            <table>
                <thead>
                    <tr>
                        <th style="width:24px;" class="text-center">No</th>
                        <th>Karyawan</th>
                        @if($ct['include_gp'])
                            <th class="text-right">Gaji Pokok</th>
                        @endif
                        @foreach($pendCols as $pKode => $pNama)
                            <th class="text-right">+ {{ $pNama }}</th>
                        @endforeach
                        <th class="text-right">Tot. Pendapatan</th>
                        @foreach($potCols as $ptKode => $ptNama)
                            <th class="text-right">- {{ $ptNama }}</th>
                        @endforeach
                        <th class="text-right">Tot. Potongan</th>
                        <th class="text-right">Penyesuaian</th>
                        <th class="text-right">Gaji Bersih</th>
                        <th class="text-center">KPI</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ct['slips'] as $idx => $s)
                        @php
                            $pendMap = $s->items->where('tipe', 'pendapatan')->groupBy(fn ($it) => $it->kode ?: $it->nama_item);
                            $potMap = $s->items->where('tipe', 'potongan')->groupBy(fn ($it) => $it->kode ?: $it->nama_item);
                            $pendapatanKotor = $s->gaji_pokok + $s->tunjangan + $s->total_pendapatan_lain;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $s->karyawan->nama_lengkap ?? '-' }}</strong>
                                <span class="sub-note">{{ $s->karyawan->jabatan->nama_jabatan ?? '-' }} · {{ $s->karyawan->divisi->nama_divisi ?? '-' }}</span>
                            </td>
                            @if($ct['include_gp'])
                                <td class="text-right">Rp {{ number_format($s->gaji_pokok, 0, ',', '.') }}</td>
                            @endif
                            @foreach($pendCols as $pKode => $pNama)
                                @php $val = (int) $pendMap->get($pKode, collect())->sum('subtotal'); @endphp
                                <td class="text-right {{ $val > 0 ? 'text-green' : 'text-muted' }}">
                                    {{ $val > 0 ? 'Rp ' . number_format($val, 0, ',', '.') : '-' }}
                                </td>
                            @endforeach
                            <td class="text-right text-green"><strong>Rp {{ number_format($pendapatanKotor, 0, ',', '.') }}</strong></td>
                            @foreach($potCols as $ptKode => $ptNama)
                                @php $val = (int) $potMap->get($ptKode, collect())->sum('subtotal'); @endphp
                                <td class="text-right {{ $val > 0 ? 'text-red' : 'text-muted' }}">
                                    {{ $val > 0 ? '-Rp ' . number_format($val, 0, ',', '.') : '-' }}
                                </td>
                            @endforeach
                            <td class="text-right text-red"><strong>-Rp {{ number_format($s->total_potongan, 0, ',', '.') }}</strong></td>
                            <td class="text-right">{{ $s->penyesuaian_nominal >= 0 ? '+' : '' }}Rp {{ number_format($s->penyesuaian_nominal, 0, ',', '.') }}</td>
                            <td class="text-right"><strong>Rp {{ number_format($s->gaji_bersih, 0, ',', '.') }}</strong></td>
                            <td class="text-center">{{ $s->nilai_kpi ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="text-right">TOTAL {{ strtoupper($ct['title']) }}</td>
                        @if($ct['include_gp'])
                            <td class="text-right">Rp {{ number_format($sumGp, 0, ',', '.') }}</td>
                        @endif
                        @foreach($pendCols as $pKode => $pNama)
                            <td class="text-right text-green">Rp {{ number_format($sumByPendKode[$pKode] ?? 0, 0, ',', '.') }}</td>
                        @endforeach
                        <td class="text-right text-green">Rp {{ number_format($sumPendTotal, 0, ',', '.') }}</td>
                        @foreach($potCols as $ptKode => $ptNama)
                            <td class="text-right text-red">-Rp {{ number_format($sumByPotKode[$ptKode] ?? 0, 0, ',', '.') }}</td>
                        @endforeach
                        <td class="text-right text-red">-Rp {{ number_format($sumPotTotal, 0, ',', '.') }}</td>
                        <td class="text-right">{{ $sumPeny >= 0 ? '+' : '' }}Rp {{ number_format($sumPeny, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($sumBersih, 0, ',', '.') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        @endif
    @endforeach

    <div class="footer-sign">
        <div class="sign-box">
            <div>Dibuat Oleh (HRD),</div>
            <div class="sign-space"></div>
            <div><strong>{{ $setting->nama_penandatangan_hrd ?? 'HRD Manager' }}</strong></div>
        </div>
        <div class="sign-box">
            <div>Disetujui Oleh (Owner / CEO),</div>
            <div class="sign-space"></div>
            <div><strong>{{ $setting->nama_penandatangan_owner ?? 'Owner / CEO' }}</strong></div>
        </div>
    </div>
</body>
</html>
