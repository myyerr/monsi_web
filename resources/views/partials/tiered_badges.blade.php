@php
    $palettes = [
        0 => ['stroke' => '#C8D3D0', 'fill' => '#EFF4F2', 'icon' => '#8C9B97'],
        1 => ['stroke' => '#9A5B25', 'fill' => '#FAF1E8', 'icon' => '#8C4E1B'],
        2 => ['stroke' => '#64748B', 'fill' => '#F1F5F9', 'icon' => '#475569'],
        3 => ['stroke' => '#B7791F', 'fill' => '#FEF7E0', 'icon' => '#A16207'],
        4 => ['stroke' => '#2563EB', 'fill' => '#E8F0FF', 'icon' => '#171F4D'],
    ];
    $dotColors = [1 => '#9A5B25', 2 => '#64748B', 3 => '#B7791F', 4 => '#2563EB'];
@endphp

<section>
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-[#13222E]">{{ $heading ?? 'Pencapaian Saya' }}</h2>
            <p class="text-xs text-[#526575]">6 badge progresif &bull; 4 level: Perunggu, Perak, Emas, dan Zamrud.</p>
        </div>
        <span class="pill pill-teal font-mono-data">{{ $tieredBadges['earned_levels'] }} dari {{ $tieredBadges['max_levels'] }} level didapat</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($tieredBadges['tracks'] as $track)
            @php $p = $palettes[$track['level']] ?? $palettes[0]; @endphp
            <div data-motion="badge-card" class="sheet p-4 flex flex-col justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <svg viewBox="0 0 64 64" class="w-14 h-14 shrink-0" aria-hidden="true">
                        <polygon points="32,4 56,18 56,46 32,60 8,46 8,18" fill="{{ $p['fill'] }}" stroke="{{ $p['stroke'] }}" stroke-width="4" stroke-linejoin="round"/>
                        @if($track['icon'] === 'sunrise')
                            <g stroke="{{ $p['icon'] }}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" fill="none">
                                <path d="M19 39h26"/>
                                <path d="M23 44h18"/>
                                <path d="M25 39a7 7 0 0 1 14 0"/>
                                <path d="M32 23v4M22.5 28.5l2.8 2.8M41.5 28.5l-2.8 2.8"/>
                            </g>
                        @elseif($track['icon'] === 'target')
                            <g stroke="{{ $p['icon'] }}" stroke-width="2.5" stroke-linecap="round" fill="none">
                                <circle cx="32" cy="32" r="10"/>
                                <circle cx="32" cy="32" r="4"/>
                                <path d="M32 18v4M32 42v4M18 32h4M42 32h4"/>
                            </g>
                        @elseif($track['icon'] === 'flame')
                            <path d="M32 19c4 5 9 9 9 15a9 9 0 0 1-18 0c0-3 1.5-6 3.5-8.2.3 2.1 1.5 3.2 2.8 3.2C30.8 29 30 23.5 32 19z" fill="none" stroke="{{ $p['icon'] }}" stroke-width="2.6" stroke-linejoin="round"/>
                        @elseif($track['icon'] === 'book')
                            <g stroke="{{ $p['icon'] }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" fill="none">
                                <path d="M20 24c4 0 8 1 12 3 4-2 8-3 12-3v17c-4 0-8 1-12 3-4-2-8-3-12-3V24z"/>
                                <path d="M32 27v17"/>
                            </g>
                        @elseif($track['icon'] === 'clock')
                            <g stroke="{{ $p['icon'] }}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" fill="none">
                                <circle cx="32" cy="32" r="11"/>
                                <path d="M32 26v6l4 2.5"/>
                            </g>
                        @else
                            <g stroke="{{ $p['icon'] }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" fill="none">
                                <path d="M21 24h22a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H29l-6 4v-4h-2a2 2 0 0 1-2-2V26a2 2 0 0 1 2-2z"/>
                                <path d="M26 30h12M26 35h8"/>
                            </g>
                        @endif
                    </svg>

                    <div class="min-w-0">
                        <div class="font-bold text-sm text-[#13222E] truncate">{{ $track['name'] }}</div>
                        <div class="text-xs text-[#526575] mt-0.5">{{ $track['level_label'] }}</div>
                        <div class="flex items-center gap-1.5 mt-2">
                            @for($lv = 1; $lv <= 4; $lv++)
                                <span class="w-2.5 h-2.5 rounded-full inline-block" style="background: {{ $lv <= $track['level'] ? $dotColors[$lv] : '#DCE3EA' }}"></span>
                            @endfor
                        </div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-mono-data font-semibold text-[#13222E]">{{ $track['value'] }} / {{ $track['next_target'] }} {{ $track['unit'] }}</span>
                        <span class="font-mono-data text-[#526575]">{{ $track['pct'] }}%</span>
                    </div>
                    <div class="h-1.5 bg-[var(--card2)] rounded-full overflow-hidden">
                        <div data-motion="bar" class="h-full bg-[#EFB03C] rounded-full" style="width: {{ $track['pct'] }}%"></div>
                    </div>
                    <div class="text-[11px] text-[#526575] mt-1.5">
                        @if($track['is_max'])
                            Level 4 Zamrud tercapai!
                        @else
                            Level {{ $track['next_level_num'] }} {{ $track['next_level_name'] }}: {{ $track['remaining'] }} {{ $track['unit'] }} lagi
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
