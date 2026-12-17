<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Konten, Rekap Talent &amp; Rincian Bonus ({{ $periodeLabel }})</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 18px 22px;
            font-size: 11px;
            background: #f8fafc;
        }
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid #e2e8f0;
            background: #fff;
            color: #334155;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #C2185B;
            border-color: #C2185B;
            color: #fff;
        }
        .sheet {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px 24px;
            max-width: 1120px;
            margin: 0 auto;
        }
        .doc-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #C2185B;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .doc-header h1 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
        }
        .doc-header p {
            margin: 3px 0 0;
            font-size: 11px;
            color: #64748b;
        }
        .section-title {
            margin: 0 0 8px;
            font-size: 12.5px;
            font-weight: 800;
            color: #880E4F;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .section-sub {
            margin: 0 0 10px;
            font-size: 10.5px;
            color: #64748b;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            font-size: 10.5px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            vertical-align: middle;
        }
        thead th {
            background: #f1f5f9;
            font-weight: 800;
            color: #334155;
            text-transform: uppercase;
            font-size: 9.5px;
        }
        .group-row td {
            background: #fdf2f8;
            font-weight: 800;
            color: #880E4F;
        }
        .total-row td {
            background: #f8fafc;
            font-weight: 800;
            color: #0f172a;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-variant-numeric: tabular-nums; }
        .page-break {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px dashed #cbd5e1;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .sheet { border: none; border-radius: 0; padding: 0; max-width: none; }
            .page-break {
                page-break-before: always;
                margin-top: 0;
                padding-top: 0;
                border-top: none;
            }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>
    @php
        $videoByKategori = $videoReports->groupBy(fn ($v) => strtoupper($v['kategori'] ?: 'UMUM'));
        $kontenGrouped = $kontenRecords->groupBy('karyawan_id')->sortBy(fn ($g) => strtolower($g->first()?->karyawan?->nama_lengkap ?? ''));
    @endphp

    <div class="toolbar">
        <div style="font-weight: 700; color: #334155;">Preview Cetak Gabungan (Laporan Konten, Rekap Talent &amp; Rincian Bonus)</div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('konten.export', ['tanggal_dari' => $tanggalDari, 'tanggal_sampai' => $tanggalSampai, 'karyawan_id' => $karyawanId]) }}" class="btn">Export Excel (.xlsx)</a>
            <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        <div class="doc-header">
            <div>
                <h1>{{ $general_setting->nama_perusahaan ?? 'Tweely' }} — Laporan Konten &amp; Bonus Video</h1>
                <p>Periode: <strong>{{ $periodeLabel }}</strong> · Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</p>
            </div>
            <div style="text-align: right; font-size: 10.5px; color: #475569;">
                <div>Total Video: <strong>{{ $videoReports->count() }}</strong></div>
                <div>Grand Total Bonus: <strong>Rp {{ number_format($stats['total_konten_bonus'], 0, ',', '.') }}</strong></div>
            </div>
        </div>

        <!-- BAGIAN 1: LAPORAN KONTEN -->
        <h2 class="section-title">1. Laporan Produksi Konten (Per Kategori)</h2>
        <p class="section-sub">Daftar video yang diproduksi beserta talent yang terlibat tanpa nominal bonus.</p>
        <table>
            <thead>
                <tr>
                    <th style="width: 36px;" class="text-center">No</th>
                    <th style="width: 82px;">Tanggal</th>
                    <th>Judul Konten</th>
                    <th style="width: 140px;">Tas / Varian</th>
                    <th style="width: 75px;" class="text-right">Views</th>
                    <th style="width: 75px;" class="text-right">Likes</th>
                    <th style="width: 210px;">Talent</th>
                </tr>
            </thead>
            <tbody>
                @forelse($videoByKategori as $katName => $katItems)
                    <tr class="group-row">
                        <td colspan="7">{{ $katName }} ({{ $katItems->count() }} video)</td>
                    </tr>
                    @foreach($katItems as $vr)
                        <tr>
                            <td class="text-center font-mono">{{ $loop->iteration }}</td>
                            <td class="font-mono">{{ $vr['tanggal']?->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $vr['judul'] }}</td>
                            <td>{{ ($vr['nama_tas'] ?? '') !== '' ? $vr['nama_tas'] : '-' }}</td>
                            <td class="text-right font-mono">{{ $vr['views'] > 0 ? number_format($vr['views']) : '-' }}</td>
                            <td class="text-right font-mono">{{ $vr['likes'] > 0 ? number_format($vr['likes']) : '-' }}</td>
                            <td>{{ $vr['talents']->pluck('nama')->implode(', ') ?: '-' }}</td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="7" class="text-center">Belum ada laporan konten.</td></tr>
                @endforelse
            </tbody>
        </table>

        <!-- BAGIAN 2: REKAP TALENT -->
        <div class="page-break">
            <h2 class="section-title">2. Rekap Talent Konten</h2>
            <p class="section-sub">Rekap jumlah video per kategori, peringkat talent, pencapaian FYP per tier, dan total bonus.</p>
            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 34px;" class="text-center">No</th>
                        <th rowspan="2">Nama</th>
                        @foreach($rekapKategoriCols as $kCol)
                            <th rowspan="2" class="text-center">{{ $kCol }}</th>
                        @endforeach
                        <th rowspan="2" class="text-center">Jumlah</th>
                        <th rowspan="2" class="text-center">Rank</th>
                        @foreach($rekapFypCols as $fc)
                            <th colspan="2" class="text-center">FYP {{ $fc['label'] }}</th>
                        @endforeach
                        <th rowspan="2" class="text-right">GR TOTAL</th>
                    </tr>
                    <tr>
                        @foreach($rekapFypCols as $fc)
                            <th class="text-center">{{ $fc['label'] }}</th>
                            <th class="text-right">TOT</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($rekapTalent as $rt)
                        <tr>
                            <td class="text-center font-mono">{{ $loop->iteration }}</td>
                            <td style="font-weight: 700;">{{ $rt['nama'] }}</td>
                            @foreach($rekapKategoriCols as $kCol)
                                @php $cnt = $rt['kat_counts'][$kCol] ?? 0; @endphp
                                <td class="text-center font-mono">{{ $cnt > 0 ? $cnt : '' }}</td>
                            @endforeach
                            <td class="text-center font-mono" style="font-weight: 800;">{{ $rt['jumlah'] > 0 ? $rt['jumlah'] : '' }}</td>
                            <td class="text-center font-mono">{{ $rt['rank'] ?? '' }}</td>
                            @foreach($rekapFypCols as $fc)
                                @php $fs = $rt['fyp_stats'][$fc['id']] ?? ['count' => 0, 'tot' => 0]; @endphp
                                <td class="text-center font-mono">{{ $fs['count'] > 0 ? $fs['count'] : '' }}</td>
                                <td class="text-right font-mono">{{ $fs['tot'] > 0 ? 'Rp ' . number_format($fs['tot'], 0, ',', '.') : '' }}</td>
                            @endforeach
                            <td class="text-right font-mono" style="font-weight: 800;">{{ $rt['gr_total'] > 0 ? 'Rp ' . number_format($rt['gr_total'], 0, ',', '.') : '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 5 + $rekapKategoriCols->count() + ($rekapFypCols->count() * 2) }}" class="text-center">Belum ada data talent.</td></tr>
                    @endforelse
                </tbody>
                @if($rekapTalent->isNotEmpty())
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="2" class="text-right">TOTAL</td>
                            @foreach($rekapKategoriCols as $kCol)
                                @php $sumCol = $rekapTalent->sum(fn ($r) => $r['kat_counts'][$kCol] ?? 0); @endphp
                                <td class="text-center font-mono">{{ $sumCol > 0 ? $sumCol : '' }}</td>
                            @endforeach
                            <td class="text-center font-mono">{{ $rekapTalent->sum('jumlah') }}</td>
                            <td></td>
                            @foreach($rekapFypCols as $fc)
                                @php
                                    $sumFCnt = $rekapTalent->sum(fn ($r) => $r['fyp_stats'][$fc['id']]['count'] ?? 0);
                                    $sumFTot = $rekapTalent->sum(fn ($r) => $r['fyp_stats'][$fc['id']]['tot'] ?? 0);
                                @endphp
                                <td class="text-center font-mono">{{ $sumFCnt > 0 ? $sumFCnt : '' }}</td>
                                <td class="text-right font-mono">{{ $sumFTot > 0 ? 'Rp ' . number_format($sumFTot, 0, ',', '.') : '' }}</td>
                            @endforeach
                            <td class="text-right font-mono">Rp {{ number_format($rekapTalent->sum('gr_total'), 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- BAGIAN 3: RINCIAN BONUS -->
        <div class="page-break">
            <h2 class="section-title">3. Rincian Bonus Konten, FYP, Likes &amp; Tip GA</h2>
            <p class="section-sub">Rincian nominal bonus per karyawan pada periode {{ $periodeLabel }}.</p>
            <table>
                <thead>
                    <tr>
                        <th style="width: 82px;">Tanggal</th>
                        <th>Konten / Keterangan</th>
                        <th style="width: 95px;">Jenis</th>
                        <th style="width: 45px;" class="text-center">Qty</th>
                        <th style="width: 110px;" class="text-right">Views / Likes</th>
                        <th style="width: 110px;" class="text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kontenGrouped as $grp)
                        @php
                            $kar = $grp->first()?->karyawan;
                            $subTotal = (int) $grp->where('status', 'disetujui')->sum('total_nominal');
                        @endphp
                        <tr class="group-row">
                            <td colspan="5">{{ $kar->nama_lengkap ?? '-' }} ({{ $grp->count() }} item)</td>
                            <td class="text-right font-mono">Rp {{ number_format($subTotal, 0, ',', '.') }}</td>
                        </tr>
                        @foreach($grp as $kr)
                            @php
                                $perf = trim(($kr->views > 0 ? number_format($kr->views) . ' views' : '') . (($kr->likes ?? 0) > 0 ? ' · ' . number_format($kr->likes) . ' likes' : ''), ' ·');
                            @endphp
                            <tr>
                                <td class="font-mono">{{ $kr->tanggal?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $kr->judul_atau_link ?: '-' }}</td>
                                <td>{{ strtoupper(str_replace('_', ' ', $kr->jenis)) }}</td>
                                <td class="text-center font-mono">{{ $kr->jumlah }}</td>
                                <td class="text-right font-mono">{{ $perf !== '' ? $perf : '-' }}</td>
                                <td class="text-right font-mono">Rp {{ number_format($kr->total_nominal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="6" class="text-center">Belum ada rincian bonus.</td></tr>
                    @endforelse
                </tbody>
                @if($kontenRecords->isNotEmpty())
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="5" class="text-right">GRAND TOTAL BONUS DISETUJUI</td>
                            <td class="text-right font-mono">Rp {{ number_format($stats['total_konten_bonus'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</body>
</html>
