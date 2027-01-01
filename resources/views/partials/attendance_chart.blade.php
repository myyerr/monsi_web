<section class="sheet p-4">
    <div class="flex items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-sm font-semibold text-[#13222E]">{{ $title ?? 'Grafik Kehadiran 14 Hari Terakhir' }}</h2>
            <p class="text-[11px] text-[#526575]">Jumlah mahasiswa hadir (&ge; 60 menit) per hari.</p>
        </div>
        <span class="font-mono-data text-[11px] text-[#526575]">Puncak: {{ $chart['max'] }} mhs</span>
    </div>
    <div data-motion="bar-chart" class="grid gap-1.5 items-end h-28 pt-2" style="grid-template-columns: repeat({{ count($chart['bars']) }}, minmax(0, 1fr));">
        @foreach($chart['bars'] as $b)
            <div class="flex flex-col items-center justify-end h-full gap-1" title="{{ $b['date'] }}: {{ $b['count'] }} mahasiswa">
                <span class="font-mono-data text-[10px] {{ $b['count'] > 0 ? 'text-[#13222E] font-semibold' : 'text-[#94A3B8]' }}">{{ $b['count'] }}</span>
                <div class="w-full max-w-[22px] bg-[#EEF2F6] rounded-t h-16 flex items-end overflow-hidden">
                    <div data-motion="chart-bar" class="w-full rounded-t {{ $b['is_weekend'] ? 'bg-[#9CA3AF]' : 'bg-[#2563EB]' }}" style="height: {{ $b['count'] > 0 ? max(12, $b['pct']) : 0 }}%"></div>
                </div>
                <span class="text-[9px] font-mono-data {{ $b['is_weekend'] ? 'text-[#94A3B8]' : 'text-[#526575]' }}">{{ $b['day'] }}</span>
            </div>
        @endforeach
    </div>
</section>
