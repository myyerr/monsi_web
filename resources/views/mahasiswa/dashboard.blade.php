@extends('layouts.app')
@section('title', 'Beranda Skripsi | MonSI')

@section('content')
@if($student->approval_status === 'pending')
    <div class="mb-5 p-4 rounded-xl bg-[#DCEBFA] border border-[#156CB0] text-sm text-[#171F4D]">
        Akun pendaftaran Anda masih menunggu persetujuan Admin Lab atau Dosen Pembimbing. Setelah disetujui, akses Wi-Fi lab akan aktif otomatis.
    </div>
@endif

@if($unreadCount > 0)
    <div class="mb-5 sheet p-4 border-l-4 border-l-[#156CB0]">
        <div class="flex items-center justify-between gap-2 mb-2">
            <div class="text-xs font-semibold text-[#156CB0]">Kabar Progres Teman Lab ({{ $unreadCount }} baru)</div>
            <form method="POST" action="{{ route('mahasiswa.notifications.read') }}">
                @csrf
                <button type="submit" class="text-xs font-semibold text-[#156CB0] hover:underline">Tandai semua dibaca</button>
            </form>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
            @foreach($notifications->whereNull('read_at')->take(3) as $notif)
                <div class="text-xs bg-[#F3F7FC] rounded-lg px-3 py-2 border border-[#C7D3E3]">
                    <div class="font-semibold text-[#122026]">{{ $notif->title }}</div>
                    <p class="text-[#4B5E63] mt-0.5">{{ $notif->body }}</p>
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
            <div class="font-tech text-[10px] uppercase text-[#38BDF8]">MAHASISWA SKRIPSI</div>
            <h1 class="text-xl sm:text-2xl font-bold text-white mt-1">Halo, {{ $student->user->name }}</h1>
            <p class="text-xs text-[#D1D5DB] mt-1 font-mono-data">NIM {{ $student->nim }} &bull; {{ $student->stageLabel() }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if($liveSession)
                <span class="text-xs font-mono-data font-bold px-3 py-1 rounded-full bg-[#38BDF8] text-[#111827] inline-flex items-center gap-2"><span class="live-dot live-dot-olive"></span>Terhubung Wi-Fi Lab ({{ $liveSession->framed_ip }})</span>
            @else
                <span class="text-xs font-mono-data font-medium px-3 py-1 rounded-full bg-white/10 text-[#D1D5DB] border border-white/15">Tidak terhubung Wi-Fi Lab</span>
            @endif
        </div>
    </div>

    <div class="mt-5 pt-4 border-t border-white/15 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('mahasiswa.attendance') }}" class="rounded-xl bg-white/8 hover:bg-white/14 border border-white/15 p-3.5 transition-colors">
            <div class="text-[11px] text-[#D1D5DB]">Durasi hari ini</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ intdiv($mins, 60) }}j {{ $mins % 60 }}m</div>
            <div class="mt-2 h-1.5 bg-white/15 rounded-full overflow-hidden">
                <div data-motion="bar" class="h-full bg-[#38BDF8]" style="width: {{ $pct }}%"></div>
            </div>
            <div class="text-[11px] text-[#9CA3AF] mt-1">{{ $pct }}% dari target {{ intdiv($targetMins, 60) }} jam</div>
        </a>
        <div class="rounded-xl bg-white/8 border border-white/15 p-3.5">
            <div class="text-[11px] text-[#D1D5DB]">Skor fokus hari ini</div>
            <div class="text-2xl font-bold font-mono-data {{ $mins > 0 ? 'text-[#38BDF8]' : 'text-[#9CA3AF]' }} mt-1">{{ $mins > 0 ? $todayAttendance->focus_score.'%' : '-' }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-1">{{ $mins > 0 ? "Streak: {$streak} hari" : 'Belum ada sesi hari ini' }}</div>
        </div>
        <a href="{{ route('mahasiswa.progress') }}" class="rounded-xl bg-white/8 hover:bg-white/14 border border-white/15 p-3.5 transition-colors">
            <div class="text-[11px] text-[#D1D5DB]">Progres skripsi</div>
            <div class="text-2xl font-bold font-mono-data {{ $progress['is_behind'] ? 'text-[#FDA4AF]' : 'text-white' }} mt-1">{{ $progress['actual'] }}%</div>
            <div class="text-[11px] text-[#9CA3AF] mt-1">Target hari ini: {{ $progress['expected'] }}%</div>
        </a>
        <a href="{{ route('profile.show') }}" class="rounded-xl bg-white/8 hover:bg-white/14 border border-white/15 p-3.5 transition-colors">
            <div class="text-[11px] text-[#D1D5DB]">Pencapaian badge</div>
            <div class="text-2xl font-bold font-mono-data text-[#38BDF8] mt-1">{{ $tieredBadges['earned_levels'] }}/{{ $tieredBadges['max_levels'] }}</div>
            <div class="text-[11px] text-[#9CA3AF] mt-1">Buka di halaman Profil</div>
        </a>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-6 items-start">
    <section class="lg:col-span-7 sheet p-5 sm:p-6">
        <h2 class="text-sm font-bold text-[#122026] mb-1">Logbook Progres Hari Ini</h2>
        <p class="text-xs text-[#4B5E63] mb-4">Isi atau perbarui kapan saja selama di lab. Kehadiran Wi-Fi tetap tersimpan otomatis.</p>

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
            <h2 class="text-sm font-bold text-[#122026]">Peringkat Mingguan Lab</h2>
            <span class="pill pill-slate">Top {{ $leaderboard->count() }}</span>
        </div>
        <div class="divide-y divide-[#D7E2EE] text-xs">
            @forelse($leaderboard as $idx => $entry)
                <div class="flex items-center justify-between gap-2 py-2.5 {{ $entry->student->id === $student->id ? 'font-bold text-[#156CB0]' : '' }}">
                    <div class="min-w-0 flex items-center gap-2.5">
                        <span class="w-6 h-6 rounded-lg font-mono-data text-[11px] font-bold flex items-center justify-center {{ $idx === 0 ? 'bg-[#38BDF8] text-[#171F4D] border border-[#171F4D]' : 'bg-[#E6EFF8] text-[#4B5E63]' }}">#{{ $idx + 1 }}</span>
                        <div class="truncate">
                            <div class="truncate text-[#122026]">{{ $entry->student->user->name }}</div>
                            <div class="text-[11px] text-[#4B5E63]">{{ $entry->student->stageLabel() }}</div>
                        </div>
                    </div>
                    <div class="text-right font-mono-data shrink-0">
                        <div class="text-[#122026] font-semibold">{{ intdiv($entry->weekly_minutes, 60) }}j {{ $entry->weekly_minutes % 60 }}m</div>
                        <div class="text-[11px] text-[#156CB0]">{{ $entry->badge_count }} badge</div>
                    </div>
                </div>
            @empty
                <p class="py-3 text-[#4B5E63]">Belum ada peringkat minggu ini.</p>
            @endforelse
        </div>
    </section>
</div>

<section>
    <h2 class="text-base font-bold text-[#122026] mb-3">Feed Pencapaian Teman Lab</h2>
    @if($milestones->isEmpty())
        <div class="sheet p-6 text-xs text-[#4B5E63]">Belum ada pencapaian baru di lab minggu ini.</div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($milestones as $ms)
                @php $cheered = $ms->cheerers->contains('id', auth()->id()); @endphp
                <div class="sheet p-4 text-xs flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-[#122026]">{{ $ms->student->user->name }}</span>
                            @if($ms->badge)
                                <span class="pill pill-teal">{{ $ms->badge->name }}</span>
                            @endif
                        </div>
                        <p class="text-[#4B5E63] mt-1.5 leading-relaxed">{{ $ms->message }}</p>
                    </div>
                    <div class="pt-2.5 border-t border-[#D7E2EE] flex items-center justify-between">
                        <span class="text-[11px] text-[#4B5E63]">{{ $ms->created_at->diffForHumans() }}</span>
                        <form method="POST" action="{{ route('mahasiswa.milestones.cheer', $ms) }}">
                            @csrf
                            <button type="submit" data-sound="cheer" class="text-[11px] font-bold px-3 py-1.5 rounded-lg border-[1.5px] transition-colors {{ $cheered ? 'bg-[#38BDF8] border-[#171F4D] text-[#111827]' : 'bg-white border-[#171F4D] text-[#111827] hover:bg-[#DCEBFA]' }}">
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
