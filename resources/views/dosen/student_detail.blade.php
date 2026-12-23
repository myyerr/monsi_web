@extends('layouts.app')
@section('title', $student->user->name . ' — Detail Bimbingan')

@section('content')
<div class="mb-5">
    <a href="{{ route('dosen.dashboard') }}" class="text-xs font-medium text-[#0F766E] hover:underline">Kembali ke daftar bimbingan</a>
    <div class="mt-2 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
        <div>
            <h1 class="text-xl font-bold text-[#13222E]">{{ $student->user->name }}</h1>
            <p class="text-xs text-[#526575] mt-0.5 font-mono-data">{{ $student->nim }} &bull; {{ $student->stageLabel() }}</p>
        </div>
        <div class="flex items-center gap-2 no-print">
            <button type="button" onclick="window.print()" class="btn-secondary text-xs py-1 px-2.5">Cetak / PDF</button>
            <span class="pill {{ ($student->academic_status ?? 'aktif') === 'aktif' ? 'pill-slate' : 'pill-crimson' }}">
                {{ $student->academicStatusLabel() }}
            </span>
            <span class="pill {{ $student->wifi_active ? 'pill-teal' : 'pill-crimson' }}">
                Wi-Fi {{ $student->wifi_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
    </div>
    @if($student->thesis_title)
        <p class="text-sm text-[#13222E] mt-2">{{ $student->thesis_title }}</p>
    @endif
    @if($student->badges->isNotEmpty())
        <div class="mt-3 flex flex-wrap gap-1.5">
            @foreach($student->badges as $b)
                <span class="pill {{ $b->tier === 'amber' ? 'pill-amber' : 'pill-teal' }}">{{ $b->name }}</span>
            @endforeach
        </div>
    @endif
</div>

<div class="space-y-5 mb-5">
    @include('partials.thesis_progress', ['progress' => $progress, 'actionUrl' => route('dosen.students.progress', $student)])
    @include('partials.attendance_line_chart', ['lineChart' => $lineChart])
    @include('partials.tiered_badges', ['tieredBadges' => $tieredBadges, 'heading' => 'Pencapaian '.$student->user->name])
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-4">
        <h2 class="text-sm font-semibold text-[#13222E]">Riwayat Kehadiran & Logbook (14 Hari Terakhir)</h2>

        @forelse($attendances as $att)
            <div class="sheet p-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#DCE3EA]">
                    <div>
                        <span class="font-semibold text-sm text-[#13222E]">{{ $att->date->translatedFormat('l, d M Y') }}</span>
                        @if($att->first_login_at)
                            <span class="text-xs text-[#526575] font-mono-data ml-2">Masuk {{ $att->first_login_at->format('H:i') }}</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono-data text-xs font-semibold text-[#13222E]">{{ $att->formattedPresence() }}</span>
                        <span class="pill {{ $att->focus_score >= 80 ? 'pill-teal' : ($att->focus_score >= 60 ? 'pill-amber' : 'pill-crimson') }}">Fokus {{ $att->focus_score }}%</span>
                        <span class="pill {{ $att->status === 'hadir_penuh' ? 'pill-teal' : ($att->status === 'kurang_jam' ? 'pill-amber' : ($att->status === 'tidak_hadir' ? 'pill-crimson' : 'pill-slate')) }}">
                            {{ str_replace('_', ' ', $att->status) }}
                        </span>
                    </div>
                </div>

                <div class="mt-3 space-y-2 text-xs">
                    <div>
                        <span class="text-[#526575]">Target:</span>
                        <span class="text-[#13222E] font-medium">{{ $att->daily_goal ?: 'Tidak diisi' }}</span>
                    </div>
                    <div>
                        <span class="text-[#526575]">Catatan progres:</span>
                        <p class="text-[#13222E] mt-0.5">{{ $att->logbook_summary ?: 'Mahasiswa belum mengisi catatan progres hari ini.' }}</p>
                    </div>
                    @if($att->evidence_link)
                        <div>
                            <a href="{{ $att->evidence_link }}" target="_blank" rel="noopener" class="text-[#0F766E] font-medium hover:underline">Buka tautan bukti progres</a>
                        </div>
                    @endif
                    @if($att->evidence_path)
                        <div>
                            <a href="{{ asset('storage/'.$att->evidence_path) }}" target="_blank" rel="noopener" class="text-[#0F766E] font-medium hover:underline">Lihat lampiran bukti</a>
                        </div>
                    @endif
                </div>

                @if($att->notes->isNotEmpty())
                    <div class="mt-3 pt-3 border-t border-[#DCE3EA] space-y-2">
                        @foreach($att->notes as $n)
                            <div class="p-2.5 rounded-lg bg-[#E6F4F1] text-xs">
                                <div class="font-semibold text-[#0F766E]">{{ $n->supervisor->user->name }}</div>
                                <p class="text-[#13222E] mt-0.5">{{ $n->note }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('dosen.attendances.note', $att) }}" class="mt-3 pt-3 border-t border-[#DCE3EA] flex gap-2">
                    @csrf
                    <input name="note" type="text" required class="field text-xs py-1.5" placeholder="Tulis masukan atau arahan bimbingan...">
                    <button type="submit" class="btn-secondary text-xs shrink-0">Kirim</button>
                </form>
            </div>
        @empty
            <div class="sheet p-6 text-sm text-[#526575]">Belum ada riwayat kehadiran tercatat.</div>
        @endforelse
    </div>

    <div class="space-y-5">
        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Ringkasan Domain (7 Hari)</h2>
            @if($dnsLogs->isEmpty())
                <p class="text-xs text-[#526575]">Belum ada log DNS tercatat dari AdGuard Home.</p>
            @else
                <div class="space-y-2 text-xs">
                    @foreach($dnsLogs as $log)
                        <div class="flex items-center justify-between gap-2 py-1.5 border-b border-[#DCE3EA] last:border-0">
                            <div class="min-w-0">
                                <div class="font-mono-data text-[#13222E] truncate">{{ $log->domain }}</div>
                                <div class="text-[11px] text-[#526575]">{{ $log->hit_count }} permintaan</div>
                            </div>
                            <span class="pill shrink-0 {{ $log->category === 'productive' ? 'pill-teal' : ($log->category === 'distraction' ? 'pill-crimson' : 'pill-slate') }}">
                                {{ $log->category }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Riwayat Izin</h2>
            @forelse($leaves as $lv)
                <div class="py-2 border-b border-[#DCE3EA] last:border-0 text-xs">
                    <div class="flex justify-between">
                        <span class="font-medium">{{ $lv->date->format('d M Y') }}</span>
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
