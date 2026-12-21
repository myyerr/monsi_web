<section class="sheet p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-semibold text-[#13222E]">Kalender Kehadiran — {{ $calendar['month_label'] }}</h2>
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
                                'high' => 'bg-[#0F766E] text-white border-[#0F766E]',
                                'mid' => 'bg-[#14B8A6] text-white border-[#14B8A6]',
                                'low' => 'bg-[#5EEAD4] text-[#13222E] border-[#5EEAD4]',
                                'tiny' => 'bg-[#CCFBF1] text-[#13222E] border-[#99F6E4]',
                                'izin' => 'bg-[#FEF3C7] text-[#B45309] border-[#FCD34D]',
                                'absent' => 'bg-white text-[#BE123C] border-dashed border-[#FB7185]',
                                'off' => 'bg-[#F5F7F9] text-[#94A3B8] border-[#E2E8F0]',
                                default => 'bg-white text-[#94A3B8] border-[#E2E8F0]',
                            };
                        @endphp
                        <div class="h-14 p-1.5 rounded-lg border flex flex-col justify-between text-left {{ $style }} {{ $cell['is_today'] ? 'ring-2 ring-[#B45309]' : '' }}" title="{{ $cell['holiday'] ?? ($cell['minutes'] > 0 ? intdiv($cell['minutes'],60).'j '.($cell['minutes']%60).'m' : '') }}">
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
            <div class="mt-3 flex flex-wrap gap-3 text-[11px] text-[#526575]">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-dashed border-[#FB7185] bg-white inline-block"></span> Tidak hadir</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#CCFBF1] inline-block"></span> &lt; 60m</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#5EEAD4] inline-block"></span> 1–3j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#14B8A6] inline-block"></span> 3–6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#0F766E] inline-block"></span> &ge; 6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#F5F7F9] border border-[#E2E8F0] inline-block"></span> Libur/akhir pekan</span>
            </div>
        </div>

        <div class="p-3.5 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] text-xs space-y-2 h-fit">
            <div class="font-semibold text-[#13222E] pb-1.5 border-b border-[#DCE3EA]">Ringkasan {{ $calendar['month_label'] }}</div>
            <div class="flex justify-between"><span class="text-[#526575]">Hari hadir</span><span class="font-mono-data font-semibold">{{ $calendar['present_days'] }}/{{ $calendar['work_days'] }} hari</span></div>
            <div class="flex justify-between"><span class="text-[#526575]">Kehadiran</span><span class="font-mono-data font-semibold text-[#0F766E]">{{ $calendar['attendance_pct'] }}%</span></div>
            <div class="flex justify-between"><span class="text-[#526575]">Total di lab</span><span class="font-mono-data font-semibold">{{ $calendar['total_hours'] }} jam</span></div>
            <div class="flex justify-between"><span class="text-[#526575]">Rata-rata datang</span><span class="font-mono-data font-semibold">{{ $calendar['avg_in'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#526575]">Rata-rata pulang</span><span class="font-mono-data font-semibold">{{ $calendar['avg_out'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#526575]">Jam / minggu</span><span class="font-mono-data font-semibold">{{ $calendar['hours_per_week'] }}</span></div>
        </div>
    </div>
</section>
