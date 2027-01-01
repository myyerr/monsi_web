<section class="sheet p-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-sm font-semibold text-[var(--ink)]">{{ $title ?? 'Kalender Kehadiran Lab' }}: {{ $labCalendar['month_label'] }}</h2>
            <p class="text-[11px] text-[var(--muted)]">Klik tanggal untuk lihat kehadiran, lalu klik nama mahasiswa untuk cek domain harian &bull; Total {{ $labCalendar['total_student_days'] }} kunjungan.</p>
        </div>
        <div class="flex items-center gap-1.5 no-print">
            <a href="{{ request()->fullUrlWithQuery(['month' => $labCalendar['prev_month']]) }}" aria-label="Bulan sebelumnya" class="btn-secondary text-xs py-1 px-2.5 min-h-[34px]">&larr;</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => today()->format('Y-m')]) }}" class="btn-secondary text-xs py-1 px-2.5 min-h-[34px]">Bulan ini</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => $labCalendar['next_month']]) }}" aria-label="Bulan berikutnya" class="btn-secondary text-xs py-1 px-2.5 min-h-[34px]">&rarr;</a>
        </div>
    </div>

    <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold text-[var(--muted)] mb-1.5">
        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
    </div>
    <div class="grid grid-cols-7 gap-1.5">
        @foreach($labCalendar['cells'] as $idx => $cell)
            @if($cell === null)
                <div class="h-12 rounded-lg"></div>
            @else
                @php
                    $cls = match($cell['level']) {
                        3 => 'bg-[#1E2A3B] text-[#F3EDE2] border-[#1E2A3B] hover:opacity-90',
                        2 => 'bg-[#EFB03C] text-[#1E2A3B] border-[#EFB03C] hover:opacity-90',
                        1 => 'bg-[#FBE8BE] text-[#7A5310] border-[#EFB03C]/50 hover:opacity-90',
                        default => $cell['is_weekend'] ? 'bg-[var(--card2)] text-[var(--muted)] border-[var(--line)] hover:border-[#EFB03C]' : 'bg-[var(--card)] text-[var(--muted)] border-[var(--line)] hover:border-[#EFB03C]',
                    };
                @endphp
                <button type="button"
                    onclick="openLabDayModal({{ $idx }})"
                    class="cal-day-btn h-12 p-1.5 rounded-[12px] border flex flex-col justify-between text-left cursor-pointer {{ $cls }} {{ $cell['is_today'] ? 'ring-2 ring-[#EFB03C]' : '' }}"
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

<dialog id="lab-day-modal" class="rounded-lg p-0 border border-[var(--line)] shadow-2xl w-full max-w-md m-auto">
    <div class="p-5 bg-[var(--card)]">
        <div class="flex items-start justify-between gap-2 mb-3">
            <div>
                <h3 id="lab-day-title" class="text-sm font-bold text-[var(--ink)]">Ringkasan Kehadiran</h3>
                <p id="lab-day-sub" class="text-[11px] text-[var(--muted)] mt-0.5"></p>
            </div>
            <button type="button" aria-label="Tutup ringkasan" onclick="document.getElementById('lab-day-modal').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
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
            list.innerHTML = '<div class="p-3 rounded-lg bg-[var(--card2)] text-[var(--muted)]">Tidak ada catatan kehadiran.</div>';
        } else {
            list.innerHTML = cell.attendees.map(function (a) {
                const clock = (a.in && a.out) ? (a.in + ' - ' + a.out) : (a.in ? ('Masuk ' + a.in) : '');
                const pill = a.status === 'hadir_penuh' ? 'pill-teal' : (a.status === 'izin' ? 'pill-slate' : 'pill-amber');
                const domains = Array.isArray(a.domains) ? a.domains : [];
                let domHtml = '';
                if (domains.length > 0) {
                    domHtml = '<div class="max-h-48 overflow-y-auto rounded-md border border-[var(--line)]">' +
                        '<table class="w-full text-left text-[11px]">' +
                            '<thead class="sticky top-0 bg-[var(--card2)] text-[var(--muted)] border-b border-[var(--line)]">' +
                                '<tr><th class="px-2 py-1 font-semibold w-12">Jam</th><th class="px-2 py-1 font-semibold">Domain</th><th class="px-2 py-1 font-semibold text-right">Kategori</th></tr>' +
                            '</thead>' +
                            '<tbody class="divide-y divide-[var(--line2)]/70 bg-[var(--card)]">' +
                            domains.map(function (d) {
                                const dp = d.category === 'productive' ? 'pill-teal' : (d.category === 'distraction' ? 'pill-crimson' : 'pill-slate');
                                const dl = d.category === 'productive' ? 'produktif' : (d.category === 'distraction' ? 'distraksi' : 'netral');
                                return '<tr>' +
                                    '<td class="px-2 py-1 font-mono-data text-[10px] text-[var(--muted)] whitespace-nowrap">' + esc(d.last_seen_time || '-') + '</td>' +
                                    '<td class="px-2 py-1 font-mono-data text-[var(--ink)] break-all">' + esc(d.domain) + ' <span class="text-[10px] text-[var(--muted)]">(' + esc(d.hit_count) + 'x)</span></td>' +
                                    '<td class="px-2 py-1 text-right whitespace-nowrap"><span class="pill ' + dp + '">' + dl + '</span></td>' +
                                '</tr>';
                            }).join('') +
                            '</tbody>' +
                        '</table>' +
                    '</div>';
                } else {
                    domHtml = '<p class="text-[11px] text-[var(--muted)]">Belum ada domain tercatat pada tanggal ini.</p>';
                }
                const detailLink = (window.__labCalDetailPrefix && a.student_id)
                    ? '<div class="mt-2 pt-2 border-t border-[var(--line)] text-right"><a href="' + window.__labCalDetailPrefix + encodeURIComponent(a.student_id) + '?dns_date=' + encodeURIComponent(cell.date) + '" class="text-[11px] font-semibold text-[var(--saffron-ink)] hover:underline">Buka detail mahasiswa</a></div>'
                    : '';
                return '<details class="rounded-lg bg-[var(--card2)] border border-[var(--line)] overflow-hidden">' +
                    '<summary class="p-2.5 flex items-center justify-between gap-2 cursor-pointer list-none hover:bg-[var(--card2)]">' +
                        '<div class="min-w-0">' +
                            '<div class="font-semibold text-[var(--ink)] truncate">' + esc(a.name) + '</div>' +
                            '<div class="font-mono-data text-[11px] text-[var(--muted)]">' + esc(a.nim) + (clock ? ' &bull; ' + esc(clock) : '') + ' &bull; ' + domains.length + ' domain</div>' +
                        '</div>' +
                        '<div class="text-right shrink-0">' +
                            '<div class="font-mono-data font-semibold text-[var(--ink)]">' + esc(a.duration) + '</div>' +
                            '<span class="pill ' + pill + '">' + (a.minutes > 0 ? 'Fokus ' + esc(a.focus) + '%' : esc(a.status)) + '</span>' +
                        '</div>' +
                    '</summary>' +
                    '<div class="px-3 py-2.5 bg-[var(--card)] border-t border-[var(--line)]">' +
                        '<div class="text-[10px] font-semibold uppercase tracking-wide text-[var(--muted)] mb-1.5">Aktivitas Domain Harian</div>' +
                        domHtml +
                        detailLink +
                    '</div>' +
                '</details>';
            }).join('');
        }
        modal.showModal();
    };
</script>
