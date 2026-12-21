@extends('layouts.app')
@section('title', 'Laporan Kehadiran & Progres — MonSI')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl font-bold text-[#13222E]">Laporan Kehadiran &amp; Progres Skripsi</h1>
        <p class="text-xs text-[#526575] mt-0.5">
            Periode {{ $from->format('d M Y') }} s.d. {{ $to->format('d M Y') }}
            &bull; Target harian {{ intdiv($rule->min_presence_minutes, 60) }} jam &bull; Dicetak {{ now()->format('d M Y H:i') }} WIB
        </p>
    </div>
    <div class="flex flex-wrap gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn-primary text-xs">Cetak / Simpan PDF</button>
        <a href="{{ route('reports.csv', request()->query()) }}" class="btn-secondary text-xs">Ekspor CSV</a>
    </div>
</div>

<form method="GET" action="{{ route('reports.index') }}" class="sheet p-4 mb-5 flex flex-wrap items-end gap-3 text-xs no-print">
    <div>
        <label class="block text-[11px] font-medium text-[#526575] mb-1">Periode cepat</label>
        <div class="flex gap-1.5">
            <a href="{{ route('reports.index', ['preset' => 'week']) }}" class="px-3 py-1.5 rounded-lg border font-medium {{ $preset === 'week' ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#13222E] border-[#DCE3EA]' }}">Minggu ini</a>
            <a href="{{ route('reports.index', ['preset' => 'month']) }}" class="px-3 py-1.5 rounded-lg border font-medium {{ $preset === 'month' ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#13222E] border-[#DCE3EA]' }}">Bulan ini</a>
            <a href="{{ route('reports.index', ['preset' => '6months']) }}" class="px-3 py-1.5 rounded-lg border font-medium {{ $preset === '6months' ? 'bg-[#0F766E] text-white border-[#0F766E]' : 'bg-white text-[#13222E] border-[#DCE3EA]' }}">6 Bulan</a>
        </div>
    </div>
    <input type="hidden" name="preset" value="custom">
    <div>
        <label class="block text-[11px] font-medium text-[#526575] mb-1">Dari tanggal</label>
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="field text-xs py-1.5">
    </div>
    <div>
        <label class="block text-[11px] font-medium text-[#526575] mb-1">Sampai tanggal</label>
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="field text-xs py-1.5">
    </div>
    <button type="submit" class="btn-secondary text-xs py-1.5">Terapkan</button>
</form>

<div class="sheet overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#F5F7F9] text-[#526575] border-b border-[#DCE3EA]">
                <tr>
                    <th class="px-4 py-2.5 font-semibold">NIM</th>
                    <th class="px-4 py-2.5 font-semibold">Mahasiswa</th>
                    <th class="px-4 py-2.5 font-semibold">Status</th>
                    <th class="px-4 py-2.5 font-semibold text-right">Hadir</th>
                    <th class="px-4 py-2.5 font-semibold text-right">Total Jam</th>
                    <th class="px-4 py-2.5 font-semibold text-right">Fokus</th>
                    <th class="px-4 py-2.5 font-semibold text-right">Progres</th>
                    <th class="px-4 py-2.5 font-semibold">Jadwal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#DCE3EA]">
                @forelse($rows as $r)
                    <tr>
                        <td class="px-4 py-2.5 font-mono-data">{{ $r['student']->nim }}</td>
                        <td class="px-4 py-2.5">
                            <div class="font-semibold text-[#13222E]">{{ $r['student']->user->name }}</div>
                            <div class="text-[11px] text-[#526575]">{{ $r['student']->stageLabel() }}</div>
                        </td>
                        <td class="px-4 py-2.5">
                            <span class="pill {{ ($r['student']->academic_status ?? 'aktif') === 'aktif' ? 'pill-teal' : 'pill-slate' }}">
                                {{ $r['student']->academicStatusLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-right font-mono-data">{{ $r['present_days'] }} hr ({{ $r['full_days'] }} tuntas)</td>
                        <td class="px-4 py-2.5 text-right font-mono-data">{{ $r['total_hours'] }} jam</td>
                        <td class="px-4 py-2.5 text-right font-mono-data">{{ $r['avg_focus'] }}%</td>
                        <td class="px-4 py-2.5 text-right font-mono-data font-semibold">{{ $r['progress']['actual'] }}%</td>
                        <td class="px-4 py-2.5">
                            <span class="pill {{ $r['progress']['is_behind'] ? 'pill-crimson' : 'pill-teal' }}">
                                {{ $r['progress']['is_behind'] ? 'Terlambat' : 'Sesuai' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-[#526575]">Belum ada data mahasiswa untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
