@php
    $canEdit = !empty($actionUrl);
@endphp
<section class="sheet p-5">
    <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
        <div>
            <h2 class="text-sm font-bold text-[#122026]">Tahap &amp; Progres Skripsi</h2>
            <p class="text-[11px] text-[#4B5E63]">
                Tahap saat ini: <strong class="text-[#122026]">{{ $progress['current_stage_label'] }}</strong>
                &bull; {{ $progress['completed_count'] }}/{{ $progress['total_stages'] }} tahap ({{ $progress['actual'] }}%)
            </p>
        </div>
        <span class="pill {{ $progress['is_behind'] ? 'pill-crimson' : 'pill-teal' }}">
            {{ $progress['is_behind'] ? 'Terlambat' : 'Sesuai jadwal' }}
        </span>
    </div>

    <div class="relative h-2.5 bg-[#EDF2F7] border border-[#171F4D]/25 rounded-full overflow-visible mb-1.5">
        <div data-motion="bar" class="h-full rounded-full {{ $progress['is_behind'] ? 'bg-[#BE123C]' : 'bg-[#156CB0]' }}" style="width: {{ min(100, $progress['actual']) }}%"></div>
        <div class="absolute -top-1 bottom-[-4px] w-0.5 bg-[#B45309]" style="left: {{ min(100, $progress['today_pct']) }}%" title="Target jadwal hari ini ({{ $progress['expected'] }}%)"></div>
    </div>
    <p class="text-[11px] text-[#4B5563] mb-4">
        Target jadwal {{ $progress['start_date']->format('d M Y') }} s.d. {{ $progress['end_date']->format('d M Y') }}
        &bull; Garis oranye = target hari ini ({{ $progress['expected'] }}%).
    </p>

    @if($canEdit)
        <p class="text-[11px] text-[#156CB0] font-semibold mb-2.5 no-print">Klik salah satu tahap di bawah untuk langsung memperbarui status skripsi mahasiswa:</p>
        <form method="POST" action="{{ $actionUrl }}" class="grid grid-cols-1 sm:grid-cols-4 gap-2">
            @csrf
            @foreach($progress['stages'] as $idx => $st)
                <button type="submit" name="current_stage" value="{{ $st['key'] }}"
                    class="p-3 rounded-xl border-[1.5px] text-left transition-all cursor-pointer flex flex-col justify-between gap-2 {{ $st['is_current'] ? 'bg-[#38BDF8] border-[#171F4D] text-[#111827] shadow-sm' : ($st['is_reached'] ? 'bg-[#DCEBFA]/60 border-[#156CB0]/50 text-[#111827] hover:border-[#171F4D]' : 'bg-white border-[#C7D3E3] text-[#4B5563] hover:border-[#171F4D] hover:bg-[#F3F7FC]') }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-mono-data text-[10px] font-bold">TAHAP {{ $idx + 1 }}</span>
                        @if($st['is_reached'])
                            <svg class="w-4 h-4 text-[#156CB0] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><polyline points="20 6 9 17 4 12"/></svg>
                        @endif
                    </div>
                    <div class="text-xs font-bold leading-snug">{{ $st['label'] }}</div>
                    <div class="font-mono-data text-[10px] opacity-75">{{ ($idx + 1) * 25 }}%</div>
                </button>
            @endforeach
        </form>

        <details class="mt-4 pt-3 border-t border-[#D7E2EE] no-print">
            <summary class="text-xs font-semibold text-[#156CB0] cursor-pointer">Ubah tanggal mulai &amp; target selesai</summary>
            <form method="POST" action="{{ $actionUrl }}" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <div>
                    <label for="prog-start" class="block text-[11px] font-medium text-[#4B5E63] mb-1">Tanggal mulai</label>
                    <input id="prog-start" type="date" name="lab_start_date" value="{{ $progress['start_date']->toDateString() }}" class="field text-xs py-1.5">
                </div>
                <div>
                    <label for="prog-end" class="block text-[11px] font-medium text-[#4B5E63] mb-1">Target selesai</label>
                    <input id="prog-end" type="date" name="target_finish_date" value="{{ $progress['end_date']->toDateString() }}" class="field text-xs py-1.5">
                </div>
                <button type="submit" class="btn-secondary text-xs">Simpan Jadwal</button>
            </form>
        </details>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-2">
            @foreach($progress['stages'] as $idx => $st)
                <div class="p-3 rounded-xl border-[1.5px] flex flex-col justify-between gap-2 {{ $st['is_current'] ? 'bg-[#38BDF8] border-[#171F4D] text-[#111827]' : ($st['is_reached'] ? 'bg-[#DCEBFA]/60 border-[#156CB0]/50 text-[#111827]' : 'bg-[#F3F7FC] border-[#D7E2EE] text-[#6B7280]') }}">
                    <div class="flex items-center justify-between gap-1">
                        <span class="font-mono-data text-[10px] font-bold">TAHAP {{ $idx + 1 }}</span>
                        @if($st['is_reached'])
                            <svg class="w-4 h-4 text-[#156CB0] shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><polyline points="20 6 9 17 4 12"/></svg>
                        @endif
                    </div>
                    <div class="text-xs font-bold leading-snug">{{ $st['label'] }}</div>
                    <div class="font-mono-data text-[10px] opacity-75">{{ ($idx + 1) * 25 }}%</div>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-[11px] text-[#4B5E63]">
            Tahap skripsi diperbarui oleh Dosen Pembimbing atau Admin Lab setelah bimbingan/sidang.
        </p>
    @endif
</section>
