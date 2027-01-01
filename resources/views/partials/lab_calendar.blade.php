<section class="sheet p-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-sm font-semibold text-[#1A1A1D]">{{ $title ?? 'Kalender Kehadiran Lab' }}: {{ $labCalendar['month_label'] }}</h2>
            <p class="text-[11px] text-[#71717A]">Klik tanggal untuk lihat kehadiran, lalu klik nama mahasiswa untuk cek domain harian &bull; Total {{ $labCalendar['total_student_days'] }} kunjungan.</p>
        </div>
        <div class="flex items-center gap-1.5 no-print">
            <a href="{{ request()->fullUrlWithQuery(['month' => $labCalendar['prev_month']]) }}" aria-label="Bulan sebelumnya" class="btn-secondary text-xs py-1 px-2.5 min-h-[34px]">&larr;</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => today()->format('Y-m')]) }}" class="btn-secondary text-xs py-1 px-2.5 min-h-[34px]">Bulan ini</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => $labCalendar['next_month']]) }}" aria-label="Bulan berikutnya" class="btn-secondary text-xs py-1 px-2.5 min-h-[34px]">&rarr;</a>
        </div>
    </div>

    <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold text-[#71717A] mb-1.5">
        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
    </div>
    <div class="grid grid-cols-7 gap-1.5">
        @foreach($labCalendar['cells'] as $idx => $cell)
            @if($cell === null)
                <div class="h-12 rounded-lg"></div>
            @else
                @php
                    $cls = match($cell['level']) {
                        3 => 'bg-[#2563EB] text-white border-[#1C4EBD] hover:opacity-90',
                        2 => 'bg-[#6696F5] text-white border-[#2563EB] hover:opacity-90',
                        1 => 'bg-[#E8F0FF] text-[#133A91] border-[#A6C4FC] hover:opacity-90',
                        default => $cell['is_weekend'] ? 'bg-[#F7F7F8] text-[#9999A0] border-[#DADADC] hover:border-[#C4C4C8]' : 'bg-white text-[#71717A] border-[#DADADC] hover:border-[#C4C4C8]',
                    };
                @endphp
                <button type="button"
                    onclick="openLabDayModal({{ $idx }})"
                    class="cal-day-btn h-12 p-1.5 rounded-lg border flex flex-col justify-between text-left cursor-pointer {{ $cls }} {{ $cell['is_today'] ? 'ring-2 ring-[#18181B]' : '' }}"
                    title="Klik untuk ringkasan {{ $cell['date_label'] }}">
                    <div class="text-[11px] font-bold leading-none">{{ $cell['day'] }}</div>
                    <div class="text-[10px] font-mono-data leading-none">
                        {{ $cell['count'] > 0 ? $cell['count'].' mhs' : '' }}
                    </div>
                </button>
            @endif
        @endforeach
    </div>
</section>

<dialog id="lab-day-modal" class="rounded-lg p-0 border border-[#DADADC] shadow-2xl w-full max-w-md m-auto">
    <div class="p-5 bg-white">
        <div class="flex items-start justify-between gap-2 mb-3">
            <div>
                <h3 id="lab-day-title" class="text-sm font-bold text-[#1A1A1D]">Ringkasan Kehadiran</h3>
                <p id="lab-day-sub" class="text-[11px] text-[#71717A] mt-0.5"></p>
            </div>
            <button type="button" aria-label="Tutup ringkasan" onclick="document.getElementById('lab-day-modal').close()" class="text-[#71717A] hover:text-[#1A1A1D] text-lg leading-none px-1">&times;</button>
        </div>
        <div id="lab-day-list" class="space-y-2 max-h-80 overflow-y-auto text-xs"></div>
        <div class="mt-4 flex justify-end">
            <button type="button" onclick="document.getElementById('lab-day-modal').close()" class="btn-secondary text-xs">Tutup</button>
        </div>
    </div>
</dialog>

<script>
    window.__labCalCells = @json($labCalendar['cells']);
    window.__labCalDetailPrefix = @json(auth()->user()?->isAdmin() ? '/admin/students/' : (auth()->user()?->isDosen() ? '/dosen/students/' : ''));
    window.openLabDayModal = function (idx) {
        const cell = window.__labCalCells[idx];
        if (!cell) return;
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
        const modal = document.getElementById('lab-day-modal');
        document.getElementById('lab-day-title').textContent = cell.date_label;
        document.getElementById('lab-day-sub').textContent = cell.attendees.length > 0
            ? cell.attendees.length + ' mahasiswa tercatat. Klik nama untuk melihat aktivitas domain.'
            : 'Belum ada mahasiswa hadir tercatat pada tanggal ini.';
        const list = document.getElementById('lab-day-list');
        if (!cell.attendees.length) {
            list.innerHTML = '<div class="p-3 rounded-lg bg-[#F7F7F8] text-[#71717A]">Tidak ada catatan kehadiran.</div>';
        } else {
            list.innerHTML = cell.attendees.map(function (a) {
                const clock = (a.in && a.out) ? (a.in + ' - ' + a.out) : (a.in ? ('Masuk ' + a.in) : '');
                const pill = a.status === 'hadir_penuh' ? 'pill-teal' : (a.status === 'izin' ? 'pill-slate' : 'pill-amber');
                const domains = Array.isArray(a.domains) ? a.domains : [];
                let domHtml = '';
                if (domains.length > 0) {
                    domHtml = '<div class="max-h-48 overflow-y-auto rounded-md border border-[#DADADC]">' +
                        '<table class="w-full text-left text-[11px]">' +
                            '<thead class="sticky top-0 bg-[#F7F7F8] text-[#71717A] border-b border-[#DADADC]">' +
                                '<tr><th class="px-2 py-1 font-semibold w-12">Jam</th><th class="px-2 py-1 font-semibold">Domain</th><th class="px-2 py-1 font-semibold text-right">Kategori</th></tr>' +
                            '</thead>' +
                            '<tbody class="divide-y divide-[#DADADC]/70 bg-white">' +
                            domains.map(function (d) {
                                const dp = d.category === 'productive' ? 'pill-teal' : (d.category === 'distraction' ? 'pill-crimson' : 'pill-slate');
                                const dl = d.category === 'productive' ? 'produktif' : (d.category === 'distraction' ? 'distraksi' : 'netral');
                                return '<tr>' +
                                    '<td class="px-2 py-1 font-mono-data text-[10px] text-[#71717A] whitespace-nowrap">' + esc(d.last_seen_time || '-') + '</td>' +
                                    '<td class="px-2 py-1 font-mono-data text-[#1A1A1D] break-all">' + esc(d.domain) + ' <span class="text-[10px] text-[#71717A]">(' + esc(d.hit_count) + 'x)</span></td>' +
                                    '<td class="px-2 py-1 text-right whitespace-nowrap"><span class="pill ' + dp + '">' + dl + '</span></td>' +
                                '</tr>';
                            }).join('') +
                            '</tbody>' +
                        '</table>' +
                    '</div>';
                } else {
                    domHtml = '<p class="text-[11px] text-[#71717A]">Belum ada domain tercatat pada tanggal ini.</p>';
                }
                const detailLink = (window.__labCalDetailPrefix && a.student_id)
                    ? '<div class="mt-2 pt-2 border-t border-[#DADADC] text-right"><a href="' + window.__labCalDetailPrefix + encodeURIComponent(a.student_id) + '?dns_date=' + encodeURIComponent(cell.date) + '" class="text-[11px] font-semibold text-[#2563EB] hover:underline">Buka detail mahasiswa</a></div>'
                    : '';
                return '<details class="rounded-lg bg-[#F7F7F8] border border-[#DADADC] overflow-hidden">' +
                    '<summary class="p-2.5 flex items-center justify-between gap-2 cursor-pointer list-none hover:bg-[#F0F0F1]">' +
                        '<div class="min-w-0">' +
                            '<div class="font-semibold text-[#1A1A1D] truncate">' + esc(a.name) + '</div>' +
                            '<div class="font-mono-data text-[11px] text-[#71717A]">' + esc(a.nim) + (clock ? ' &bull; ' + esc(clock) : '') + ' &bull; ' + domains.length + ' domain</div>' +
                        '</div>' +
                        '<div class="text-right shrink-0">' +
                            '<div class="font-mono-data font-semibold text-[#1A1A1D]">' + esc(a.duration) + '</div>' +
                            '<span class="pill ' + pill + '">' + (a.minutes > 0 ? 'Fokus ' + esc(a.focus) + '%' : esc(a.status)) + '</span>' +
                        '</div>' +
                    '</summary>' +
                    '<div class="px-3 py-2.5 bg-white border-t border-[#DADADC]">' +
                        '<div class="text-[10px] font-semibold uppercase tracking-wide text-[#71717A] mb-1.5">Aktivitas Domain Harian</div>' +
                        domHtml +
                        detailLink +
                    '</div>' +
                '</details>';
            }).join('');
        }
        modal.showModal();
    };
</script>
