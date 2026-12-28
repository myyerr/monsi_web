@extends('layouts.app')
@section('title', 'Beranda Skripsi | MonSI')

@section('content')
@if($student->approval_status === 'pending')
    <div class="mb-5 p-4 rounded-lg bg-[#FEF3C7] border border-[#FCD34D] text-sm text-[#B45309]">
        Akun pendaftaran kamu masih menunggu persetujuan Admin Lab atau Dosen Pembimbing. Setelah disetujui, akses Wi-Fi lab akan aktif otomatis.
    </div>
@endif

@if($unreadCount > 0)
    <div class="mb-5 sheet p-4 border-l-4 border-l-[#B45309]">
        <div class="flex items-center justify-between gap-2 mb-2">
            <div class="text-xs font-semibold text-[#B45309]">Kabar Progres Teman Lab ({{ $unreadCount }} baru)</div>
            <form method="POST" action="{{ route('mahasiswa.notifications.read') }}">
                @csrf
                <button type="submit" class="text-xs font-medium text-[#0F766E] hover:underline">Tandai semua dibaca</button>
            </form>
        </div>
        <div class="space-y-2">
            @foreach($notifications->whereNull('read_at')->take(3) as $notif)
                <div class="text-xs bg-[#FEF3C7]/50 rounded-lg px-3 py-2">
                    <div class="font-semibold text-[#13222E]">{{ $notif->title }}</div>
                    <p class="text-[#526575] mt-0.5">{{ $notif->body }}</p>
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
            <h1 class="text-xl sm:text-2xl font-extrabold text-white">Halo, {{ $student->user->name }}</h1>
            <p class="text-xs text-[#B4CEC9] mt-1 font-mono-data">NIM {{ $student->nim }} &bull; {{ $student->stageLabel() }}</p>
        </div>
        <div class="flex items-center gap-2">
            @if($liveSession)
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#99E2D4]/20 text-[#99E2D4] border border-[#99E2D4]/30">Terhubung Wi-Fi Lab ({{ $liveSession->framed_ip }})</span>
            @else
                <span class="text-xs font-medium px-3 py-1 rounded-full bg-white/10 text-[#CFE3DF]">Tidak terhubung Wi-Fi Lab</span>
            @endif
        </div>
    </div>

    <div class="mt-5 pt-4 border-t border-white/12 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('mahasiswa.attendance') }}" class="rounded-xl bg-white/8 hover:bg-white/12 border border-white/10 p-3.5 transition-colors">
            <div class="text-[11px] text-[#B4CEC9]">Durasi hari ini</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ intdiv($mins, 60) }}j {{ $mins % 60 }}m</div>
            <div class="mt-2 h-1.5 bg-white/15 rounded-full overflow-hidden">
                <div class="h-full bg-[#99E2D4]" style="width: {{ $pct }}%"></div>
            </div>
            <div class="text-[11px] text-[#A7C4BE] mt-1">{{ $pct }}% dari target {{ intdiv($targetMins, 60) }} jam</div>
        </a>
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Skor fokus hari ini</div>
            <div class="text-2xl font-bold font-mono-data text-[#99E2D4] mt-1">{{ $todayAttendance->focus_score }}%</div>
            <div class="text-[11px] text-[#A7C4BE] mt-1">Streak: {{ $streak }} hari</div>
        </div>
        <a href="{{ route('mahasiswa.progress') }}" class="rounded-xl bg-white/8 hover:bg-white/12 border border-white/10 p-3.5 transition-colors">
            <div class="text-[11px] text-[#B4CEC9]">Progres skripsi</div>
            <div class="text-2xl font-bold font-mono-data {{ $progress['is_behind'] ? 'text-[#FDA4AF]' : 'text-white' }} mt-1">{{ $progress['actual'] }}%</div>
            <div class="text-[11px] text-[#A7C4BE] mt-1">Target hari ini: {{ $progress['expected'] }}%</div>
        </a>
        <a href="{{ route('profile.show') }}" class="rounded-xl bg-white/8 hover:bg-white/12 border border-white/10 p-3.5 transition-colors">
            <div class="text-[11px] text-[#B4CEC9]">Pencapaian badge</div>
            <div class="text-2xl font-bold font-mono-data text-[#99E2D4] mt-1">{{ $tieredBadges['earned_levels'] }}/{{ $tieredBadges['max_levels'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-1">Buka di halaman Profil</div>
        </a>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <section class="sheet p-5">
            <h2 class="text-sm font-semibold text-[#13222E] mb-1">Logbook Progres Hari Ini</h2>
            <p class="text-xs text-[#526575] mb-4">Isi atau perbarui kapan saja selama di lab. Kehadiran Wi-Fi tetap tersimpan otomatis.</p>

            <form method="POST" action="{{ route('mahasiswa.logbook.save') }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-medium mb-1">Target hari ini</label>
                    <input name="daily_goal" type="text" value="{{ old('daily_goal', $todayAttendance->daily_goal) }}" class="field" placeholder="Misal: Menyelesaikan implementasi fitur laporan">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Ringkasan progres yang dikerjakan</label>
                    <textarea name="logbook_summary" rows="3" required class="field" placeholder="Ceritakan hasil kerja hari ini secara singkat...">{{ old('logbook_summary', $todayAttendance->logbook_summary) }}</textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Tautan commit / dokumen (opsional)</label>
                        <input name="evidence_link" type="url" value="{{ old('evidence_link', $todayAttendance->evidence_link) }}" class="field" placeholder="https://github.com/...">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Unggah bukti gambar / PDF (opsional)</label>
                        <input name="evidence_file" type="file" accept=".jpg,.jpeg,.png,.pdf" class="field text-xs">
                    </div>
                </div>
                <button type="submit" class="btn-primary">Simpan progres hari ini</button>
            </form>
        </section>

        <section class="sheet p-5">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Feed Pencapaian Teman Lab</h2>
            @if($milestones->isEmpty())
                <p class="text-xs text-[#526575]">Belum ada pencapaian baru di lab minggu ini.</p>
            @else
                <div class="space-y-3">
                    @foreach($milestones as $ms)
                        @php $cheered = $ms->cheerers->contains('id', auth()->id()); @endphp
                        <div class="p-3 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#13222E]">{{ $ms->student->user->name }}</span>
                                @if($ms->badge)
                                    <span class="pill pill-teal">{{ $ms->badge->name }}</span>
                                @endif
                            </div>
                            <p class="text-[#526575] mt-1 leading-relaxed">{{ $ms->message }}</p>
                            <div class="mt-2.5 flex items-center justify-between">
                                <span class="text-[11px] text-[#526575]">{{ $ms->created_at->diffForHumans() }}</span>
                                <form method="POST" action="{{ route('mahasiswa.milestones.cheer', $ms) }}">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-semibold px-2.5 py-1 rounded-md border {{ $cheered ? 'bg-[#E6F4F1] border-[#0F766E] text-[#0F766E]' : 'bg-white border-[#DCE3EA] text-[#13222E]' }}">
                                        {{ $cheered ? 'Disemangati' : 'Beri semangat' }} ({{ $ms->cheers_count }})
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <div class="space-y-5">
        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Peringkat Mingguan Lab</h2>
            <div class="space-y-2 text-xs">
                @foreach($leaderboard as $idx => $entry)
                    <div class="flex items-center justify-between gap-2 py-1.5 border-b border-[#DCE3EA] last:border-0 {{ $entry->student->id === $student->id ? 'font-semibold text-[#0F766E]' : '' }}">
                        <div class="min-w-0 flex items-center gap-2">
                            <span class="font-mono-data w-5 text-[#526575]">#{{ $idx + 1 }}</span>
                            <div class="truncate">
                                <div class="truncate text-[#13222E]">{{ $entry->student->user->name }}</div>
                                <div class="text-[11px] text-[#526575]">{{ $entry->student->stageLabel() }}</div>
                            </div>
                        </div>
                        <div class="text-right font-mono-data shrink-0">
                            <div>{{ intdiv($entry->weekly_minutes, 60) }}j {{ $entry->weekly_minutes % 60 }}m</div>
                            <div class="text-[11px] text-[#B45309]">{{ $entry->badge_count }} badge</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="sheet-inset p-4 text-xs space-y-2">
            <h2 class="text-sm font-semibold text-[#122026] mb-1">Akses Cepat</h2>
            <a href="{{ route('mahasiswa.progress') }}" class="block p-2.5 rounded-lg bg-white hover:bg-[#E3F2EF]/60 border border-[#DCE1DC] font-medium text-[#122026]">Update Progres &amp; Tahapan Skripsi</a>
            <a href="{{ route('mahasiswa.attendance') }}" class="block p-2.5 rounded-lg bg-white hover:bg-[#E3F2EF]/60 border border-[#DCE1DC] font-medium text-[#122026]">Kalender Bulanan &amp; Ajukan Izin</a>
            <a href="{{ route('profile.show') }}" class="block p-2.5 rounded-lg bg-white hover:bg-[#E3F2EF]/60 border border-[#DCE1DC] font-medium text-[#122026]">Pencapaian Badge &amp; Ganti Password</a>
        </section>
    </div>
</div>
@endsection
