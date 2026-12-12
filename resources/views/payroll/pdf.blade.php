<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji - {{ $slip->karyawan->nama_lengkap ?? '-' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 20px; }
        .header { border-bottom: 2px solid {{ $setting->theme_color_1 ?? '#C2185B' }}; padding-bottom: 10px; margin-bottom: 14px; }
        .company { font-size: 15px; font-weight: bold; color: {{ $setting->theme_color_1 ?? '#C2185B' }}; }
        .sub { font-size: 10px; color: #64748b; }
        .title { text-align: center; font-size: 13px; font-weight: bold; margin: 10px 0; text-transform: uppercase; letter-spacing: 0.5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .info td { padding: 3px 4px; font-size: 10.5px; }
        .box th { background: {{ $setting->theme_color_1 ?? '#C2185B' }}; color: #fff; padding: 6px 8px; text-align: left; font-size: 10.5px; }
        .box td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; font-size: 10.5px; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .summary { background: #fdf2f8; border: 1px solid #fbcfe8; padding: 10px; margin-bottom: 12px; }
        .note { border: 1px solid #cbd5e1; background: #f8fafc; padding: 8px 10px; margin-bottom: 16px; font-size: 10.5px; }
        .sigs td { width: 33.33%; text-align: center; padding-top: 10px; font-size: 10.5px; }
        .sig-space { height: 55px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ $setting->nama_perusahaan ?? 'CV Tweely Jaya Group' }}</div>
        <div class="sub">{{ $setting->alamat ?? '' }} {{ $setting->telepon ? '· Telp: ' . $setting->telepon : '' }}</div>
    </div>

    <div class="title">SLIP GAJI KARYAWAN — PERIODE {{ strtoupper($slip->period->nama_periode ?? $slip->period->kode_periode) }}</div>

    <table class="info">
        <tr>
            <td width="15%">Nama</td><td width="35%" class="bold">: {{ $slip->karyawan->nama_lengkap ?? '-' }}</td>
            <td width="18%">Divisi</td><td width="32%">: {{ $slip->karyawan->divisi->nama_divisi ?? '-' }}</td>
        </tr>
        <tr>
            <td>NIK</td><td>: {{ $slip->karyawan->nik ?? '-' }}</td>
            <td>Jabatan</td><td>: {{ $slip->karyawan->jabatan->nama_jabatan ?? '-' }}</td>
        </tr>
        <tr>
            <td>Mode Gaji</td><td>: {{ $slip->mode_gaji === 'per_shift_host' ? 'Per Shift Host Live' : 'Bulanan' }}</td>
            <td>Nilai KPI</td><td class="bold">: {{ $slip->nilai_kpi ?? '-' }}</td>
        </tr>
    </table>

    <table class="box">
        <thead>
            <tr>
                <th>Rincian Pendapatan</th>
                <th class="right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @if($slip->mode_gaji === 'bulanan')
                <tr><td>Gaji Pokok</td><td class="right">{{ number_format($slip->gaji_pokok, 0, ',', '.') }}</td></tr>
            @endif
            @foreach($slip->items->where('tipe', 'pendapatan') as $item)
                <tr>
                    <td>{{ $item->nama_item }} {{ $item->keterangan ? "({$item->keterangan})" : '' }}</td>
                    <td class="right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <td class="bold">Total Pendapatan</td>
                <td class="right bold">{{ number_format($slip->gaji_pokok + $slip->tunjangan + $slip->total_pendapatan_lain, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="box">
        <thead>
            <tr>
                <th>Rincian Potongan</th>
                <th class="right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($slip->items->where('tipe', 'potongan') as $item)
                <tr>
                    <td>{{ $item->nama_item }} {{ $item->keterangan ? "({$item->keterangan})" : '' }}</td>
                    <td class="right">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="color:#64748b;">Tidak ada potongan.</td></tr>
            @endforelse
            <tr>
                <td class="bold">Total Potongan</td>
                <td class="right bold">{{ number_format($slip->total_potongan, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <div class="summary">
        <table style="margin:0;">
            @if($slip->penyesuaian_nominal != 0)
                <tr>
                    <td>Penyesuaian ({{ $slip->penyesuaian_alasan ?? '-' }})</td>
                    <td class="right bold">{{ $slip->penyesuaian_nominal >= 0 ? '+' : '' }}Rp {{ number_format($slip->penyesuaian_nominal, 0, ',', '.') }}</td>
                </tr>
            @endif
            <tr>
                <td class="bold" style="font-size:13px;">PENERIMAAN BERSIH (TAKE HOME PAY)</td>
                <td class="right bold" style="font-size:13px; color:{{ $setting->theme_color_1 ?? '#C2185B' }};">Rp {{ number_format($slip->gaji_bersih, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td style="font-size:10px; color:#64748b;">Sisa Pinjaman / Kasbon Aktif</td>
                <td class="right" style="font-size:10px; color:#64748b;">Rp {{ number_format($slip->sisa_pinjaman, 0, ',', '.') }}</td>
            </tr>
        </table>
    </div>

    <div class="note">
        <div class="bold" style="margin-bottom:4px;">Catatan Evaluasi:</div>
        <div>{{ $slip->catatan_evaluasi ?: 'Tetap pertahankan kinerja dan kedisiplinan.' }}</div>
    </div>

    <table class="sigs">
        <tr>
            <td>Owner<div class="sig-space"></div><div class="bold">{{ $setting->nama_owner ?? 'Owner' }}</div></td>
            <td>CEO<div class="sig-space"></div><div class="bold">{{ $setting->nama_ceo ?? 'CEO' }}</div></td>
            <td>HRD<div class="sig-space"></div><div class="bold">{{ $setting->nama_hrd ?? 'HRD' }}</div></td>
        </tr>
    </table>
</body>
</html>
