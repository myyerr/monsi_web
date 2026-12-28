@php
    $earned = collect($tieredBadges['tracks'] ?? [])
        ->filter(fn ($t) => ($t['level'] ?? 0) > 0)
        ->sortByDesc('level')
        ->take(3)
        ->values();

    $palettes = [
        1 => ['stroke' => '#C27A38', 'fill' => '#3D2B1B', 'icon' => '#F3C79B'],
        2 => ['stroke' => '#94A3B8', 'fill' => '#26303D', 'icon' => '#E2E8F0'],
        3 => ['stroke' => '#EAB308', 'fill' => '#3B3012', 'icon' => '#FDE047'],
        4 => ['stroke' => '#D4ED57', 'fill' => '#2F3A14', 'icon' => '#D4ED57'],
    ];
@endphp

@if($earned->isNotEmpty())
    <div class="inline-flex items-center gap-1.5" aria-label="3 badge teratas">
        @foreach($earned as $track)
            @php $p = $palettes[$track['level']] ?? $palettes[1]; @endphp
            <span class="inline-flex items-center justify-center" title="{{ $track['name'] }} ({{ $track['level_label'] }})">
                <svg viewBox="0 0 64 64" class="w-7 h-7 shrink-0" aria-hidden="true">
                    <polygon points="32,4 56,18 56,46 32,60 8,46 8,18" fill="{{ $p['fill'] }}" stroke="{{ $p['stroke'] }}" stroke-width="4.5" stroke-linejoin="round"/>
                    @if($track['icon'] === 'sunrise')
                        <g stroke="{{ $p['icon'] }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none">
                            <path d="M19 39h26"/><path d="M25 39a7 7 0 0 1 14 0"/><path d="M32 23v4"/>
                        </g>
                    @elseif($track['icon'] === 'target')
                        <g stroke="{{ $p['icon'] }}" stroke-width="3" stroke-linecap="round" fill="none">
                            <circle cx="32" cy="32" r="10"/><circle cx="32" cy="32" r="4"/>
                        </g>
                    @elseif($track['icon'] === 'flame')
                        <path d="M32 19c4 5 9 9 9 15a9 9 0 0 1-18 0c0-3 1.5-6 3.5-8.2.3 2.1 1.5 3.2 2.8 3.2C30.8 29 30 23.5 32 19z" fill="none" stroke="{{ $p['icon'] }}" stroke-width="3" stroke-linejoin="round"/>
                    @elseif($track['icon'] === 'book')
                        <g stroke="{{ $p['icon'] }}" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" fill="none">
                            <path d="M20 24c4 0 8 1 12 3 4-2 8-3 12-3v17c-4 0-8 1-12 3-4-2-8-3-12-3V24z"/><path d="M32 27v17"/>
                        </g>
                    @elseif($track['icon'] === 'clock')
                        <g stroke="{{ $p['icon'] }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none">
                            <circle cx="32" cy="32" r="11"/><path d="M32 26v6l4 2.5"/>
                        </g>
                    @else
                        <g stroke="{{ $p['icon'] }}" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" fill="none">
                            <path d="M21 24h22a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H29l-6 4v-4h-2a2 2 0 0 1-2-2V26a2 2 0 0 1 2-2z"/>
                        </g>
                    @endif
                </svg>
            </span>
        @endforeach
    </div>
@endif
