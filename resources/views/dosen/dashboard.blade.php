@extends('layouts.app')
@section('title', 'Pantauan Bimbingan | MonSI Dosen')

@section('content')
@php $totalPending = $pendingLeaves->count() + $pendingStudents->count(); @endphp

<section class="sheet-focal p-5 sm:p-6 mb-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="font-tech text-[10px] uppercase text-[#EFB03C]">DOSEN PEMBIMBING</div>
            <h1 class="text-xl sm:text-2xl font-bold text-white mt-1">Pantauan Mahasiswa Bimbingan</h1>
            <p class="text-xs text-[#D1D5DB] mt-1">{{ $supervisor?->user?->name ?? auth()->user()->name }} &bull; Target kehadiran harian: {{ intdiv($rule->min_presence_minutes, 60) }} jam.</p>
        </div>
        @if($totalPending > 0)
            <a href="{{ route('dosen.approvals') }}" class="btn-light text-xs shrink-0">
                Tinjau {{ $totalPending }} Persetujuan Menunggu
            </a>
        @endif
    </div>

    <div class="mt-5 pt-4 border-t border-white/15 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-lg bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB] flex items-center gap-2"><span class="live-dot"></span>Sedang di lab</div>
            <div class="text-2xl font-bold font-mono-data text-[#EFB03C] mt-1">{{ $summary['online'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">Terhubung Wi-Fi sekarang</div>
        </div>
        <div class="rounded-lg bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB]">Total bimbingan</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $summary['total'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">Mahasiswa aktif</div>
        </div>
        <div class="rounded-lg bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB]">Tuntas hari ini</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $summary['hadir_penuh'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">Memenuhi target jam</div>
        </div>
        <a href="{{ route('dosen.approvals') }}" class="rounded-lg bg-white/8 hover:bg-white/14 border border-white/15 p-3.5 transition-colors">
            <div class="text-[11px] text-[#D1D5DB]">Menunggu setuju</div>
            <div class="text-2xl font-bold font-mono-data {{ $totalPending > 0 ? 'text-[#EFB03C]' : 'text-white' }} mt-1">{{ $totalPending }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-0.5">{{ $pendingStudents->count() }} akun, {{ $pendingLeaves->count() }} izin</div>
        </a>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6 items-start">
    <div class="lg:col-span-7">
        @include('partials.lab_calendar', ['labCalendar' => $labCalendar, 'title' => 'Kalender Kehadiran Bimbingan'])
    </div>

    <div class="lg:col-span-5 space-y-5">
        @if($attentionStudents->isNotEmpty())
            <section class="sheet p-4 border-l-4 border-l-[#DC2626]">
                <h2 class="text-sm font-semibold text-[#D2663F] mb-3">Mahasiswa Perlu Perhatian ({{ $attentionStudents->count() }})</h2>
                <div class="space-y-2.5">
                    @foreach($attentionStudents as $item)
                        <a href="{{ route('dosen.students.show', $item->student) }}" class="block p-3 rounded-lg bg-[var(--terra-soft)]/40 hover:bg-[var(--terra-soft)]/70 border border-[#FDA4AF] text-xs transition-colors">
                            <div class="font-semibold text-[var(--ink)]">{{ $item->student->user->name }} <span class="font-mono-data text-[11px] text-[var(--muted)]">{{ $item->student->nim }}</span></div>
                            <div class="text-[11px] text-[#D2663F] mt-0.5">{{ implode(' • ', $item->reasons) }}</div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[var(--ink)] mb-3">Notifikasi Terbaru</h2>
            @if($notifications->isEmpty())
                <p class="text-xs text-[var(--muted)]">Belum ada peringatan absensi atau notifikasi baru.</p>
            @else
                <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                    @foreach($notifications as $notif)
                        <div class="p-3 rounded-lg bg-[var(--card2)] border border-[var(--line)] text-xs">
                            <div class="font-semibold text-[var(--ink)]">{{ $notif->title }}</div>
                            <p class="text-[var(--muted)] mt-0.5 leading-relaxed">{{ $notif->body }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>

<section>
    <div class="flex items-center justify-between gap-2 mb-3">
        <h2 class="text-base font-bold text-[var(--ink)]">Daftar Mahasiswa Bimbingan ({{ $approvedStudents->count() }})</h2>
        <span class="text-xs text-[var(--muted)]">Klik kartu untuk grafik jam, logbook, dan DNS</span>
    </div>

    @if($approvedStudents->isEmpty())
        <div class="sheet p-6 text-sm text-[var(--muted)]">Belum ada mahasiswa bimbingan terdaftar.</div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($approvedStudents as $st)
                @php
                    $todayAtt = $st->attendances->first(fn ($a) => $a->date->isToday());
                    $isOnline = in_array($st->nim, $liveNims, true);
                    $isCuti = ($st->academic_status ?? 'aktif') === 'cuti';
                    $todayLeave = ($todayLeavesByStudent ?? collect())->get($st->id);
                    $leaveBadge = match ($todayLeave?->type) {
                        'sakit' => 'Sakit hari ini',
                        'bimbingan_luar' => 'Bimbingan luar',
                        'izin' => 'Izin hari ini',
                        default => null,
                    };
                    $mins = $todayAtt?->total_presence_minutes ?? 0;
                    $pct = min(100, (int) round(($mins / max(1, $rule->min_presence_minutes)) * 100));
                @endphp
                <a href="{{ route('dosen.students.show', $st) }}" class="sheet p-4 hover:bg-[var(--card2)]/35 transition-colors flex flex-col justify-between gap-3 {{ $isCuti ? 'opacity-85' : '' }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-[var(--ink)]">{{ $st->user->name }}</span>
                                <span class="font-mono-data text-xs text-[var(--muted)]">{{ $st->nim }}</span>
                                @if($isCuti)
                                    <span class="pill pill-amber">Cuti</span>
                                @elseif($leaveBadge)
                                    <span class="pill pill-amber">{{ $leaveBadge }}</span>
                                @elseif($isOnline)
                                    <span class="pill pill-teal">Online di lab</span>
                                @endif
                            </div>
                            <p class="text-xs text-[var(--muted)] mt-1 line-clamp-1">{{ $st->thesis_title ?: 'Judul skripsi belum diisi' }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-mono-data text-sm font-bold text-[var(--ink)]">{{ $isCuti ? 'Cuti' : ($leaveBadge ? ucfirst($todayLeave->type === 'bimbingan_luar' ? 'Luar' : $todayLeave->type) : intdiv($mins, 60).'j '.($mins % 60).'m') }}</div>
                            <div class="text-[11px] text-[var(--muted)]">{{ $isCuti ? 'Wi-Fi nonaktif' : ($leaveBadge ? 'Bebas wajib lab' : ($mins > 0 ? 'Fokus '.($todayAtt?->focus_score ?? 0).'%' : 'Belum hadir')) }}</div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center gap-3">
                            <div class="flex-1 h-1.5 bg-[var(--card2)] rounded-full overflow-hidden">
                                <div data-motion="bar" class="h-full {{ $pct >= 100 ? 'bg-[#EFB03C]' : ($pct > 0 ? 'bg-[#EFB03C]' : 'bg-[#D2663F]') }}" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-[11px] font-semibold text-[var(--muted)] shrink-0">{{ $st->stageLabel() }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2 text-[11px] text-[var(--muted)]">
                            <span class="truncate">Target: {{ $todayAtt?->daily_goal ?: 'Belum diisi' }}</span>
                            <span class="shrink-0 font-semibold {{ $todayAtt?->logbook_summary ? 'text-[var(--saffron-ink)]' : '' }}">{{ $todayAtt?->logbook_summary ? 'Logbook terisi' : 'Belum isi log' }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</section>
@endsection
