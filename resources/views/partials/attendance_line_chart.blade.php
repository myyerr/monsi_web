@php
    $pts = $lineChart['points'];
    $count = count($pts);
    $w = 640;
    $h = 180;
    $padL = 34;
    $padR = 14;
    $padT = 16;
    $padB = 26;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;
    $maxH = max(1.0, (float) $lineChart['max_hours']);
    $coords = [];
    foreach ($pts as $i => $pt) {
        $x = $count > 1 ? $padL + ($i / ($count - 1)) * $plotW : $padL + ($plotW / 2);
        $y = $padT + $plotH - (($pt['hours'] / $maxH) * $plotH);
        $coords[] = ['x' => round($x, 1), 'y' => round($y, 1), 'pt' => $pt];
    }
    $poly = collect($coords)->map(fn ($c) => "{$c['x']},{$c['y']}")->join(' ');
    $area = $count > 0 ? "{$coords[0]['x']},".($padT + $plotH)." {$poly} {$coords[$count - 1]['x']},".($padT + $plotH) : '';
    $stepLabel = max(1, (int) ceil($count / 8));
@endphp

<section class="sheet p-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-sm font-semibold text-[var(--ink)]">Grafik Kehadiran ({{ $lineChart['range_label'] }})</h2>
            <p class="text-[11px] text-[var(--muted)]">Total {{ $lineChart['total_hours'] }} jam di lab &bull; Puncak {{ $lineChart['max_hours'] }} jam.</p>
        </div>
        <div class="flex flex-wrap gap-1 text-xs no-print bg-[var(--card2)] p-1 rounded-full border border-[var(--line)]">
            @foreach(['week' => 'Minggu ini', 'month' => 'Bulan ini', '90d' => '3 Bulan'] as $rk => $rl)
                <a href="{{ request()->fullUrlWithQuery(['range' => $rk]) }}" class="px-3 py-1 rounded-full font-semibold transition-all {{ $lineChart['range'] === $rk ? 'bg-[var(--card)] text-[var(--ink)] shadow-sm' : 'text-[var(--muted)] hover:text-[var(--ink)]' }}">{{ $rl }}</a>
            @endforeach
        </div>
    </div>

    <div class="w-full overflow-x-auto">
        <svg viewBox="0 0 {{ $w }} {{ $h }}" class="w-full h-44 min-w-[360px]" role="img" aria-label="Grafik garis jam kehadiran lab">
            @for($g = 0; $g <= 4; $g++)
                @php
                    $gy = round($padT + ($plotH * ($g / 4)), 1);
                    $gVal = round($maxH * (1 - ($g / 4)), 1);
                @endphp
                <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $w - $padR }}" y2="{{ $gy }}" stroke="#E7DFD2" stroke-width="1"/>
                <text x="{{ $padL - 6 }}" y="{{ $gy + 3 }}" text-anchor="end" font-size="9" fill="#7A7468" font-family="JetBrains Mono, monospace">{{ $gVal }}j</text>
            @endfor

            @if($area !== '')
                <polygon data-motion="chart-area" points="{{ $area }}" fill="#EFB03C" fill-opacity="0.22"/>
            @endif
            @if($poly !== '')
                <polyline data-motion="chart-line" points="{{ $poly }}" fill="none" stroke="#2B3A55" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>
            @endif

            @foreach($coords as $idx => $c)
                <circle data-motion="chart-dot" cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="3.8" fill="#EFB03C" stroke="#1E2A3B" stroke-width="1.5">
                    <title>{{ $c['pt']['date'] }}: {{ $c['pt']['hours'] }} jam</title>
                </circle>
                @if($idx % $stepLabel === 0 || $idx === $count - 1)
                    <text x="{{ $c['x'] }}" y="{{ $h - 7 }}" text-anchor="middle" font-size="9" fill="#7A7468" font-family="JetBrains Mono, monospace">{{ $c['pt']['label'] }}</text>
                @endif
            @endforeach
        </svg>
    </div>
</section>
