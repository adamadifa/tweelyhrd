<div id="hostSesiDetailModal"
     class="fixed inset-0 z-[9998] hidden items-end sm:items-center justify-center bg-slate-950/55 backdrop-blur-[2px] p-0 sm:p-4 opacity-0 transition-opacity duration-300 ease-out"
     onclick="if (event.target === this) closeHostSesiDetail()">
    <div id="hostSesiDetailSheet"
         class="w-full max-w-md bg-slate-50 rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden max-h-[88vh] flex flex-col translate-y-full sm:translate-y-6 transition-transform duration-300"
         style="transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1);">
        <div class="px-5 pt-2.5 pb-4 text-white shrink-0 relative overflow-hidden"
             style="background: linear-gradient(135deg, {{ $t['primary'] }}, {{ $t['primary_light'] }});">
            <svg class="pointer-events-none absolute -right-8 -top-8 w-32 h-32 text-white/10" viewBox="0 0 120 120" fill="currentColor"><circle cx="60" cy="60" r="56" /></svg>
            <div class="w-10 h-1 rounded-full bg-white/35 mx-auto mb-3 sm:hidden"></div>
            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center shrink-0">
                        <ion-icon name="videocam" class="text-xl text-white"></ion-icon>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[11px] font-medium text-white/80 truncate" id="hsd_tanggal">-</div>
                        <div class="text-sm font-semibold tracking-tight truncate" id="hsd_title">-</div>
                    </div>
                </div>
                <button type="button" onclick="closeHostSesiDetail()"
                        class="w-8 h-8 rounded-xl bg-white/20 hover:bg-white/30 text-white flex items-center justify-center shrink-0 cursor-pointer transition active:scale-90">
                    <ion-icon name="close" class="text-lg"></ion-icon>
                </button>
            </div>
        </div>

        <div class="p-3.5 space-y-2.5 overflow-y-auto text-xs pb-6">
            {{-- Ringkasan Sesi (Vertikal Compact, Font Halus) --}}
            <div class="bg-white rounded-xl border border-slate-200/75 shadow-2xs overflow-hidden">
                <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                        <ion-icon name="radio-outline" class="text-sm text-slate-400"></ion-icon>
                        <span>Ringkasan Sesi</span>
                    </span>
                    <span id="hsd_status_badge" class="px-2 py-0.5 rounded-md text-[10.5px] font-medium bg-slate-100 text-slate-700">-</span>
                </div>
                <div class="divide-y divide-slate-100 px-3">
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-400">
                            <ion-icon name="time-outline" class="text-xs text-slate-400"></ion-icon>
                            <span>Jam Live</span>
                        </span>
                        <span class="text-xs font-semibold text-slate-800 tabular-nums" id="hsd_jam">-</span>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-400">
                            <ion-icon name="hourglass-outline" class="text-xs text-amber-500"></ion-icon>
                            <span>Durasi / Telat</span>
                        </span>
                        <span class="text-xs font-semibold text-slate-800 tabular-nums" id="hsd_durasi">-</span>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-[11px] text-slate-400">
                            <ion-icon name="wallet-outline" class="text-xs text-emerald-600"></ion-icon>
                            <span>Upah Sesi</span>
                        </span>
                        <span class="text-xs font-semibold text-emerald-700 tabular-nums" id="hsd_upah">Rp 0</span>
                    </div>
                </div>
            </div>

            {{-- Foto Selfie Masuk & Pulang --}}
            <div id="hsd_foto_section" class="hidden grid grid-cols-2 gap-2.5">
                <div id="hsd_foto_in_wrap" class="hidden relative rounded-xl border border-slate-200/80 overflow-hidden bg-slate-900 shadow-2xs">
                    <img id="hsd_foto_in" src="" class="w-full aspect-[4/3] object-cover">
                    <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/65 backdrop-blur-xs text-white text-[10.5px] font-medium">Selfie Masuk</span>
                </div>
                <div id="hsd_foto_out_wrap" class="hidden relative rounded-xl border border-slate-200/80 overflow-hidden bg-slate-900 shadow-2xs">
                    <img id="hsd_foto_out" src="" class="w-full aspect-[4/3] object-cover">
                    <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/65 backdrop-blur-xs text-white text-[10.5px] font-medium">Selfie Pulang</span>
                </div>
            </div>

            {{-- Detail Laporan Hasil Live --}}
            <div class="bg-white rounded-xl border border-slate-200/75 shadow-2xs overflow-hidden">
                <div class="px-3 py-2 flex items-center justify-between bg-slate-50/50 border-b border-slate-100">
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                        <ion-icon name="bar-chart-outline" class="text-sm text-slate-400"></ion-icon>
                        <span>Laporan Hasil Live</span>
                    </span>
                    <span id="hsd_rep_status" class="px-2 py-0.5 rounded-md text-[10.5px] font-medium bg-slate-100 text-slate-600">-</span>
                </div>

                <div id="hsd_rep_body" class="divide-y divide-slate-100">
                    <div class="grid grid-cols-3 divide-x divide-slate-100 text-center">
                        <div class="py-2.5 px-2">
                            <div class="inline-flex items-center gap-1 text-[11px] text-slate-400">
                                <ion-icon name="bag-handle-outline" class="text-xs text-sky-500"></ion-icon>
                                <span>Qty Terjual</span>
                            </div>
                            <div class="text-xs font-semibold text-slate-800 tabular-nums mt-0.5" id="hsd_qty">0</div>
                        </div>
                        <div class="py-2.5 px-2">
                            <div class="inline-flex items-center gap-1 text-[11px] text-slate-400">
                                <ion-icon name="checkmark-circle-outline" class="text-xs text-emerald-600"></ion-icon>
                                <span>Qty Efektif</span>
                            </div>
                            <div class="text-xs font-semibold text-emerald-700 tabular-nums mt-0.5" id="hsd_qty_efektif">0</div>
                        </div>
                        <div class="py-2.5 px-2">
                            <div class="inline-flex items-center gap-1 text-[11px] text-slate-400">
                                <ion-icon name="hand-left-outline" class="text-xs text-pink-500"></ion-icon>
                                <span>Tap Layar</span>
                            </div>
                            <div class="text-xs font-semibold text-slate-800 tabular-nums mt-0.5" id="hsd_tap">0</div>
                        </div>
                    </div>
                    <div id="hsd_cohost_badge" class="hidden px-3 py-2 bg-indigo-50/60 text-[11px] font-medium text-indigo-700 flex items-center gap-1.5">
                        <ion-icon name="people-outline" class="text-sm"></ion-icon>
                        <span>Sesi Live Berdua / Co-Host</span>
                    </div>
                    <div id="hsd_ss_wrap" class="hidden p-3 space-y-1.5">
                        <div class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-500">
                            <ion-icon name="image-outline" class="text-xs text-slate-400"></ion-icon>
                            <span>Screenshot Bukti Live</span>
                        </div>
                        <img id="hsd_ss" src="" class="w-full max-h-60 object-contain rounded-lg border border-slate-200/80 bg-slate-50/50">
                    </div>
                </div>

                <div id="hsd_rep_empty" class="hidden py-5 text-center text-[11px] text-slate-400">
                    <ion-icon name="document-text-outline" class="text-xl block mx-auto mb-1 text-slate-300"></ion-icon>
                    Belum ada laporan hasil live untuk sesi ini.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function openHostSesiDetail(d) {
        const modal = document.getElementById('hostSesiDetailModal');
        const sheet = document.getElementById('hostSesiDetailSheet');
        if (!modal || !sheet) return;

        document.getElementById('hsd_tanggal').textContent = d.tanggal || '-';
        document.getElementById('hsd_title').textContent = d.title || '-';
        document.getElementById('hsd_jam').textContent = d.jam || '-';
        document.getElementById('hsd_durasi').textContent = d.durasi || '-';
        document.getElementById('hsd_upah').textContent = d.upah || 'Rp 0';

        const st = document.getElementById('hsd_status_badge');
        st.textContent = d.statusLabel || '-';
        st.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold ' + (d.statusClass || 'bg-slate-200 text-slate-700');

        const fotoSec = document.getElementById('hsd_foto_section');
        const inWrap = document.getElementById('hsd_foto_in_wrap');
        const outWrap = document.getElementById('hsd_foto_out_wrap');
        if (d.fotoIn || d.fotoOut) {
            fotoSec.classList.remove('hidden');
            if (d.fotoIn) {
                document.getElementById('hsd_foto_in').src = d.fotoIn;
                inWrap.classList.remove('hidden');
            } else {
                inWrap.classList.add('hidden');
            }
            if (d.fotoOut) {
                document.getElementById('hsd_foto_out').src = d.fotoOut;
                outWrap.classList.remove('hidden');
            } else {
                outWrap.classList.add('hidden');
            }
        } else {
            fotoSec.classList.add('hidden');
        }

        const repStatus = document.getElementById('hsd_rep_status');
        const repBody = document.getElementById('hsd_rep_body');
        const repEmpty = document.getElementById('hsd_rep_empty');

        if (d.hasReport) {
            repBody.classList.remove('hidden');
            repEmpty.classList.add('hidden');
            repStatus.textContent = d.repStatus || 'Pending';
            repStatus.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold ' + (d.repStatusClass || 'bg-amber-100 text-amber-700');
            document.getElementById('hsd_qty').textContent = d.qty ?? '0';
            document.getElementById('hsd_qty_efektif').textContent = d.qtyEfektif ?? '0';
            document.getElementById('hsd_tap').textContent = d.tap ?? '0';

            const cohostEl = document.getElementById('hsd_cohost_badge');
            cohostEl.classList.toggle('hidden', !d.isCohost);

            const ssWrap = document.getElementById('hsd_ss_wrap');
            if (d.screenshot) {
                document.getElementById('hsd_ss').src = d.screenshot;
                ssWrap.classList.remove('hidden');
            } else {
                ssWrap.classList.add('hidden');
            }
        } else {
            repBody.classList.add('hidden');
            repEmpty.classList.remove('hidden');
            repStatus.textContent = 'Belum Ada';
            repStatus.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500';
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                modal.classList.add('opacity-100');
                sheet.classList.remove('translate-y-full', 'sm:translate-y-6');
                sheet.classList.add('translate-y-0');
            });
        });
    }

    function closeHostSesiDetail() {
        const modal = document.getElementById('hostSesiDetailModal');
        const sheet = document.getElementById('hostSesiDetailSheet');
        if (!modal || !sheet) return;
        modal.classList.remove('opacity-100');
        modal.classList.add('opacity-0');
        sheet.classList.remove('translate-y-0');
        sheet.classList.add('translate-y-full', 'sm:translate-y-6');
        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 300);
    }
</script>
