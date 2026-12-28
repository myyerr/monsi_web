@extends('layouts.app')
@section('title', 'Pantauan Bimbingan | MonSI Dosen')

@section('content')
<section class="sheet-focal p-5 sm:p-6 mb-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-white">Pantauan Mahasiswa Bimbingan</h1>
        <p class="text-xs text-[#B4CEC9] mt-1">{{ $supervisor?->user?->name ?? auth()->user()->name }} &bull; Target kehadiran harian: {{ intdiv($rule->min_presence_minutes, 60) }} jam.</p>
    </div>

    <div class="mt-5 pt-4 border-t border-white/12 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Sedang di lab</div>
            <div class="text-2xl font-bold font-mono-data text-[#99E2D4] mt-1">{{ $summary['online'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Terhubung Wi-Fi sekarang</div>
        </div>
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Total bimbingan</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $summary['total'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Mahasiswa aktif</div>
        </div>
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Tuntas hari ini</div>
            <div class="text-2xl font-bold font-mono-data text-white mt-1">{{ $summary['hadir_penuh'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Memenuhi target jam</div>
        </div>
        <div class="rounded-xl bg-white/8 border border-white/10 p-3.5">
            <div class="text-[11px] text-[#B4CEC9]">Pengajuan izin</div>
            <div class="text-2xl font-bold font-mono-data {{ $summary['pending_leaves'] > 0 ? 'text-[#FCD34D]' : 'text-white' }} mt-1">{{ $summary['pending_leaves'] }}</div>
            <div class="text-[11px] text-[#A7C4BE] mt-0.5">Perlu persetujuan</div>
        </div>
    </div>
</section>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        @include('partials.lab_calendar', ['labCalendar' => $labCalendar, 'title' => 'Kalender Kehadiran Bimbingan'])

        <section class="sheet overflow-hidden">
            <div class="px-4 py-3.5 border-b border-[#DCE3EA] flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[#13222E]">Daftar Mahasiswa Bimbingan</h2>
                <span class="text-xs text-[#526575]">Klik nama untuk detail log & DNS</span>
            </div>
            <div class="divide-y divide-[#DCE3EA]">
                @forelse($approvedStudents as $st)
                    @php
                        $todayAtt = $st->attendances->first(fn($a) => $a->date->isToday());
                        $isOnline = in_array($st->nim, $liveNims, true);
                        $mins = $todayAtt?->total_presence_minutes ?? 0;
                        $pct = min(100, (int) round(($mins / max(1, $rule->min_presence_minutes)) * 100));
                        $status = $todayAtt?->status ?? 'tidak_hadir';
                    @endphp
                    <a href="{{ route('dosen.students.show', $st) }}" class="block p-4 hover:bg-[#F5F7F9] transition-colors">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-semibold text-sm text-[#13222E]">{{ $st->user->name }}</span>
                                    <span class="font-mono-data text-xs text-[#526575]">{{ $st->nim }}</span>
                                    @if($isOnline)
                                        <span class="pill pill-teal">Online di lab</span>
                                    @endif
                                </div>
                                <p class="text-xs text-[#526575] mt-1 line-clamp-1">{{ $st->thesis_title ?: 'Judul skripsi belum diisi' }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-mono-data text-sm font-semibold text-[#13222E]">{{ intdiv($mins, 60) }}j {{ $mins % 60 }}m</div>
                                <div class="text-[11px] text-[#526575]">Fokus {{ $todayAtt?->focus_score ?? 100 }}%</div>
                            </div>
                        </div>

                        <div class="mt-3 flex items-center gap-3">
                            <div class="flex-1 h-1.5 bg-[#E9EEF3] rounded-full overflow-hidden">
                                <div class="h-full {{ $pct >= 100 ? 'bg-[#0F766E]' : ($pct > 0 ? 'bg-[#B45309]' : 'bg-[#BE123C]') }}" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="text-[11px] font-medium text-[#526575] shrink-0">{{ $st->stageLabel() }}</span>
                        </div>

                        <div class="mt-2 flex items-center justify-between text-[11px] text-[#526575]">
                            <span>Target: {{ $todayAtt?->daily_goal ?: 'Belum diisi' }}</span>
                            <span>{{ $todayAtt?->logbook_summary ? 'Logbook terisi' : 'Belum isi catatan progres' }}</span>
                        </div>
                    </a>
                @empty
                    <div class="p-6 text-sm text-[#526575]">Belum ada mahasiswa bimbingan terdaftar.</div>
                @endforelse
            </div>
        </section>
    </div>

    <div class="space-y-5">
        @if($attentionStudents->isNotEmpty())
            <section class="sheet p-4 border-l-4 border-l-[#BE123C]">
                <h2 class="text-sm font-semibold text-[#BE123C] mb-3">Mahasiswa Perlu Perhatian ({{ $attentionStudents->count() }})</h2>
                <div class="space-y-2.5">
                    @foreach($attentionStudents as $item)
                        <a href="{{ route('dosen.students.show', $item->student) }}" class="block p-2.5 rounded-lg bg-[#FFE4E6]/40 hover:bg-[#FFE4E6]/70 border border-[#FDA4AF] text-xs">
                            <div class="font-semibold text-[#13222E]">{{ $item->student->user->name }} <span class="font-mono-data text-[11px] text-[#526575]">{{ $item->student->nim }}</span></div>
                            <div class="text-[11px] text-[#BE123C] mt-0.5">{{ implode(' • ', $item->reasons) }}</div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if($pendingLeaves->isNotEmpty())
            <section class="sheet p-4">
                <h2 class="text-sm font-semibold text-[#13222E] mb-3">Pengajuan Izin</h2>
                <div class="space-y-3">
                    @foreach($pendingLeaves as $lv)
                        <div class="p-3 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] text-xs">
                            <div class="font-semibold text-[#13222E]">{{ $lv->student->user->name }}</div>
                            <div class="text-[11px] text-[#526575] mt-0.5">{{ $lv->date->format('d M Y') }} ({{ str_replace('_', ' ', $lv->type) }})</div>
                            <p class="mt-1.5 text-[#13222E]">{{ $lv->reason }}</p>
                            <div class="mt-2.5 flex gap-2">
                                <form method="POST" action="{{ route('dosen.leaves.decide', $lv) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approved">
                                    <button type="submit" class="btn-primary text-xs py-1 px-2.5">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('dosen.leaves.decide', $lv) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="rejected">
                                    <button type="submit" class="btn-secondary text-xs py-1 px-2.5">Tolak</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if($pendingStudents->isNotEmpty())
            <section class="sheet p-4">
                <h2 class="text-sm font-semibold text-[#13222E] mb-3">Pendaftaran Bimbingan Baru</h2>
                <div class="space-y-3">
                    @foreach($pendingStudents as $ps)
                        <div class="p-3 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] text-xs">
                            <div class="font-semibold text-[#13222E]">{{ $ps->user->name }}</div>
                            <div class="font-mono-data text-[11px] text-[#526575]">{{ $ps->nim }}</div>
                            <form method="POST" action="{{ route('dosen.students.approve', $ps) }}" class="mt-2">
                                @csrf
                                <button type="submit" class="btn-primary text-xs py-1 px-2.5">Setujui & Aktifkan Wi-Fi</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="sheet p-4">
            <h2 class="text-sm font-semibold text-[#13222E] mb-3">Notifikasi Terbaru</h2>
            @if($notifications->isEmpty())
                <p class="text-xs text-[#526575]">Belum ada peringatan absensi atau notifikasi baru.</p>
            @else
                <div class="space-y-2.5">
                    @foreach($notifications as $notif)
                        <div class="p-2.5 rounded-lg bg-[#F5F7F9] text-xs">
                            <div class="font-semibold text-[#13222E]">{{ $notif->title }}</div>
                            <p class="text-[#526575] mt-0.5">{{ $notif->body }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
