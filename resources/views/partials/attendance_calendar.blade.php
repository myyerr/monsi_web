<section class="sheet p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-semibold text-[#122026]">Kalender Kehadiran: {{ $calendar['month_label'] }}</h2>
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
                                'high' => 'bg-[#156CB0] text-white border-[#171F4D]',
                                'mid' => 'bg-[#2B8CD6] text-white border-[#171F4D]',
                                'low' => 'bg-[#38BDF8] text-[#111827] border-[#171F4D]',
                                'tiny' => 'bg-[#DCEBFA] text-[#111827] border-[#156CB0]',
                                'izin' => 'bg-[#E0E7FF] text-[#3730A3] border-[#818CF8]',
                                'absent' => 'bg-white text-[#BE123C] border-dashed border-[#FB7185]',
                                'off' => 'bg-[#EDF2F7] text-[#9CA3AF] border-[#D1D5DB]',
                                default => 'bg-white text-[#9CA3AF] border-[#D1D5DB]',
                            };
                        @endphp
                        <div class="h-14 p-1.5 rounded-lg border flex flex-col justify-between text-left {{ $style }} {{ $cell['is_today'] ? 'ring-2 ring-[#171F4D]' : '' }}" title="{{ $cell['holiday'] ?? ($cell['minutes'] > 0 ? intdiv($cell['minutes'],60).'j '.($cell['minutes']%60).'m' : '') }}">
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
            <div class="mt-3 flex flex-wrap gap-3 text-[11px] text-[#4B5563]">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-dashed border-[#FB7185] bg-white inline-block"></span> Tidak hadir</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#DCEBFA] border border-[#156CB0] inline-block"></span> &lt; 60m</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#38BDF8] border border-[#171F4D] inline-block"></span> 1–3j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#2B8CD6] inline-block"></span> 3–6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#156CB0] inline-block"></span> &ge; 6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#EDF2F7] border border-[#D1D5DB] inline-block"></span> Libur/akhir pekan</span>
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-[#DCEBFA] border-[1.5px] border-[#171F4D] text-xs space-y-2 h-fit">
            <div class="font-bold text-[#111827] pb-1.5 border-b border-[#171F4D]/25">Ringkasan {{ $calendar['month_label'] }}</div>
            <div class="flex justify-between"><span class="text-[#171F4D]">Hari hadir</span><span class="font-mono-data font-bold text-[#111827]">{{ $calendar['present_days'] }}/{{ $calendar['work_days'] }} hari</span></div>
            <div class="flex justify-between"><span class="text-[#171F4D]">Kehadiran</span><span class="font-mono-data font-bold text-[#156CB0]">{{ $calendar['attendance_pct'] }}%</span></div>
            <div class="flex justify-between"><span class="text-[#171F4D]">Total di lab</span><span class="font-mono-data font-bold text-[#111827]">{{ $calendar['total_hours'] }} jam</span></div>
            <div class="flex justify-between"><span class="text-[#171F4D]">Rata-rata datang</span><span class="font-mono-data font-bold text-[#111827]">{{ $calendar['avg_in'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#171F4D]">Rata-rata pulang</span><span class="font-mono-data font-bold text-[#111827]">{{ $calendar['avg_out'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#171F4D]">Jam / minggu</span><span class="font-mono-data font-bold text-[#111827]">{{ $calendar['hours_per_week'] }}</span></div>
        </div>
    </div>
</section>
