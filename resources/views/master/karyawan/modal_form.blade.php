@php
    $themeColor1 = $general_setting->theme_color_1 ?? '#C2185B';
    $themeColor2 = $general_setting->theme_color_2 ?? '#880E4F';
    $inputClass = 'w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition';
    $selectClass = 'select2 w-full h-[36px] pl-8 pr-3 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition cursor-pointer';
    $labelClass = 'block text-[11px] font-bold text-slate-700 mb-1';
    $sectionClass = 'rounded-xl bg-white border border-slate-200/80 p-3.5 sm:p-4';
    $sectionHeaderClass = 'flex items-center gap-2 pb-2.5 mb-3 border-b border-slate-100';
@endphp

<form action="{{ $item ? route('karyawan.update', $item) : route('karyawan.store') }}"
      id="formKaryawanModal"
      method="POST"
      enctype="multipart/form-data"
      class="space-y-3.5 v2-validate"
      novalidate>
    @csrf
    @if($item) @method('PUT') @endif

    <!-- 1. IDENTITAS & DATA PRIBADI -->
    <div class="{{ $sectionClass }}">
        <div class="{{ $sectionHeaderClass }}">
            <span class="w-6 h-6 rounded-md flex items-center justify-center shrink-0" style="background-color: {{ $themeColor1 }}15; color: {{ $themeColor1 }};">
                <i data-lucide="user-check" class="w-3.5 h-3.5"></i>
            </span>
            <h4 class="text-xs font-bold text-slate-800 tracking-tight mb-0">Identitas &amp; Data Pribadi</h4>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="field-group">
                <label class="{{ $labelClass }}">NIK Karyawan <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="barcode" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="nik" value="{{ old('nik', $item->nik ?? '') }}" data-required="NIK Karyawan wajib diisi" placeholder="Contoh: TW-001" class="{{ $inputClass }} font-mono-num uppercase">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Nama Lengkap <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="nama_lengkap" value="{{ old('nama_lengkap', $item->nama_lengkap ?? '') }}" data-required="Nama Lengkap wajib diisi" placeholder="Masukkan nama lengkap" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">No. KTP / NIK KTP</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="credit-card" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="no_ktp" maxlength="16" value="{{ old('no_ktp', $item->no_ktp ?? '') }}" placeholder="16 digit nomor KTP" class="{{ $inputClass }} font-mono-num">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">NPWP</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="file-text" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="npwp" value="{{ old('npwp', $item->npwp ?? '') }}" placeholder="Nomor NPWP (Opsional)" class="{{ $inputClass }} font-mono-num">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Tempat Lahir</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $item->tempat_lahir ?? '') }}" placeholder="Kota kelahiran" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Tanggal Lahir</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tanggal_lahir" value="{{ old('tanggal_lahir', isset($item->tanggal_lahir) ? $item->tanggal_lahir->format('Y-m-d') : '') }}" placeholder="Pilih tanggal lahir" class="flatpickr-date {{ $inputClass }} cursor-pointer">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Jenis Kelamin</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="users" class="w-3.5 h-3.5"></i></div>
                    <select name="jenis_kelamin" class="{{ $selectClass }}">
                        <option value="">Pilih Jenis Kelamin</option>
                        <option value="L" @selected(old('jenis_kelamin', $item->jenis_kelamin ?? '') === 'L')>Laki - Laki</option>
                        <option value="P" @selected(old('jenis_kelamin', $item->jenis_kelamin ?? '') === 'P')>Perempuan</option>
                    </select>
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Status Perkawinan</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="heart" class="w-3.5 h-3.5"></i></div>
                    <select name="status_kawin" class="{{ $selectClass }}">
                        <option value="">Pilih Status</option>
                        @foreach(['TK/0' => 'TK/0 - Belum Menikah', 'K/0' => 'K/0 - Menikah (0 Anak)', 'K/1' => 'K/1 - Menikah (1 Anak)', 'K/2' => 'K/2 - Menikah (2 Anak)', 'K/3' => 'K/3 - Menikah (3 Anak)'] as $k => $lbl)
                            <option value="{{ $k }}" @selected(old('status_kawin', $item->status_kawin ?? '') === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Pendidikan Terakhir</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="graduation-cap" class="w-3.5 h-3.5"></i></div>
                    <select name="pendidikan_terakhir" class="{{ $selectClass }}">
                        <option value="">Pilih Pendidikan</option>
                        @foreach(['SD','SMP','SMA','SMK','D1','D2','D3','D4','S1','S2','S3'] as $pd)
                            <option value="{{ $pd }}" @selected(old('pendidikan_terakhir', $item->pendidikan_terakhir ?? '') === $pd)>{{ $pd }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Jurusan</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="book-open" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="jurusan" value="{{ old('jurusan', $item->jurusan ?? '') }}" placeholder="Contoh: Manajemen Bisnis" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Alamat Domisili</label>
                <textarea name="alamat" rows="2" placeholder="Alamat tempat tinggal saat ini" class="w-full p-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">{{ old('alamat', $item->alamat ?? '') }}</textarea>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Alamat Sesuai KTP</label>
                <textarea name="alamat_ktp" rows="2" placeholder="Alamat lengkap sesuai e-KTP" class="w-full p-2.5 text-xs font-semibold rounded-lg border border-slate-200 bg-white text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-[var(--theme-color-1)]/20 focus:border-[var(--theme-color-1)] transition">{{ old('alamat_ktp', $item->alamat_ktp ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <!-- 2. KONTAK, DARURAT & REKENING BANK -->
    <div class="{{ $sectionClass }}">
        <div class="{{ $sectionHeaderClass }}">
            <span class="w-6 h-6 rounded-md flex items-center justify-center shrink-0" style="background-color: {{ $themeColor1 }}15; color: {{ $themeColor1 }};">
                <i data-lucide="phone" class="w-3.5 h-3.5"></i>
            </span>
            <h4 class="text-xs font-bold text-slate-800 tracking-tight mb-0">Kontak, Darurat &amp; Rekening Bank</h4>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="field-group">
                <label class="{{ $labelClass }}">No. HP / WhatsApp</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="phone" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $item->no_hp ?? '') }}" placeholder="08123456789" class="{{ $inputClass }} font-mono-num">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="mail" class="w-3.5 h-3.5"></i></div>
                    <input type="email" name="email" value="{{ old('email', $item->email ?? '') }}" placeholder="karyawan@email.com" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Kontak Darurat</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="phone-call" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="kontak_darurat" value="{{ old('kontak_darurat', $item->kontak_darurat ?? '') }}" placeholder="No. telepon darurat" class="{{ $inputClass }} font-mono-num">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Hubungan Darurat</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="users" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="hubungan_kontak_darurat" value="{{ old('hubungan_kontak_darurat', $item->hubungan_kontak_darurat ?? '') }}" placeholder="Orang Tua / Pasangan" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Nama Bank</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="landmark" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="nama_bank" value="{{ old('nama_bank', $item->nama_bank ?? '') }}" placeholder="BCA / Mandiri / BRI" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">No. Rekening</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="credit-card" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="no_rekening" value="{{ old('no_rekening', $item->no_rekening ?? '') }}" placeholder="Nomor rekening" class="{{ $inputClass }} font-mono-num">
                </div>
            </div>

            <div class="field-group sm:col-span-2">
                <label class="{{ $labelClass }}">Nama Pemilik Rekening</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="user" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="nama_rekening" value="{{ old('nama_rekening', $item->nama_rekening ?? '') }}" placeholder="Nama sesuai buku tabungan" class="{{ $inputClass }}">
                </div>
            </div>
        </div>
    </div>

    <!-- 3. PENEMPATAN & KATEGORI KERJA SOP -->
    <div class="{{ $sectionClass }}">
        <div class="{{ $sectionHeaderClass }}">
            <span class="w-6 h-6 rounded-md flex items-center justify-center shrink-0" style="background-color: {{ $themeColor1 }}15; color: {{ $themeColor1 }};">
                <i data-lucide="briefcase" class="w-3.5 h-3.5"></i>
            </span>
            <h4 class="text-xs font-bold text-slate-800 tracking-tight mb-0">Penempatan, Jabatan &amp; Kategori Kerja</h4>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="field-group">
                <label class="{{ $labelClass }}">Divisi</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></div>
                    <select name="divisi_id" class="{{ $selectClass }}">
                        <option value="">-- Pilih Divisi --</option>
                        @foreach($divisiList as $d)
                            <option value="{{ $d->id }}" @selected(old('divisi_id', $item->divisi_id ?? '') == $d->id)>{{ $d->nama_divisi }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Jabatan</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="briefcase" class="w-3.5 h-3.5"></i></div>
                    <select name="jabatan_id" id="kar_jabatan_id" class="{{ $selectClass }}">
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach($jabatanList as $j)
                            <option value="{{ $j->id }}" data-kategori="{{ $j->kategori_default }}" @selected(old('jabatan_id', $item->jabatan_id ?? '') == $j->id)>{{ $j->nama_jabatan }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @php
                $selectedCabangIds = collect(old('cabang_ids', $item ? ($item->cabangs->pluck('id')->all() ?: ($item->cabang_id ? [$item->cabang_id] : [])) : []))->map(fn ($id) => (int) $id)->all();
            @endphp
            <div class="field-group sm:col-span-2">
                <label class="{{ $labelClass }}">Lokasi Cabang Absen <span class="text-slate-400 font-normal">(Bisa pilih lebih dari 1)</span></label>
                <div class="flex flex-wrap gap-2 p-2.5 rounded-lg border border-slate-200 bg-slate-50/50 max-h-40 overflow-y-auto">
                    @forelse($cabangList ?? [] as $cb)
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white border border-slate-200/80 hover:border-pink-300 cursor-pointer text-xs font-semibold text-slate-700 shadow-2xs transition">
                            <input type="checkbox" name="cabang_ids[]" value="{{ $cb->id }}"
                                   @checked(in_array((int) $cb->id, $selectedCabangIds, true))
                                   class="w-3.5 h-3.5 rounded border-slate-300 text-pink-600 focus:ring-pink-500 shrink-0">
                            <span class="whitespace-nowrap">{{ $cb->nama_cabang }}</span>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-mono-num font-bold text-slate-500 shrink-0">{{ $cb->radius_cabang }}m</span>
                        </label>
                    @empty
                        <span class="text-[11px] text-slate-400">Belum ada cabang aktif.</span>
                    @endforelse
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Kategori Kerja <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="layers" class="w-3.5 h-3.5"></i></div>
                    <select name="kategori_kerja" id="kar_kategori_kerja" class="{{ $selectClass }}">
                        @foreach($kategoriList ?? [] as $kat)
                            <option value="{{ $kat->kode }}" @selected(old('kategori_kerja', $item->kategori_kerja ?? 'staff_kantor') === $kat->kode)>
                                {{ $kat->nama_kategori }}{{ $kat->ringkasan_aturan ? ' (' . $kat->ringkasan_aturan . ')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field-group {{ ($item?->isHostLive() ?? false) ? '' : 'hidden' }}" id="kar_warna_wrap">
                <label class="{{ $labelClass }}">Warna Badge Roster (Host Live)</label>
                <div class="h-[36px] px-2.5 rounded-lg border border-slate-200 bg-white flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <input type="color" name="warna_badge" id="kar_warna_badge"
                               value="{{ old('warna_badge', $item?->warna_badge ?: '#EC4899') }}"
                               class="w-6 h-6 rounded border-0 p-0 bg-transparent cursor-pointer">
                        <span id="kar_warna_hex" class="text-xs font-mono-num font-bold text-slate-700">{{ old('warna_badge', $item?->warna_badge ?: '#EC4899') }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                        @foreach(['#EC4899', '#0EA5E9', '#8B5CF6', '#10B981', '#F59E0B', '#6366F1'] as $swatch)
                            <button type="button" data-swatch="{{ $swatch }}"
                                    class="w-4 h-4 rounded-full border border-black/10 cursor-pointer kar-warna-swatch"
                                    style="background-color: {{ $swatch }};" title="{{ $swatch }}"></button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Status Karyawan <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="badge-check" class="w-3.5 h-3.5"></i></div>
                    <select name="status_karyawan" class="{{ $selectClass }}">
                        @foreach(['Tetap', 'Kontrak', 'Probation', 'Freelance'] as $sk)
                            <option value="{{ $sk }}" @selected(old('status_karyawan', $item->status_karyawan ?? 'Tetap') === $sk)>{{ $sk }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Tanggal Masuk</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-slate-400 z-10"><i data-lucide="calendar" class="w-3.5 h-3.5"></i></div>
                    <input type="text" name="tanggal_masuk" value="{{ old('tanggal_masuk', isset($item->tanggal_masuk) ? $item->tanggal_masuk->format('Y-m-d') : date('Y-m-d')) }}" class="flatpickr-date {{ $inputClass }} cursor-pointer">
                </div>
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Foto Profil</label>
                <input type="file" name="foto" accept="image/*" class="w-full h-[36px] text-xs text-slate-600 rounded-lg border border-slate-200 bg-white file:h-full file:mr-2.5 file:px-3 file:border-0 file:border-r file:border-slate-200 file:text-xs file:font-bold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100 cursor-pointer">
            </div>

            <div class="field-group">
                <label class="{{ $labelClass }}">Status Keaktifan</label>
                <label class="h-[36px] px-3 rounded-lg border border-slate-200 bg-white flex items-center justify-between cursor-pointer hover:border-slate-300 transition">
                    <span class="text-xs font-semibold text-slate-700">Status Karyawan Aktif</span>
                    <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $item->is_aktif ?? true)) class="rounded border-slate-300 cursor-pointer">
                </label>
            </div>
        </div>
    </div>

    <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
        <button type="button" class="h-[34px] px-4 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 text-xs font-bold cursor-pointer" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="h-[34px] px-4 text-xs font-bold text-white rounded-lg shadow-xs hover:opacity-90 inline-flex items-center gap-1.5 cursor-pointer"
                style="background: linear-gradient(135deg, {{ $themeColor1 }}, {{ $themeColor2 }});">
            <i data-lucide="save" class="w-3.5 h-3.5"></i><span>{{ $item ? 'Simpan Perubahan' : 'Simpan Karyawan' }}</span>
        </button>
    </div>
</form>

<script>
    if (window.lucide) window.lucide.createIcons();
    if (typeof flatpickr !== 'undefined') {
        document.querySelectorAll('#formKaryawanModal .flatpickr-date').forEach(function (el) {
            if (!el._flatpickr) {
                flatpickr(el, { locale: 'id', dateFormat: 'Y-m-d', altInput: true, altFormat: 'd M Y' });
            }
        });
    }
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
        const $m = $('#formKaryawanModal').closest('.modal');
        $('#formKaryawanModal select.select2').each(function () {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({ theme: 'v2', width: '100%', dropdownParent: $m.length ? $m : $(document.body) });
            }
        });
        @if(!$item)
            $('#kar_jabatan_id').on('change', function () {
                const kat = $(this).find('option:selected').data('kategori');
                if (kat) {
                    $('#kar_kategori_kerja').val(kat).trigger('change');
                }
            });
        @endif
        function toggleKarWarna() {
            const kat = String($('#kar_kategori_kerja').val() || '').toLowerCase();
            const isHost = ['hl', 'host_live'].includes(kat);
            $('#kar_warna_wrap').toggleClass('hidden', !isHost);
            $('#kar_warna_badge').prop('disabled', !isHost);
        }
        toggleKarWarna();
        $('#kar_kategori_kerja').on('change', toggleKarWarna);
        $('#kar_warna_badge').on('input change', function () {
            $('#kar_warna_hex').text(String($(this).val() || '').toUpperCase());
        });
        $('.kar-warna-swatch').on('click', function () {
            const c = $(this).data('swatch');
            $('#kar_warna_badge').val(c).trigger('change');
        });
    }
</script>
