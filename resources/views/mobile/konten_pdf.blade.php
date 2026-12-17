<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Video Content Creator — {{ $bulanLabel }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #0f172a;
            margin: 0;
            padding: 16px 20px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #C2185B;
            margin-bottom: 12px;
        }
        .header-table td {
            padding-bottom: 8px;
            vertical-align: bottom;
        }
        .title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .subtitle {
            font-size: 9.5px;
            color: #475569;
            margin: 2px 0 0;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .summary-table td {
            border: 1px solid #e2e8f0;
            background: #fdf2f8;
            padding: 6px 8px;
            text-align: center;
        }
        .summary-num {
            font-size: 13px;
            font-weight: bold;
            color: #9D174D;
            display: block;
        }
        .summary-lbl {
            font-size: 8.5px;
            color: #475569;
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5px;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: middle;
        }
        .data-table thead th {
            background: #f1f5f9;
            color: #334155;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5px;
        }
        .group-row td {
            background: #fce7f3;
            color: #880E4F;
            font-weight: bold;
            font-size: 9.5px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .footer {
            margin-top: 14px;
            font-size: 8.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $kategoriList = isset($kontenKategoriRates) && $kontenKategoriRates->where('is_aktif', true)->isNotEmpty()
            ? $kontenKategoriRates->where('is_aktif', true)->pluck('nama_aturan')->values()->all()
            : ['Launching', 'Hardselling', 'Softselling', 'Tweelynodong', 'Bazar'];
        $katStats = collect($kategoriList)
            ->merge($videoGroups->pluck('kategori')->filter())
            ->unique(fn ($n) => strtolower((string) $n))
            ->values()
            ->map(fn ($name) => [
                'name' => $name,
                'count' => ($videoByKategori->get(strtoupper((string) $name))?->count() ?? 0),
            ]);
    @endphp

    <table class="header-table">
        <tr>
            <td>
                <div class="title">{{ $setting->nama_perusahaan ?? 'Tweely' }} — Laporan Produksi Video</div>
                <div class="subtitle">
                    Content Creator: <strong>{{ $karyawan?->nama_lengkap ?? '-' }}</strong>
                    &nbsp;·&nbsp; Periode: <strong>{{ $bulanLabel }}</strong>
                </div>
            </td>
            <td class="text-right" style="font-size: 9.5px; color: #475569;">
                Total Video: <strong>{{ $videoGroups->count() }}</strong><br>
                Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            @foreach($katStats as $ks)
                <td>
                    <span class="summary-num">{{ $ks['count'] }}</span>
                    <span class="summary-lbl">{{ $ks['name'] }}</span>
                </td>
            @endforeach
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 28px;" class="text-center">No</th>
                <th style="width: 66px;">Tanggal</th>
                <th>Judul Konten</th>
                <th style="width: 95px;">Tas / Varian</th>
                <th style="width: 55px;" class="text-right">Views</th>
                <th style="width: 55px;" class="text-right">Likes</th>
                <th style="width: 130px;">Talent</th>
            </tr>
        </thead>
        <tbody>
            @forelse($videoByKategori as $katName => $katItems)
                <tr class="group-row">
                    <td colspan="7">{{ $katName }} ({{ $katItems->count() }} video)</td>
                </tr>
                @foreach($katItems as $vr)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $vr['tanggal']?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $vr['judul_only'] ?: $vr['judul'] }}</td>
                        <td>{{ ($vr['nama_tas'] ?? '') !== '' ? $vr['nama_tas'] : '-' }}</td>
                        <td class="text-right">{{ $vr['views'] > 0 ? number_format($vr['views']) : '-' }}</td>
                        <td class="text-right">{{ $vr['likes'] > 0 ? number_format($vr['likes']) : '-' }}</td>
                        <td>{{ $vr['talents']->implode(', ') ?: '-' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 18px; color: #64748b;">Belum ada laporan video pada periode {{ $bulanLabel }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(isset($rekapTalent) && $rekapTalent->isNotEmpty())
        <div style="page-break-before: auto; margin-top: 18px;">
            <div style="font-size: 11px; font-weight: bold; color: #880E4F; margin-bottom: 6px; text-transform: uppercase;">
                Rekap Produksi per Talent
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 28px;" class="text-center">No</th>
                        <th>Nama Talent</th>
                        @foreach($rekapKategoriCols as $kCol)
                            <th class="text-center">{{ $kCol }}</th>
                        @endforeach
                        <th style="width: 48px;" class="text-center">Jumlah</th>
                        <th style="width: 42px;" class="text-center">Rank</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekapTalent as $rt)
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td style="font-weight: bold;">{{ $rt['nama'] }}</td>
                            @foreach($rekapKategoriCols as $kCol)
                                @php $cnt = $rt['kat_counts'][$kCol] ?? 0; @endphp
                                <td class="text-center">{{ $cnt > 0 ? $cnt : '-' }}</td>
                            @endforeach
                            <td class="text-center" style="font-weight: bold;">{{ $rt['jumlah'] }}</td>
                            <td class="text-center">{{ $rt['rank'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #f8fafc; font-weight: bold;">
                        <td colspan="2" class="text-right">TOTAL</td>
                        @foreach($rekapKategoriCols as $kCol)
                            <td class="text-center">{{ $rekapTalent->sum(fn ($r) => $r['kat_counts'][$kCol] ?? 0) }}</td>
                        @endforeach
                        <td class="text-center">{{ $rekapTalent->sum('jumlah') }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif

    <div class="footer">
        Dokumen ini dibuat otomatis oleh sistem {{ $setting->nama_perusahaan ?? 'Tweely HRD' }}.
    </div>
</body>
</html>
