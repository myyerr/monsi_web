<section class="sheet p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-semibold text-[#1A1A1D]">Kalender Kehadiran: {{ $calendar['month_label'] }}</h2>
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
                                'high' => 'bg-[#2563EB] text-white border-[#1C4EBD]',
                                'mid' => 'bg-[#6696F5] text-white border-[#2563EB]',
                                'low' => 'bg-[#E8F0FF] text-[#133A91] border-[#A6C4FC]',
                                'tiny' => 'bg-[#F4F8FF] text-[#1A1A1D] border-[#C7DAFE]',
                                'izin' => 'bg-[#F0F0F1] text-[#434349] border-[#C4C4C8]',
                                'absent' => 'bg-white text-[#DC2626] border-dashed border-[#FECACA]',
                                'off' => 'bg-[#F7F7F8] text-[#9999A0] border-[#DADADC]',
                                default => 'bg-white text-[#9999A0] border-[#DADADC]',
                            };
                        @endphp
                        <div class="h-14 p-1.5 rounded-lg border flex flex-col justify-between text-left {{ $style }} {{ $cell['is_today'] ? 'ring-2 ring-[#18181B]' : '' }}" title="{{ $cell['holiday'] ?? ($cell['minutes'] > 0 ? intdiv($cell['minutes'],60).'j '.($cell['minutes']%60).'m' : '') }}">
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
            <div class="mt-3 flex flex-wrap gap-3 text-[11px] text-[#71717A]">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded border border-dashed border-[#FECACA] bg-white inline-block"></span> Tidak hadir</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#F4F8FF] border border-[#C7DAFE] inline-block"></span> &lt; 60m</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#E8F0FF] border border-[#A6C4FC] inline-block"></span> 1–3j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#6696F5] inline-block"></span> 3–6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#2563EB] inline-block"></span> &ge; 6j</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-[#F7F7F8] border border-[#DADADC] inline-block"></span> Libur/akhir pekan</span>
            </div>
        </div>

        <div class="p-3.5 rounded-lg bg-[#F7F7F8] border border-[#DADADC] text-xs space-y-2 h-fit">
            <div class="font-bold text-[#1A1A1D] pb-1.5 border-b border-[#DADADC]">Ringkasan {{ $calendar['month_label'] }}</div>
            <div class="flex justify-between"><span class="text-[#1A1A1D]">Hari hadir</span><span class="font-mono-data font-bold text-[#1A1A1D]">{{ $calendar['present_days'] }}/{{ $calendar['work_days'] }} hari</span></div>
            <div class="flex justify-between"><span class="text-[#1A1A1D]">Kehadiran</span><span class="font-mono-data font-bold text-[#2563EB]">{{ $calendar['attendance_pct'] }}%</span></div>
            <div class="flex justify-between"><span class="text-[#1A1A1D]">Total di lab</span><span class="font-mono-data font-bold text-[#1A1A1D]">{{ $calendar['total_hours'] }} jam</span></div>
            <div class="flex justify-between"><span class="text-[#1A1A1D]">Rata-rata datang</span><span class="font-mono-data font-bold text-[#1A1A1D]">{{ $calendar['avg_in'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#1A1A1D]">Rata-rata pulang</span><span class="font-mono-data font-bold text-[#1A1A1D]">{{ $calendar['avg_out'] }}</span></div>
            <div class="flex justify-between"><span class="text-[#1A1A1D]">Jam / minggu</span><span class="font-mono-data font-bold text-[#1A1A1D]">{{ $calendar['hours_per_week'] }}</span></div>
        </div>
    </div>
</section>
