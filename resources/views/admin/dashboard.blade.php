@extends('layouts.app')
@section('title', 'Ringkasan Lab | MonSI Admin')

@section('content')
<section class="sheet-focal p-5 sm:p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-white">Ringkasan Lab Skripsi</h1>
            <p class="text-xs text-[#B4CEC9] mt-1">Target harian: {{ intdiv($rule->min_presence_minutes, 60) }} jam kehadiran lab dan {{ intdiv($rule->min_active_minutes, 60) }} jam aktif.</p>
        </div>
        <form method="POST" action="{{ route('admin.sync') }}">
            @csrf
            <button type="submit" class="btn-light text-xs sm:text-sm">Sinkronkan RADIUS &amp; DNS</button>
        </form>
    </div>

    <div class="mt-5 pt-4 border-t border-white/12 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Online di lab</div>
            <div class="text-2xl font-bold font-mono-data text-[#99E2D4] mt-1">{{ $stats['online_now'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Dari {{ $stats['total_students'] }} mahasiswa aktif</div>
        </div>
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Hadir penuh hari ini</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $stats['today_full'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Kurang jam: {{ $stats['today_partial'] }}</div>
        </div>
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Menunggu persetujuan</div>
            <div class="text-2xl font-bold font-mono-data {{ $stats['pending_students'] > 0 ? 'text-[#FCD34D]' : 'text-white' }} mt-1">{{ $stats['pending_students'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Pendaftaran Wi-Fi baru</div>
        </div>
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Dosen pembimbing</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $stats['total_supervisors'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Terhubung ke bimbingan</div>
        </div>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        @include('partials.lab_calendar', ['labCalendar' => $labCalendar, 'title' => 'Kalender Kehadiran Lab'])

        <section class="sheet overflow-hidden">
            <div class="px-4 py-3.5 border-b border-[#DCE3EA] flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[#13222E]">Sesi Wi-Fi Aktif Sekarang</h2>
                <span class="pill pill-teal">{{ $liveSessions->count() }} perangkat</span>
            </div>
            @if($liveSessions->isEmpty())
                <div class="p-6 text-sm text-[#526575]">Belum ada sesi aktif di tabel `radacct` saat ini.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-[#F5F7F9] text-[#526575] border-b border-[#DCE3EA]">
                            <tr>
                                <th class="px-4 py-2.5 font-semibold">Mahasiswa</th>
                                <th class="px-4 py-2.5 font-semibold">IP / MAC</th>
                                <th class="px-4 py-2.5 font-semibold">Durasi</th>
                                <th class="px-4 py-2.5 font-semibold">Fokus</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCE3EA]">
                            @foreach($liveSessions as $sess)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-[#13222E]">{{ $sess->student->user->name }}</div>
                                        <div class="font-mono-data text-[11px] text-[#526575]">{{ $sess->nim }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-mono-data text-[11px] text-[#526575]">
                                        <div>{{ $sess->framed_ip ?? '-' }}</div>
                                        <div>{{ $sess->mac_address ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-mono-data font-medium text-[#13222E]">
                                        {{ intdiv($sess->today_total_minutes, 60) }}j {{ $sess->today_total_minutes % 60 }}m
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="pill {{ $sess->focus_score >= 80 ? 'pill-teal' : ($sess->focus_score >= 60 ? 'pill-amber' : 'pill-crimson') }}">
                                            {{ $sess->focus_score }}%
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="sheet overflow-hidden">
            <div class="px-4 py-3.5 border-b border-[#DCE3EA]">
                <h2 class="text-sm font-semibold text-[#13222E]">Rekap Kehadiran Hari Ini</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F5F7F9] text-[#526575] border-b border-[#DCE3EA]">
                        <tr>
                            <th class="px-4 py-2.5 font-semibold">Mahasiswa</th>
                            <th class="px-4 py-2.5 font-semibold">Kehadiran</th>
                            <th class="px-4 py-2.5 font-semibold">Status</th>
                            <th class="px-4 py-2.5 font-semibold">Logbook</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#DCE3EA]">
                        @forelse($todayAttendances as $att)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-[#13222E]">{{ $att->student->user->name }}</div>
                                    <div class="font-mono-data text-[11px] text-[#526575]">{{ $att->student->nim }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono-data">{{ $att->formattedPresence() }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $pill = match($att->status) {
                                            'hadir_penuh' => 'pill-teal',
                                            'kurang_jam' => 'pill-amber',
                                            'tidak_hadir' => 'pill-crimson',
                                            default => 'pill-slate',
                                        };
                                    @endphp
                                    <span class="pill {{ $pill }}">{{ str_replace('_', ' ', $att->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-[#526575]">
                                    {{ $att->logbook_summary ? 'Terisi' : 'Belum isi' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-5 text-[#526575]">Belum ada data kehadiran hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        <section class="sheet p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-[#13222E]">Persetujuan Akun Baru</h2>
                <a href="{{ route('admin.students') }}" class="text-xs font-medium text-[#0F766E] hover:underline">Kelola semua</a>
            </div>
            @if($pendingStudents->isEmpty())
                <p class="text-xs text-[#526575]">Tidak ada pendaftaran mahasiswa yang menunggu.</p>
            @else
                <div class="space-y-3">
                    @foreach($pendingStudents as $ps)
                        <div class="p-3 rounded-lg border border-[#DCE3EA] bg-[#F5F7F9]">
                            <div class="font-semibold text-xs text-[#13222E]">{{ $ps->user->name }}</div>
                            <div class="font-mono-data text-[11px] text-[#526575]">{{ $ps->nim }}</div>
                            <div class="mt-2.5 flex gap-2">
                                <form method="POST" action="{{ route('admin.students.approve', $ps) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn-primary text-xs py-1 px-2.5">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('admin.students.approve', $ps) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn-secondary text-xs py-1 px-2.5">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="sheet p-4 text-xs space-y-2">
            <h2 class="text-sm font-semibold text-[#13222E]">Status Infrastruktur</h2>
            <div class="flex justify-between py-1 border-b border-[#DCE3EA]">
                <span class="text-[#526575]">RADIUS & PostgreSQL</span>
                <span class="font-mono-data text-[#13222E]">10.5.6.103</span>
            </div>
            <div class="flex justify-between py-1 border-b border-[#DCE3EA]">
                <span class="text-[#526575]">AdGuard Home DNS</span>
                <span class="font-mono-data text-[#13222E]">{{ config('monitoring.adguard.url') }}</span>
            </div>
            <div class="flex justify-between py-1">
                <span class="text-[#526575]">Batas perangkat per NIM</span>
                <span class="font-mono-data text-[#13222E]">{{ $rule->max_devices_per_student }} perangkat</span>
            </div>
        </section>
    </div>
</div>
@endsection
