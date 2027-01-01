@extends('layouts.app')
@section('title', 'Ringkasan Lab | MonSI Admin')

@section('content')
<section class="sheet-focal p-5 sm:p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="font-tech text-[10px] uppercase text-[#EFB03C]">ADMIN LAB</div>
            <h1 class="text-xl sm:text-2xl font-bold text-white mt-1">Ringkasan Lab Skripsi</h1>
            <p class="text-xs text-[#D1D5DB] mt-1">Target harian: {{ intdiv($rule->min_presence_minutes, 60) }} jam kehadiran lab dan {{ intdiv($rule->min_active_minutes, 60) }} jam aktif.</p>
        </div>
        <form method="POST" action="{{ route('admin.sync') }}">
            @csrf
            <button type="submit" class="btn-light text-xs sm:text-sm">Sinkronkan RADIUS &amp; DNS</button>
        </form>
    </div>

    <div class="mt-5 pt-4 border-t border-white/15 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-lg bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB] flex items-center gap-2"><span class="live-dot"></span>Online di lab</div>
            <div class="text-2xl font-bold font-mono-data text-[#EFB03C] mt-1">{{ $stats['online_now'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">Dari {{ $stats['total_students'] }} mahasiswa aktif</div>
        </div>
        <div class="rounded-lg bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB]">Hadir penuh hari ini</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $stats['today_full'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">Kurang jam: {{ $stats['today_partial'] }}</div>
        </div>
        <div class="rounded-lg bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB]">Menunggu persetujuan</div>
            <div class="text-2xl font-bold font-mono-data {{ $stats['pending_students'] > 0 ? 'text-[#EFB03C]' : 'text-white' }} mt-1">{{ $stats['pending_students'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">Pendaftaran Wi-Fi baru</div>
        </div>
        <div class="rounded-lg bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB]">Dosen pembimbing</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $stats['total_supervisors'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">Terhubung ke bimbingan</div>
        </div>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6 items-start">
    <div class="lg:col-span-7">
        @include('partials.lab_calendar', ['labCalendar' => $labCalendar, 'title' => 'Kalender Kehadiran Lab'])
    </div>

    <div class="lg:col-span-5 space-y-5">
        <section class="sheet overflow-hidden">
            <div class="px-4 py-3.5 border-b border-[var(--line)] flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[var(--ink)] flex items-center gap-2"><span class="live-dot live-dot-olive"></span>Sesi Wi-Fi Aktif Sekarang</h2>
                <span class="pill pill-teal font-mono-data">{{ $liveSessions->count() }} perangkat</span>
            </div>
            @if($liveSessions->isEmpty())
                <div class="p-5 text-xs text-[var(--muted)]">Belum ada mahasiswa yang terhubung ke Wi-Fi lab saat ini.</div>
            @else
                <div class="divide-y divide-[var(--line2)]">
                    @foreach($liveSessions as $sess)
                        <a href="{{ route('admin.students.show', $sess->student) }}" class="px-4 py-3 flex items-center justify-between gap-3 text-xs hover:bg-[var(--card2)]/70 transition-colors">
                            <div class="min-w-0">
                                <div class="font-semibold text-[var(--ink)] truncate hover:text-[var(--saffron-ink)]">{{ $sess->student->user->name }}</div>
                                <div class="font-mono-data text-[11px] text-[var(--muted)]">{{ $sess->nim }} &bull; {{ $sess->framed_ip ?? '-' }}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-mono-data font-semibold text-[var(--ink)]">{{ intdiv($sess->today_total_minutes, 60) }}j {{ $sess->today_total_minutes % 60 }}m</div>
                                <span class="pill {{ $sess->focus_score >= 80 ? 'pill-teal' : ($sess->focus_score >= 60 ? 'pill-amber' : 'pill-crimson') }}">Fokus {{ $sess->focus_score }}%</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if($pendingStudents->isNotEmpty())
            <section class="sheet p-4 border-l-4 border-l-[#D97706]">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Persetujuan Akun Baru ({{ $pendingStudents->count() }})</h2>
                    <a href="{{ route('admin.students', ['status' => 'pending']) }}" class="text-xs font-semibold text-[var(--saffron-ink)] hover:underline">Kelola semua</a>
                </div>
                <div class="space-y-2.5">
                    @foreach($pendingStudents as $ps)
                        <div class="p-3 rounded-lg border border-[var(--line)] bg-[var(--card2)] flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-xs text-[var(--ink)] truncate">{{ $ps->user->name }}</div>
                                <div class="font-mono-data text-[11px] text-[var(--muted)]">
                                    {{ $ps->nim }} &bull; {{ $ps->approval_status === 'awaiting_verification' ? 'Menunggu OTP' : 'Menunggu setuju' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form method="POST" action="{{ route('admin.students.approve', $ps) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="{{ $ps->approval_status === 'awaiting_verification' ? 'resend' : 'approve' }}">
                                    <button type="submit" aria-label="{{ $ps->approval_status === 'awaiting_verification' ? 'Kirim ulang OTP' : 'Setujui dan kirim OTP' }} {{ $ps->user->name }}" title="{{ $ps->approval_status === 'awaiting_verification' ? 'Kirim ulang kode OTP' : 'Setujui & Kirim Kode OTP' }}" class="icon-btn bg-[#EFB03C]">
                                        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                    </button>
                                </form>
                                <button type="button" onclick="openAdminRejectModal('{{ route('admin.students.approve', $ps) }}', @js($ps->user->name . ' (' . $ps->nim . ')'))" aria-label="Tolak {{ $ps->user->name }}" title="Tolak dengan alasan" class="icon-btn bg-[#D2663F]">
                                    <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <dialog id="admin-reject-modal" class="rounded-lg p-0 border border-[var(--line)] shadow-2xl w-full max-w-md m-auto">
                    <div class="p-5 sm:p-6 bg-[var(--card)]">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="text-base font-bold text-[var(--ink)]">Tolak Pendaftaran</h3>
                            <button type="button" aria-label="Tutup dialog" onclick="document.getElementById('admin-reject-modal').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
                        </div>
                        <p id="admin-reject-target" class="text-xs text-[var(--muted)] mb-3"></p>
                        <form id="admin-reject-form" method="POST" action="" class="space-y-3.5">
                            @csrf
                            <input type="hidden" name="action" value="reject">
                            <div>
                                <label for="admin-reject-reason" class="block text-xs font-semibold text-[var(--ink)] mb-1">Alasan penolakan (dikirim ke email mahasiswa)</label>
                                <textarea id="admin-reject-reason" name="reason" rows="3" required class="field" placeholder="Tuliskan alasan penolakan secara singkat..."></textarea>
                            </div>
                            <div class="flex items-center justify-end gap-2 pt-1">
                                <button type="button" onclick="document.getElementById('admin-reject-modal').close()" class="btn-secondary text-xs">Batal</button>
                                <button type="submit" class="px-4 py-2 rounded-lg bg-[#D2663F] hover:bg-[#B91C1C] text-white font-bold text-xs border border-[var(--line)] min-h-[40px]">Tolak &amp; Kirim Email</button>
                            </div>
                        </form>
                    </div>
                </dialog>
                <script>
                    window.openAdminRejectModal = function (url, label) {
                        document.getElementById('admin-reject-form').action = url;
                        document.getElementById('admin-reject-target').textContent = 'Mahasiswa: ' + label;
                        document.getElementById('admin-reject-reason').value = '';
                        document.getElementById('admin-reject-modal').showModal();
                    };
                </script>
            </section>
        @endif

        <section class="sheet-inset p-4 text-xs space-y-2">
            <h2 class="text-sm font-semibold text-[var(--ink)]">Status Infrastruktur</h2>
            <div class="flex justify-between py-1 border-b border-[var(--line)]">
                <span class="text-[var(--muted)]">RADIUS &amp; PostgreSQL</span>
                <span class="font-mono-data text-[var(--ink)]">10.5.6.103</span>
            </div>
            <div class="flex justify-between py-1 border-b border-[var(--line)]">
                <span class="text-[var(--muted)]">AdGuard Home DNS</span>
                <span class="font-mono-data text-[var(--ink)] truncate max-w-[180px]">{{ config('monitoring.adguard.url') }}</span>
            </div>
            <div class="flex justify-between py-1">
                <span class="text-[var(--muted)]">Batas perangkat per NIM</span>
                <span class="font-mono-data text-[var(--ink)]">{{ $rule->max_devices_per_student }} perangkat</span>
            </div>
        </section>
    </div>
</div>

<section class="sheet overflow-hidden">
    <div class="px-5 py-3.5 border-b border-[var(--line)] flex items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-[var(--ink)]">Rekap Kehadiran Hari Ini</h2>
        <span class="text-xs text-[var(--muted)]">{{ $todayAttendances->count() }} mahasiswa tercatat</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-[var(--card2)] text-[var(--muted)] border-b border-[var(--line)]">
                <tr>
                    <th class="px-5 py-2.5 font-semibold">Mahasiswa</th>
                    <th class="px-5 py-2.5 font-semibold">Pembimbing</th>
                    <th class="px-5 py-2.5 font-semibold text-right">Kehadiran</th>
                    <th class="px-5 py-2.5 font-semibold text-right">Fokus</th>
                    <th class="px-5 py-2.5 font-semibold">Status</th>
                    <th class="px-5 py-2.5 font-semibold">Logbook</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line2)]">
                @forelse($todayAttendances as $att)
                    <tr class="hover:bg-[var(--card2)]/60">
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.students.show', $att->student) }}" class="font-semibold text-[var(--ink)] hover:text-[var(--saffron-ink)] hover:underline">{{ $att->student->user->name }}</a>
                            <div class="font-mono-data text-[11px] text-[var(--muted)]">{{ $att->student->nim }}</div>
                        </td>
                        <td class="px-5 py-3 text-[var(--muted)]">{{ $att->student->supervisors->pluck('user.name')->join(', ') ?: '-' }}</td>
                        <td class="px-5 py-3 text-right font-mono-data font-semibold text-[var(--ink)]">{{ $att->formattedPresence() }}</td>
                        <td class="px-5 py-3 text-right font-mono-data">{{ $att->focus_score }}%</td>
                        <td class="px-5 py-3">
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
                        <td class="px-5 py-3 text-[var(--muted)]">{{ $att->logbook_summary ? 'Terisi' : 'Belum isi' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-6 text-center text-[var(--muted)]">Belum ada data kehadiran hari ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
