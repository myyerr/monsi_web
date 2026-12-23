<section class="sheet p-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-sm font-semibold text-[#13222E]">{{ $title ?? 'Kalender Kehadiran Lab' }} — {{ $labCalendar['month_label'] }}</h2>
            <p class="text-[11px] text-[#526575]">Jumlah mahasiswa hadir (&ge; 60 menit) per tanggal &bull; Total {{ $labCalendar['total_student_days'] }} kunjungan.</p>
        </div>
        <div class="flex items-center gap-1.5 no-print">
            <a href="{{ request()->fullUrlWithQuery(['month' => $labCalendar['prev_month']]) }}" class="btn-secondary text-xs py-1 px-2.5">&larr;</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => today()->format('Y-m')]) }}" class="btn-secondary text-xs py-1 px-2.5">Bulan ini</a>
            <a href="{{ request()->fullUrlWithQuery(['month' => $labCalendar['next_month']]) }}" class="btn-secondary text-xs py-1 px-2.5">&rarr;</a>
        </div>
    </div>

    <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold text-[#526575] mb-1.5">
        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
    </div>
    <div class="grid grid-cols-7 gap-1.5">
        @foreach($labCalendar['cells'] as $cell)
            @if($cell === null)
                <div class="h-12 rounded-lg"></div>
            @else
                @php
                    $cls = match($cell['level']) {
                        3 => 'bg-[#0F766E] text-white border-[#0F766E]',
                        2 => 'bg-[#14B8A6] text-white border-[#14B8A6]',
                        1 => 'bg-[#99F6E4] text-[#13222E] border-[#5EEAD4]',
                        default => $cell['is_weekend'] ? 'bg-[#F5F7F9] text-[#94A3B8] border-[#E2E8F0]' : 'bg-white text-[#526575] border-[#E2E8F0]',
                    };
                @endphp
                <div class="h-12 p-1.5 rounded-lg border flex flex-col justify-between {{ $cls }} {{ $cell['is_today'] ? 'ring-2 ring-[#B45309]' : '' }}" title="{{ $cell['date'] }}: {{ $cell['count'] }} mahasiswa hadir">
                    <div class="text-[11px] font-bold leading-none">{{ $cell['day'] }}</div>
                    <div class="text-[10px] font-mono-data leading-none">
                        {{ $cell['count'] > 0 ? $cell['count'].' mhs' : '' }}
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</section>
