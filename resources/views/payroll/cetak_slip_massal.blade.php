<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Slip Gaji Massal (4 Slip / A4) - {{ $bulan }}</title>
    <style>
        @page { size: A4 portrait; margin: 7mm; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 12px;
            background: #e2e8f0;
            font-size: 9px;
            line-height: 1.25;
        }
        .no-print {
            max-width: 210mm;
            margin: 0 auto 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 10px 14px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
        }
        .filter-pills { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
        .pill {
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            color: #334155;
            background: #fff;
        }
        .pill.active {
            background: {{ $setting->theme_color_1 ?? '#C2185B' }};
            color: #fff;
            border-color: {{ $setting->theme_color_1 ?? '#C2185B' }};
        }
        .btn-print { background: {{ $setting->theme_color_1 ?? '#C2185B' }}; color: #fff; border: none; padding: 7px 14px; border-radius: 6px; font-weight: 700; font-size: 11.5px; cursor: pointer; }
        .btn-close { background: #fff; color: #334155; border: 1px solid #cbd5e1; padding: 7px 14px; border-radius: 6px; font-weight: 600; font-size: 11.5px; cursor: pointer; }

        .a4-sheet {
            width: 196mm;
            height: 281mm;
            margin: 0 auto 14px;
            background: #fff;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            grid-template-rows: repeat(2, 1fr);
            gap: 4mm;
            page-break-after: always;
            padding: 2mm;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }
        .a4-sheet:last-of-type {
            page-break-after: auto;
        }

        .slip-card {
            border: 1px dashed #94a3b8;
            border-radius: 6px;
            padding: 7px 9px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            background: #fff;
        }
        .slip-head {
            border-bottom: 1.5px solid {{ $setting->theme_color_1 ?? '#C2185B' }};
            padding-bottom: 4px;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
        }
        .company { font-size: 10px; font-weight: 800; color: {{ $setting->theme_color_1 ?? '#C2185B' }}; }
        .periode-tag { font-size: 8.5px; font-weight: 800; color: #334155; text-align: right; }

        .emp-info {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
            font-size: 8.5px;
        }
        .emp-info td { padding: 1px 2px; }
        .bold { font-weight: 700; }

        .comp-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
            font-size: 8.2px;
            font-variant-numeric: tabular-nums;
        }
        .comp-table th {
            background: #f1f5f9;
            color: #1e293b;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 7.5px;
            padding: 2.5px 4px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            text-align: left;
        }
        .comp-table td {
            padding: 2px 4px;
            border-bottom: 1px solid #f1f5f9;
        }
        .right { text-align: right; }
        .text-green { color: #047857; }
        .text-red { color: #be123c; }

        .thp-box {
            background: #fdf2f8;
            border: 1px solid #fbcfe8;
            border-radius: 4px;
            padding: 4px 6px;
            margin-top: 3px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .thp-lbl { font-size: 8px; font-weight: 800; color: #881337; text-transform: uppercase; }
        .thp-val { font-size: 11px; font-weight: 900; color: {{ $setting->theme_color_1 ?? '#C2185B' }}; font-variant-numeric: tabular-nums; }

        .mini-sigs {
            display: flex;
            justify-content: space-between;
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px dotted #e2e8f0;
            font-size: 7.5px;
            color: #475569;
        }
        .mini-sig-col { text-align: center; width: 45%; }
        .mini-sig-space { height: 18px; }

        @media print {
            body { padding: 0; background: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .a4-sheet { margin: 0; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div class="filter-pills">
            <strong style="font-size:12px; margin-right:4px;">Cetak 4 Slip / A4 ({{ $slips->count() }} Slip):</strong>
            @foreach(['' => 'Semua', 'manajemen' => 'Manajemen', 'cc' => 'Content Creator', 'host' => 'Host Live'] as $kKey => $kLbl)
                <a href="{{ route('payroll.cetak-slip-massal', ['bulan' => $bulan, 'mode' => $mode, 'kategori' => $kKey]) }}"
                   class="pill {{ $kategori === $kKey ? 'active' : '' }}">{{ $kLbl }}</a>
            @endforeach
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn-close" onclick="window.close()">Tutup</button>
            <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    @forelse($slips->chunk(4) as $chunk)
        <div class="a4-sheet">
            @foreach($chunk as $slip)
                @php
                    $pendapatanKotor = $slip->gaji_pokok + $slip->tunjangan + $slip->total_pendapatan_lain;
                    $pendItems = $slip->items->where('tipe', 'pendapatan');
                    $potItems = $slip->items->where('tipe', 'potongan');
                @endphp
                <div class="slip-card">
                    <div>
                        <div class="slip-head">
                            <div>
                                <div class="company">{{ $setting->nama_perusahaan ?? 'CV Tweely Jaya Group' }}</div>
                                <div style="font-size:7.5px; color:#64748b;">SLIP GAJI KARYAWAN</div>
                            </div>
                            <div class="periode-tag">
                                <div>{{ strtoupper($slip->period->nama_periode ?? $bulan) }}</div>
                                <div style="font-size:7.5px; color:#64748b; font-weight:600;">{{ strtoupper($slip->status) }}</div>
                            </div>
                        </div>

                        <table class="emp-info">
                            <tr>
                                <td class="bold" style="width:58%;">{{ $slip->karyawan->nama_lengkap ?? '-' }}</td>
                                <td class="right" style="color:#64748b;">NIK: {{ $slip->karyawan->nik ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td style="color:#475569;">{{ $slip->karyawan->jabatan->nama_jabatan ?? '-' }} · {{ $slip->karyawan->divisi->nama_divisi ?? '-' }}</td>
                                <td class="right" style="color:#475569;">KPI: <strong>{{ $slip->nilai_kpi ?? '-' }}</strong></td>
                            </tr>
                        </table>

                        <table class="comp-table">
                            <thead>
                                <tr>
                                    <th>Pendapatan</th>
                                    <th class="right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($slip->mode_gaji === 'bulanan')
                                    <tr>
                                        <td>Gaji Pokok</td>
                                        <td class="right">Rp {{ number_format($slip->gaji_pokok, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                                @foreach($pendItems as $it)
                                    <tr>
                                        <td>{{ $it->nama_item }}</td>
                                        <td class="right">Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td class="bold">Total Pendapatan</td>
                                    <td class="right bold text-green">Rp {{ number_format($pendapatanKotor, 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>

                        <table class="comp-table">
                            <thead>
                                <tr>
                                    <th>Potongan</th>
                                    <th class="right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($potItems as $it)
                                    <tr>
                                        <td>{{ $it->nama_item }}</td>
                                        <td class="right text-red">-Rp {{ number_format($it->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" style="color:#94a3b8;">Tidak ada potongan</td>
                                    </tr>
                                @endforelse
                                <tr>
                                    <td class="bold">Total Potongan</td>
                                    <td class="right bold text-red">-Rp {{ number_format($slip->total_potongan, 0, ',', '.') }}</td>
                                </tr>
                                @if($slip->penyesuaian_nominal != 0)
                                    <tr>
                                        <td>Penyesuaian ({{ $slip->penyesuaian_alasan ?: '-' }})</td>
                                        <td class="right bold">{{ $slip->penyesuaian_nominal >= 0 ? '+' : '' }}Rp {{ number_format($slip->penyesuaian_nominal, 0, ',', '.') }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <div class="thp-box">
                            <span class="thp-lbl">Take Home Pay</span>
                            <span class="thp-val">Rp {{ number_format($slip->gaji_bersih, 0, ',', '.') }}</span>
                        </div>
                        @if($slip->sisa_pinjaman > 0)
                            <div style="font-size:7.5px; color:#64748b; text-align:right; margin-top:2px;">
                                Sisa Kasbon Aktif: Rp {{ number_format($slip->sisa_pinjaman, 0, ',', '.') }}
                            </div>
                        @endif
                        <div class="mini-sigs">
                            <div class="mini-sig-col">
                                <div>HRD,</div>
                                <div class="mini-sig-space"></div>
                                <div class="bold">{{ $setting->nama_penandatangan_hrd ?? 'HRD' }}</div>
                            </div>
                            <div class="mini-sig-col">
                                <div>Penerima,</div>
                                <div class="mini-sig-space"></div>
                                <div class="bold">{{ $slip->karyawan->nama_lengkap ?? '-' }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="no-print" style="justify-content:center;">
            <span>Tidak ada slip gaji untuk periode {{ $bulan }}.</span>
        </div>
    @endforelse
</body>
</html>
