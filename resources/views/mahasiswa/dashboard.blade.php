@extends('layouts.app')
@section('title', 'Beranda Skripsi | MonSI')

@section('content')
@if($student->approval_status === 'pending')
    <div class="mb-5 p-4 rounded-lg bg-[var(--saffron-soft)] border border-[#EFB03C] text-sm text-[var(--ink)]">
        Akun pendaftaran Anda masih menunggu persetujuan Admin Lab atau Dosen Pembimbing. Setelah disetujui, akses Wi-Fi lab akan aktif otomatis.
    </div>
@endif

@if($unreadCount > 0)
    <div class="mb-5 sheet p-4 border-l-4 border-l-[#EFB03C]">
        <div class="flex items-center justify-between gap-2 mb-2">
            <div class="text-xs font-semibold text-[var(--saffron-ink)]">Kabar Progres Teman Lab ({{ $unreadCount }} baru)</div>
            <form method="POST" action="{{ route('mahasiswa.notifications.read') }}">
                @csrf
                <button type="submit" class="text-xs font-semibold text-[var(--saffron-ink)] hover:underline">Tandai semua dibaca</button>
            </form>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
            @foreach($notifications->whereNull('read_at')->take(3) as $notif)
                <div class="text-xs bg-[var(--card2)] rounded-lg px-3 py-2 border border-[var(--line)]">
                    <div class="font-semibold text-[var(--ink)]">{{ $notif->title }}</div>
                    <p class="text-[var(--muted)] mt-0.5">{{ $notif->body }}</p>
                </div>
            @endforeach
        </div>
    </div>
@endif

@php
    $mins = $liveSession ? max($todayAttendance->total_presence_minutes, $liveSession->running_minutes) : $todayAttendance->total_presence_minutes;
    $targetMins = max(1, $rule->min_presence_minutes);
    $pct = min(100, (int) round(($mins / $targetMins) * 100));
@endphp

<section class="sheet-focal p-5 sm:p-6 mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="font-tech text-[10px] uppercase text-[#EFB03C]">MAHASISWA SKRIPSI</div>
            <h1 class="text-xl sm:text-2xl font-bold text-white mt-1">Halo, {{ $student->user->name }}</h1>
            <p class="text-xs text-[#D1D5DB] mt-1 font-mono-data">NIM {{ $student->nim }} &bull; {{ $student->stageLabel() }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if($liveSession)
                <span class="text-xs font-mono-data font-bold px-3 py-1 rounded-full bg-[#EFB03C] text-[#1E2A3B] inline-flex items-center gap-2"><span class="live-dot live-dot-olive"></span>Terhubung Wi-Fi Lab ({{ $liveSession->framed_ip }})</span>
            @elseif($todayLeave ?? null)
                <span class="text-xs font-mono-data font-bold px-3 py-1 rounded-full bg-[#EFB03C]/20 text-[#F6CF7E] border border-[#EFB03C]/40">{{ ucfirst(str_replace('_', ' ', $todayLeave->type)) }} disetujui hari ini (bebas wajib lab)</span>
            @else
                <span class="text-xs font-mono-data font-medium px-3 py-1 rounded-full bg-white/10 text-[#D1D5DB] border border-white/15">Tidak terhubung Wi-Fi Lab</span>
            @endif
        </div>
    </div>

    <div class="mt-5 pt-4 border-t border-white/10 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('mahasiswa.attendance') }}" class="rounded-[16px] bg-white/8 hover:bg-white/14 border border-white/10 p-3.5 transition-colors">
            <div class="text-[11px] text-[#B8C1D0]">Durasi hari ini</div>
            <div class="text-2xl font-extrabold font-mono-data text-white mt-1 tracking-tight">{{ intdiv($mins, 60) }}j {{ $mins % 60 }}m</div>
            <div class="mt-2.5 h-2.5 bg-white/10 rounded-full overflow-hidden">
                <div data-motion="bar" class="h-full petak-meter-bar rounded-full" style="width: {{ $pct }}%"></div>
            </div>
            <div class="text-[11px] text-[#93A0B4] mt-1.5">{{ $pct }}% dari target {{ intdiv($targetMins, 60) }} jam</div>
        </a>
        <div class="rounded-[16px] bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B8C1D0]">Skor fokus hari ini</div>
            <div class="text-2xl font-extrabold font-mono-data {{ $mins > 0 ? 'text-[#EFB03C]' : 'text-[#93A0B4]' }} mt-1 tracking-tight">{{ $mins > 0 ? $todayAttendance->focus_score.'%' : '-' }}</div>
            <div class="text-[11px] text-[#93A0B4] mt-1">{{ $mins > 0 ? "Streak: {$streak} hari" : 'Belum ada sesi hari ini' }}</div>
        </div>
        <a href="{{ route('mahasiswa.progress') }}" class="rounded-[16px] bg-white/8 hover:bg-white/14 border border-white/10 p-3.5 transition-colors">
            <div class="text-[11px] text-[#B8C1D0]">Progres skripsi</div>
            <div class="text-2xl font-extrabold font-mono-data {{ $progress['is_behind'] ? 'text-[#F3B79F]' : 'text-white' }} mt-1 tracking-tight">{{ $progress['actual'] }}%</div>
            <div class="text-[11px] text-[#93A0B4] mt-1">Target hari ini: {{ $progress['expected'] }}%</div>
        </a>
        <a href="{{ route('profile.show') }}" class="rounded-[16px] bg-white/8 hover:bg-white/14 border border-white/10 p-3.5 transition-colors">
            <div class="text-[11px] text-[#B8C1D0]">Pencapaian badge</div>
            <div class="text-2xl font-extrabold font-mono-data text-[#EFB03C] mt-1 tracking-tight">{{ $tieredBadges['earned_levels'] }}/{{ $tieredBadges['max_levels'] }}</div>
            <div class="text-[11px] text-[#93A0B4] mt-1">Buka di halaman Profil</div>
        </a>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6 items-start">
    <section class="lg:col-span-7 sheet p-5 sm:p-6">
        <h2 class="text-sm font-bold text-[var(--ink)] mb-1">Logbook Progres Hari Ini</h2>
        <p class="text-xs text-[var(--muted)] mb-4">Isi atau perbarui kapan saja selama di lab. Kehadiran Wi-Fi tetap tersimpan otomatis.</p>

        <form method="POST" action="{{ route('mahasiswa.logbook.save') }}" enctype="multipart/form-data" class="space-y-3.5">
            @csrf
            <div>
                <label for="lb-goal" class="block text-xs font-semibold mb-1">Target hari ini</label>
                <input id="lb-goal" name="daily_goal" type="text" value="{{ old('daily_goal', $todayAttendance->daily_goal) }}" class="field" placeholder="Misal: Menyelesaikan implementasi fitur laporan">
            </div>
            <div>
                <label for="lb-summary" class="block text-xs font-semibold mb-1">Ringkasan progres yang dikerjakan</label>
                <textarea id="lb-summary" name="logbook_summary" rows="3" required class="field" placeholder="Ceritakan hasil kerja hari ini secara singkat...">{{ old('logbook_summary', $todayAttendance->logbook_summary) }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="lb-link" class="block text-xs font-semibold mb-1">Tautan commit / dokumen (opsional)</label>
                    <input id="lb-link" name="evidence_link" type="url" value="{{ old('evidence_link', $todayAttendance->evidence_link) }}" class="field" placeholder="https://github.com/...">
                </div>
                <div>
                    <label for="lb-file" class="block text-xs font-semibold mb-1">Unggah bukti gambar / PDF (opsional)</label>
                    <input id="lb-file" name="evidence_file" type="file" accept=".jpg,.jpeg,.png,.pdf" class="field text-xs">
                </div>
            </div>
            <button type="submit" class="btn-primary">Simpan Progres Hari Ini</button>
        </form>
    </section>

    <section class="lg:col-span-5 sheet p-5">
        <div class="flex items-center justify-between gap-2 mb-3">
            <h2 class="text-sm font-bold text-[var(--ink)]">Peringkat Mingguan Lab</h2>
            <span class="pill pill-slate">Top {{ $leaderboard->count() }}</span>
        </div>
        <div class="divide-y divide-[var(--line2)] text-xs">
            @forelse($leaderboard as $idx => $entry)
                @php
                    $rankColors = ['bg-[#EFB03C]', 'bg-[#C9D6E6]', 'bg-[#F2CDBD]', 'bg-[#D9DFC6]', 'bg-[#F4DFA8]'];
                    $rankBg = $rankColors[$idx % count($rankColors)];
                @endphp
                <div class="flex items-center justify-between gap-2 py-2.5 {{ $entry->student->id === $student->id ? 'font-bold text-[var(--saffron-ink)]' : '' }}">
                    <div class="min-w-0 flex items-center gap-2.5">
                        <span class="w-7 h-7 rounded-full font-mono-data text-[11px] font-bold flex items-center justify-center text-[#1E2A3B] shrink-0 {{ $rankBg }}">#{{ $idx + 1 }}</span>
                        <div class="truncate">
                            <div class="truncate text-[var(--ink)]">{{ $entry->student->user->name }}</div>
                            <div class="text-[11px] text-[var(--muted)]">{{ $entry->student->stageLabel() }}</div>
                        </div>
                    </div>
                    <div class="text-right font-mono-data shrink-0">
                        <div class="text-[var(--ink)] font-semibold">{{ intdiv($entry->weekly_minutes, 60) }}j {{ $entry->weekly_minutes % 60 }}m</div>
                        <div class="text-[11px] text-[var(--saffron-ink)]">{{ $entry->badge_count }} badge</div>
                    </div>
                </div>
            @empty
                <p class="py-3 text-[var(--muted)]">Belum ada peringkat minggu ini.</p>
            @endforelse
        </div>
    </section>
</div>

<section>
    <h2 class="text-base font-bold text-[var(--ink)] mb-3">Feed Pencapaian Teman Lab</h2>
    @if($milestones->isEmpty())
        <div class="sheet p-6 text-xs text-[var(--muted)]">Belum ada pencapaian baru di lab minggu ini.</div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($milestones as $ms)
                @php $cheered = $ms->cheerers->contains('id', auth()->id()); @endphp
                <div class="sheet p-4 text-xs flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-[var(--ink)]">{{ $ms->student->user->name }}</span>
                            @if($ms->badge)
                                <span class="pill pill-teal">{{ $ms->badge->name }}</span>
                            @endif
                        </div>
                        <p class="text-[var(--muted)] mt-1.5 leading-relaxed">{{ $ms->message }}</p>
                    </div>
                    <div class="pt-2.5 border-t border-[var(--line)] flex items-center justify-between">
                        <span class="text-[11px] text-[var(--muted)]">{{ $ms->created_at->diffForHumans() }}</span>
                        <form method="POST" action="{{ route('mahasiswa.milestones.cheer', $ms) }}">
                            @csrf
                            <button type="submit" data-sound="cheer" class="text-[11px] font-bold px-3 py-1.5 rounded-lg border transition-colors {{ $cheered ? 'bg-[var(--navy-d)] border-[var(--navy-d)] text-[#F3EDE2]' : 'bg-[var(--card)] border-[var(--line)] text-[var(--ink)] hover:bg-[var(--card2)]' }}">
                                {{ $cheered ? 'Disemangati' : 'Beri semangat' }} ({{ $ms->cheers_count }})
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
