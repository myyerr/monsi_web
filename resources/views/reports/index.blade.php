@extends('layouts.app')
@section('title', 'Laporan Kehadiran & Progres | MonSI')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl font-bold text-[var(--ink)]">Laporan Kehadiran &amp; Progres Skripsi</h1>
        <p class="text-xs text-[var(--muted)] mt-0.5">
            Periode {{ $from->format('d M Y') }} s.d. {{ $to->format('d M Y') }}
            @if($selectedStudent)
                &bull; Mahasiswa: <strong class="text-[var(--ink)]">{{ $selectedStudent->user->name }} ({{ $selectedStudent->nim }})</strong>
            @endif
            &bull; Target harian {{ intdiv($rule->min_presence_minutes, 60) }} jam &bull; Dicetak {{ now()->format('d M Y H:i') }} WIB
        </p>
    </div>
    <div class="flex flex-wrap gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn-primary text-xs">Cetak / Simpan PDF</button>
        <a href="{{ route('reports.csv', request()->query()) }}" class="btn-secondary text-xs">Ekspor CSV</a>
    </div>
</div>

@php
    $presetQuery = fn (string $p) => array_filter(['preset' => $p, 'student_id' => $studentId]);
@endphp
<form method="GET" action="{{ route('reports.index') }}" class="sheet p-4 mb-5 flex flex-wrap items-end gap-3 text-xs no-print">
    <div>
        <div class="text-[11px] font-semibold text-[var(--muted)] mb-1">Periode cepat</div>
        <div class="flex flex-wrap gap-1.5">
            <a href="{{ route('reports.index', $presetQuery('today')) }}" class="px-3.5 py-2 rounded-full border font-bold {{ $preset === 'today' ? 'bg-[var(--navy-d)] text-[#F3EDE2] border-[var(--navy-d)]' : 'bg-[var(--card)] text-[var(--ink)] border-[var(--line)] hover:bg-[var(--card2)]' }}">Hari ini</a>
            <a href="{{ route('reports.index', $presetQuery('week')) }}" class="px-3.5 py-2 rounded-full border font-bold {{ $preset === 'week' ? 'bg-[var(--navy-d)] text-[#F3EDE2] border-[var(--navy-d)]' : 'bg-[var(--card)] text-[var(--ink)] border-[var(--line)] hover:bg-[var(--card2)]' }}">Minggu ini</a>
            <a href="{{ route('reports.index', $presetQuery('month')) }}" class="px-3.5 py-2 rounded-full border font-bold {{ $preset === 'month' ? 'bg-[var(--navy-d)] text-[#F3EDE2] border-[var(--navy-d)]' : 'bg-[var(--card)] text-[var(--ink)] border-[var(--line)] hover:bg-[var(--card2)]' }}">Bulan ini</a>
            <a href="{{ route('reports.index', $presetQuery('6months')) }}" class="px-3.5 py-2 rounded-full border font-bold {{ $preset === '6months' ? 'bg-[var(--navy-d)] text-[#F3EDE2] border-[var(--navy-d)]' : 'bg-[var(--card)] text-[var(--ink)] border-[var(--line)] hover:bg-[var(--card2)]' }}">6 Bulan</a>
        </div>
    </div>
    <input type="hidden" name="preset" value="custom">
    <div class="min-w-[200px] flex-1 sm:flex-none">
        <label for="rep-student" class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Mahasiswa</label>
        <select id="rep-student" name="student_id" class="field text-xs py-1.5">
            <option value="">Semua mahasiswa ({{ $studentOptions->count() }})</option>
            @foreach($studentOptions as $stOpt)
                <option value="{{ $stOpt->id }}" @selected($studentId === $stOpt->id)>{{ $stOpt->nim }} - {{ $stOpt->user->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="rep-from" class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Dari tanggal</label>
        <input id="rep-from" type="date" name="from" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}" class="field text-xs py-1.5">
    </div>
    <div>
        <label for="rep-to" class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Sampai tanggal</label>
        <input id="rep-to" type="date" name="to" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}" class="field text-xs py-1.5">
    </div>
    <button type="submit" class="btn-primary text-xs">Terapkan</button>
    @if($studentId || $preset === 'custom')
        <a href="{{ route('reports.index') }}" class="btn-secondary text-xs">Reset</a>
    @endif
</form>

<section class="sheet overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-[var(--card2)] text-[var(--muted)] border-b border-[var(--line)]">
                <tr>
                    <th class="px-4 py-3 font-semibold">NIM</th>
                    <th class="px-4 py-3 font-semibold">Mahasiswa</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold text-right">Hadir</th>
                    <th class="px-4 py-3 font-semibold text-right">Izin / Sakit</th>
                    <th class="px-4 py-3 font-semibold text-right">Total Jam</th>
                    <th class="px-4 py-3 font-semibold text-right">Fokus</th>
                    <th class="px-4 py-3 font-semibold text-right">Progres</th>
                    <th class="px-4 py-3 font-semibold">Jadwal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line2)]">
                @forelse($rows as $r)
                    <tr class="hover:bg-[var(--card2)]/60">
                        <td class="px-4 py-3 font-mono-data">{{ $r['student']->nim }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-[var(--ink)]">{{ $r['student']->user->name }}</div>
                            <div class="text-[11px] text-[var(--muted)]">{{ $r['student']->stageLabel() }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="pill {{ ($r['student']->academic_status ?? 'aktif') === 'aktif' ? 'pill-teal' : 'pill-slate' }}">
                                {{ $r['student']->academicStatusLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-mono-data">{{ $r['present_days'] }} hr ({{ $r['full_days'] }} tuntas)</td>
                        <td class="px-4 py-3 text-right font-mono-data">
                            @if(($r['leave_days'] ?? 0) > 0)
                                <span class="font-semibold text-[var(--saffron-ink)]">{{ $r['leave_days'] }} hr</span>
                                @if(!empty($r['leave_detail']))
                                    <div class="text-[10px] text-[var(--muted)] font-sans">{{ $r['leave_detail'] }}</div>
                                @endif
                            @else
                                <span class="text-[var(--muted)]">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-mono-data font-semibold text-[var(--ink)]">
                            @if($r['total_hours'] > 0)
                                {{ $r['total_hours'] }} jam
                            @elseif(($r['total_minutes'] ?? 0) > 0)
                                {{ $r['total_minutes'] }} mnt
                            @else
                                0 jam
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right font-mono-data">{{ (($r['total_minutes'] ?? 0) > 0 || $r['present_days'] > 0) ? $r['avg_focus'].'%' : '-' }}</td>
                        <td class="px-4 py-3 text-right font-mono-data font-bold text-[var(--ink)]">{{ $r['progress']['actual'] }}%</td>
                        <td class="px-4 py-3">
                            <span class="pill {{ $r['progress']['is_behind'] ? 'pill-crimson' : 'pill-teal' }}">
                                {{ $r['progress']['is_behind'] ? 'Terlambat' : 'Sesuai' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-5 py-8 text-center text-[var(--muted)]">Belum ada data mahasiswa untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
<p class="mt-3 text-[11px] text-[var(--muted)]">
    Keterangan: <strong>Tuntas</strong> = jumlah hari memenuhi target minimal {{ round($rule->min_presence_minutes / 60, 1) }} jam/hari &bull; <strong>Izin / Sakit</strong> = pengajuan disetujui dosen (tidak dihitung bolos) &bull; <strong>Jadwal</strong> = progres tahap skripsi dibandingkan rentang tanggal mulai hingga target selesai.
</p>
@endsection
