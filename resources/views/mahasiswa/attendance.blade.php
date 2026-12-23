@extends('layouts.app')
@section('title', 'Kalender & Izin — MonSI')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Kalender Kehadiran &amp; Izin</h1>
    <p class="text-xs text-[#526575] mt-0.5">Target harian lab: {{ intdiv($rule->min_presence_minutes, 60) }} jam &bull; Riwayat kehadiran otomatis dari Wi-Fi lab.</p>
</div>

<div class="space-y-5 mb-5">
    @include('partials.attendance_line_chart', ['lineChart' => $lineChart])
    @include('partials.attendance_calendar', ['calendar' => $calendar])
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <section class="lg:col-span-2 sheet overflow-hidden">
        <div class="px-4 py-3.5 border-b border-[#DCE3EA]">
            <h2 class="text-sm font-semibold text-[#13222E]">Riwayat Kehadiran &amp; Catatan Dosen (14 Hari Terakhir)</h2>
        </div>
        <div class="divide-y divide-[#DCE3EA]">
            @forelse($history as $row)
                <div class="p-4 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold text-[#13222E]">{{ $row->date->translatedFormat('l, d M Y') }}</span>
                            @if($row->first_login_at)
                                <span class="font-mono-data text-[11px] text-[#526575] ml-1.5">{{ $row->first_login_at->format('H:i') }}–{{ $row->last_activity_at?->format('H:i') ?? '...' }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono-data">{{ $row->formattedPresence() }}</span>
                            <span class="pill {{ $row->status === 'hadir_penuh' ? 'pill-teal' : ($row->status === 'kurang_jam' ? 'pill-amber' : ($row->status === 'tidak_hadir' ? 'pill-crimson' : 'pill-slate')) }}">
                                {{ str_replace('_', ' ', $row->status) }}
                            </span>
                        </div>
                    </div>
                    @if($row->logbook_summary)
                        <p class="text-[#526575] mt-1.5">{{ $row->logbook_summary }}</p>
                    @endif
                    @foreach($row->notes as $n)
                        <div class="mt-2 p-2.5 rounded-lg bg-[#E6F4F1] text-[#13222E]">
                            <span class="font-semibold text-[#0F766E]">{{ $n->supervisor->user->name }}:</span> {{ $n->note }}
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="p-6 text-xs text-[#526575]">Belum ada riwayat kehadiran tercatat.</div>
            @endforelse
        </div>
    </section>

    <div class="space-y-5">
        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Ajukan Izin / Sakit</h2>
            <form method="POST" action="{{ route('mahasiswa.leaves.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-xs font-medium mb-1">Tanggal</label>
                        <input name="date" type="date" value="{{ today()->toDateString() }}" required class="field">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Jenis</label>
                        <select name="type" class="field">
                            <option value="izin">Izin</option>
                            <option value="sakit">Sakit</option>
                            <option value="bimbingan_luar">Bimbingan luar</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Alasan</label>
                    <textarea name="reason" rows="2" required class="field" placeholder="Jelaskan alasan singkat..."></textarea>
                </div>
                <button type="submit" class="btn-primary w-full text-xs">Kirim Pengajuan Izin</button>
            </form>
        </section>

        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Riwayat Pengajuan Izin</h2>
            @forelse($leaves as $lv)
                <div class="py-2 border-b border-[#DCE3EA] last:border-0 text-xs">
                    <div class="flex justify-between">
                        <span class="font-medium">{{ $lv->date->format('d M Y') }} ({{ str_replace('_', ' ', $lv->type) }})</span>
                        <span class="pill {{ $lv->status === 'approved' ? 'pill-teal' : ($lv->status === 'pending' ? 'pill-amber' : 'pill-crimson') }}">{{ $lv->status }}</span>
                    </div>
                    <p class="text-[#526575] mt-1">{{ $lv->reason }}</p>
                </div>
            @empty
                <p class="text-xs text-[#526575]">Belum ada pengajuan izin.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
