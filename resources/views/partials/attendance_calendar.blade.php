<section class="sheet p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-semibold text-[var(--ink)]">Kalender Kehadiran: {{ $calendar['month_label'] }}</h2>
            <p class="text-[11px] text-[#526575]">Warna menunjukkan durasi di lab per hari kerja (WIB).</p>
        </div>
        <div class="flex items-center gap-1.5 no-print">
            <a href="{{ request()->fullUrlWithQuery(['month' => $calendar['prev_month']]) }}" class="btn-secondary text-xs py-1 px-2.5">&larr;</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => today()->format('Y-m')]) }}" class="btn-secondary text-xs py-1 px-2.5">Bulan ini</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => $calendar['next_month']]) }}" class="btn-secondary text-xs py-1 px-2.5">&rarr;</a>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-4 gap-4">
        <div class="xl:col-span-3">
            <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold text-[#526575] mb-1.5">
                <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
            </div>
            <div class="grid grid-cols-7 gap-1.5">
                @foreach($calendar['cells'] as $cell)
                    @if($cell === null)
                        <div class="h-14 rounded-lg bg-transparent"></div>
                    @else
                        @php
                            $style = match($cell['bucket']) {
                                'high' => 'bg-[#1E2A3B] text-[#F3EDE2] border-[#1E2A3B]',
                                'mid' => 'bg-[#EFB03C] text-[#1E2A3B] border-[#EFB03C]',
                                'low' => 'bg-[#FBE8BE] text-[#7A5310] border-[#EFB03C]/50',
                                'tiny' => 'bg-[#F7EBD6] text-[#1E2A3B] border-[#E7DFD2]',
                                'izin' => 'bg-[#BCCDDF]/45 text-[#1E2A3B] border-[#BCCDDF]',
                                'absent' => 'bg-[var(--card)] text-[#D2663F] border-dashed border-[#D2663F]/60',
                                'off' => 'bg-[var(--card2)] text-[var(--muted)] border-[var(--line)]',
                                default => 'bg-[var(--card)] text-[var(--muted)] border-[var(--line)]',
                            };
                        @endphp
                        <div class="h-14 p-1.5 rounded-[12px] border flex flex-col justify-between text-left {{ $style }} {{ $cell['is_today'] ? 'ring-2 ring-[#EFB03C]' : '' }}" title="{{ $cell['holiday'] ?? ($cell['minutes'] > 0 ? intdiv($cell['minutes'],60).'j '.($cell['minutes']%60).'m' : '') }}">
                            <div class="text-xs font-bold leading-none">{{ $cell['day'] }}</div>
                            <div class="text-[9px] font-mono-data leading-tight truncate">
                                @if($cell['in'] && $cell['out'])
                                    {{ $cell['in'] }}–{{ $cell['out'] }}
                                @elseif($cell['bucket'] === 'absent')
                                    Absen
                                @elseif($cell['bucket'] === 'izin')
                                    Izin
                                @elseif($cell['holiday'])
                                    Libur
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="mt-3 flex flex-wrap gap-3 text-[11px] text-[var(--muted)]">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-dashed border-[#D2663F] bg-[var(--card)] inline-block"></span> Tidak hadir</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#F7EBD6] border border-[#E7DFD2] inline-block"></span> &lt; 60m</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#FBE8BE] border border-[#EFB03C]/50 inline-block"></span> 1–3j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#EFB03C] inline-block"></span> 3–6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#1E2A3B] inline-block"></span> &ge; 6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[var(--card2)] border border-[var(--line)] inline-block"></span> Libur/akhir pekan</span>
            </div>
        </div>

        <div class="sheet-inset p-4 text-xs space-y-2 h-fit">
            <div class="font-bold text-[var(--ink)] pb-1.5 border-b border-[var(--line)]">Ringkasan {{ $calendar['month_label'] }}</div>
            <div class="flex justify-between"><span class="text-[var(--ink)]">Hari hadir</span><span class="font-mono-data font-bold text-[var(--ink)]">{{ $calendar['present_days'] }}/{{ $calendar['work_days'] }} hari</span></div>
            <div class="flex justify-between"><span class="text-[var(--ink)]">Kehadiran</span><span class="font-mono-data font-bold text-[var(--saffron-ink)]">{{ $calendar['attendance_pct'] }}%</span></div>
            <div class="flex justify-between"><span class="text-[var(--ink)]">Total di lab</span><span class="font-mono-data font-bold text-[var(--ink)]">{{ $calendar['total_hours'] }} jam</span></div>
            <div class="flex justify-between"><span class="text-[var(--ink)]">Rata-rata datang</span><span class="font-mono-data font-bold text-[var(--ink)]">{{ $calendar['avg_in'] }}</span></div>
            <div class="flex justify-between"><span class="text-[var(--ink)]">Rata-rata pulang</span><span class="font-mono-data font-bold text-[var(--ink)]">{{ $calendar['avg_out'] }}</span></div>
            <div class="flex justify-between"><span class="text-[var(--ink)]">Jam / minggu</span><span class="font-mono-data font-bold text-[var(--ink)]">{{ $calendar['hours_per_week'] }}</span></div>
        </div>
    </div>
</section>
