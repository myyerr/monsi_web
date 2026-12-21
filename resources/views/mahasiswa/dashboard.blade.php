@extends('layouts.app')
@section('title', 'Ruang Kerja Skripsi — MonSI')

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

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h1 class="text-xl font-bold text-[#13222E]">{{ $student->user->name }}</h1>
        <p class="text-xs text-[#526575] mt-0.5 font-mono-data">NIM {{ $student->nim }} &bull; Pembimbing: {{ $student->supervisors->pluck('user.name')->join(', ') ?: '-' }}</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="pill pill-amber font-mono-data">{{ $totalPoints }} poin</span>
        @if($liveSession)
            <span class="pill pill-teal">Terhubung Wi-Fi Lab ({{ $liveSession->framed_ip }})</span>
        @else
            <span class="pill pill-slate">Tidak terhubung Wi-Fi Lab</span>
        @endif
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6">
    <div class="sheet p-4">
        <div class="text-xs text-[#526575]">Durasi di lab hari ini</div>
        <div class="text-2xl font-bold font-mono-data text-[#13222E] mt-1">{{ intdiv($mins, 60) }}j {{ $mins % 60 }}m</div>
        <div class="mt-2 h-1.5 bg-[#E9EEF3] rounded-full overflow-hidden">
            <div class="h-full bg-[#0F766E]" style="width: {{ $pct }}%"></div>
        </div>
        <div class="text-[11px] text-[#526575] mt-1">{{ $pct }}% dari target {{ intdiv($targetMins, 60) }} jam</div>
    </div>
    <div class="sheet p-4">
        <div class="text-xs text-[#526575]">Skor fokus hari ini</div>
        <div class="text-2xl font-bold font-mono-data text-[#0F766E] mt-1">{{ $todayAttendance->focus_score }}%</div>
        <div class="text-[11px] text-[#526575] mt-1">Berdasarkan kategori domain lab</div>
    </div>
    <div class="sheet p-4">
        <div class="text-xs text-[#526575]">Konsistensi (streak)</div>
        <div class="text-2xl font-bold font-mono-data text-[#13222E] mt-1">{{ $streak }} hari</div>
        <div class="text-[11px] text-[#526575] mt-1">Tahap: {{ $student->stageLabel() }}</div>
    </div>
    <div class="sheet p-4">
        <div class="text-xs text-[#526575]">Achievement terbuka</div>
        <div class="text-2xl font-bold font-mono-data text-[#B45309] mt-1">{{ count($earnedBadgeIds) }}/{{ $allBadges->count() }}</div>
        <div class="text-[11px] text-[#526575] mt-1">Total {{ $totalPoints }} poin</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        @include('partials.thesis_progress', ['progress' => $progress, 'actionUrl' => route('mahasiswa.progress.update')])
        @include('partials.attendance_calendar', ['calendar' => $calendar])

        <section class="sheet p-5">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <h2 class="text-sm font-semibold text-[#13222E]">Koleksi Badge & Target Skripsi</h2>
                    <p class="text-xs text-[#526575]">Naikkan tahapan skripsi atau jaga konsistensi lab untuk membuka badge dan membagikan progres ke teman lab.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach($allBadges as $badge)
                    @php $unlocked = in_array($badge->id, $earnedBadgeIds, true); @endphp
                    <div class="p-3 rounded-lg border text-xs {{ $unlocked ? 'border-[#99D5C9] bg-[#E6F4F1]/50' : 'border-[#DCE3EA] bg-[#F5F7F9]/60 opacity-65' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-[#13222E]">{{ $badge->name }}</span>
                            <span class="pill {{ $unlocked ? ($badge->tier === 'amber' ? 'pill-amber' : 'pill-teal') : 'pill-slate' }} font-mono-data">
                                {{ $unlocked ? '+'.$badge->points.' pts' : 'Terkunci' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-[#526575] mt-1">{{ $badge->description }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="sheet p-5">
            <h2 class="text-sm font-semibold text-[#13222E] mb-1">Logbook Progres Hari Ini</h2>
            <p class="text-xs text-[#526575] mb-4">Bisa diisi atau diperbarui kapan saja selama di lab. Kehadiran Wi-Fi tetap tersimpan otomatis.</p>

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

        <section class="sheet overflow-hidden">
            <div class="px-4 py-3.5 border-b border-[#DCE3EA]">
                <h2 class="text-sm font-semibold text-[#13222E]">Riwayat Kehadiran & Catatan Dosen</h2>
            </div>
            <div class="divide-y divide-[#DCE3EA]">
                @foreach($history as $row)
                    <div class="p-4 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-[#13222E]">{{ $row->date->translatedFormat('l, d M Y') }}</span>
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
                @endforeach
            </div>
        </section>
    </div>

    <div class="space-y-5">
        <section class="sheet p-4">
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

        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Tahapan Skripsi</h2>
            <form method="POST" action="{{ route('mahasiswa.stage.update') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium mb-1">Tahap saat ini</label>
                    <select name="current_stage" class="field">
                        @foreach($stages as $key => $label)
                            <option value="{{ $key }}" @selected($student->current_stage === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Judul skripsi</label>
                    <textarea name="thesis_title" rows="2" class="field">{{ old('thesis_title', $student->thesis_title) }}</textarea>
                </div>
                <button type="submit" class="btn-primary w-full">Perbarui & Bagikan Progres</button>
            </form>
        </section>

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
                <button type="submit" class="btn-secondary w-full">Kirim pengajuan izin</button>
            </form>
        </section>
    </div>
</div>
@endsection
