<section class="sheet p-5">
    <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-semibold text-[#13222E]">Progres Skripsi Berbobot &amp; Jadwal</h2>
            <p class="text-[11px] text-[#526575]">
                Jadwal {{ $progress['start_date']->format('d M Y') }} s.d. {{ $progress['end_date']->format('d M Y') }}
                &bull; {{ $progress['completed_count'] }}/{{ $progress['total_stages'] }} tahapan selesai.
            </p>
        </div>
        <span class="pill {{ $progress['is_behind'] ? 'pill-crimson' : 'pill-teal' }}">
            {{ $progress['is_behind'] ? 'Terlambat' : 'Sesuai jadwal' }}
        </span>
    </div>

    <div class="grid grid-cols-3 gap-3 mb-3">
        <div>
            <div class="text-[11px] text-[#526575]">Progres skripsi</div>
            <div class="text-xl font-bold font-mono-data text-[#13222E]">{{ $progress['actual'] }}%</div>
        </div>
        <div>
            <div class="text-[11px] text-[#526575]">Target jadwal hari ini</div>
            <div class="text-xl font-bold font-mono-data text-[#526575]">{{ $progress['expected'] }}%</div>
        </div>
        <div>
            <div class="text-[11px] text-[#526575]">Selisih</div>
            <div class="text-xl font-bold font-mono-data {{ $progress['delta'] < -10 ? 'text-[#BE123C]' : ($progress['delta'] >= 0 ? 'text-[#0F766E]' : 'text-[#B45309]') }}">
                {{ $progress['delta'] >= 0 ? '+' : '' }}{{ $progress['delta'] }}%
            </div>
        </div>
    </div>

    <div class="relative h-2.5 bg-[#E9EEF3] rounded-full overflow-visible mb-1">
        <div class="h-full rounded-full {{ $progress['is_behind'] ? 'bg-[#BE123C]' : 'bg-[#0F766E]' }}" style="width: {{ min(100, $progress['actual']) }}%"></div>
        <div class="absolute -top-1 bottom-[-4px] w-0.5 bg-[#B45309]" style="left: {{ min(100, $progress['today_pct']) }}%" title="Target jadwal hari ini ({{ $progress['expected'] }}%)"></div>
    </div>
    <p class="text-[11px] text-[#526575] mb-4">Garis oranye = posisi target jadwal hari ini. Status <strong>Terlambat</strong> aktif jika tertinggal &gt; 10 poin.</p>

    <div class="space-y-2.5">
        @foreach($progress['stages'] as $idx => $st)
            <div class="grid grid-cols-12 items-center gap-2 text-xs">
                <div class="col-span-5 sm:col-span-4 min-w-0">
                    <div class="font-medium text-[#13222E] truncate">{{ $idx + 1 }}. {{ $st['label'] }}</div>
                    <div class="text-[10px] text-[#526575]">Bobot {{ $st['weight'] }}% &bull; Target {{ $st['target_date']->format('d M Y') }}</div>
                </div>
                <div class="col-span-5 sm:col-span-6 relative h-4 flex items-center">
                    <div class="w-full h-2.5 bg-[#F1F5F9] rounded-full relative overflow-hidden">
                        <div class="absolute top-0 bottom-0 bg-[#CBD5E1] rounded-full" style="left: {{ $st['bar_start_pct'] }}%; width: {{ $st['bar_width_pct'] }}%"></div>
                        <div class="absolute top-0 bottom-0 bg-[#0F766E] rounded-full" style="left: {{ $st['bar_start_pct'] }}%; width: {{ round(($st['bar_width_pct'] * $st['progress']) / 100, 2) }}%"></div>
                    </div>
                    <div class="absolute top-0 bottom-0 w-0.5 bg-[#B45309]" style="left: {{ min(100, $progress['today_pct']) }}%"></div>
                </div>
                <div class="col-span-2 text-right font-mono-data font-semibold {{ $st['progress'] >= 100 ? 'text-[#0F766E]' : 'text-[#13222E]' }}">
                    {{ $st['progress'] }}%
                </div>
            </div>
        @endforeach
    </div>

    @if(!empty($actionUrl))
        <details class="mt-4 pt-3 border-t border-[#DCE3EA] no-print">
            <summary class="text-xs font-semibold text-[#0F766E] cursor-pointer">Ubah jadwal &amp; persentase per tahapan</summary>
            <form method="POST" action="{{ $actionUrl }}" class="mt-3 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-medium text-[#526575] mb-1">Tanggal mulai di lab</label>
                        <input type="date" name="lab_start_date" value="{{ $progress['start_date']->toDateString() }}" class="field text-xs py-1.5">
                    </div>
                    <div>
                        <label class="block text-[11px] font-medium text-[#526575] mb-1">Target selesai skripsi</label>
                        <input type="date" name="target_finish_date" value="{{ $progress['end_date']->toDateString() }}" class="field text-xs py-1.5">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($progress['stages'] as $st)
                        <div class="flex items-center justify-between gap-2 p-2 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] text-xs">
                            <span class="truncate">{{ $st['label'] }} ({{ $st['weight'] }}%)</span>
                            <input type="number" name="stage_progress[{{ $st['key'] }}]" value="{{ $st['progress'] }}" min="0" max="100" class="w-16 px-2 py-1 rounded border border-[#CBD5E1] bg-white font-mono-data text-right text-xs">
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn-primary text-xs">Simpan Progres &amp; Jadwal</button>
            </form>
        </details>
    @endif
</section>
