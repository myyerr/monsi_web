@extends('layouts.app')
@section('title', $student->user->name . ' | Detail Bimbingan')

@section('content')
@php
    $backUrl = $backUrl ?? route('dosen.dashboard');
    $backLabel = $backLabel ?? 'Kembali ke daftar bimbingan';
    $studentShowUrl = $studentShowUrl ?? route('dosen.students.show', $student);
    $progressActionUrl = $progressActionUrl ?? route('dosen.students.progress', $student);
    $canAddNote = $canAddNote ?? true;
    $todayAtt = $attendances->first(fn ($a) => $a->date->isToday());
    $primaryDnsCount = $dnsLogs->where('is_primary', true)->count();
@endphp

<section class="sheet-focal p-5 sm:p-6 mb-4">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3 no-print">
        <a href="{{ $backUrl }}" class="text-xs font-semibold text-[#EFB03C] hover:underline">{{ $backLabel }}</a>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.print()" class="btn-light text-xs py-1.5 px-3 min-h-[34px]">Cetak / PDF</button>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-xl sm:text-2xl font-bold text-white">{{ $student->user->name }}</h1>
                @include('partials.mini_badges', ['tieredBadges' => $tieredBadges])
            </div>
            <p class="text-xs text-[#D1D5DB] mt-1 font-mono-data">{{ $student->nim }} &bull; {{ $student->prodi }} ({{ $student->angkatan }}) &bull; {{ $student->stageLabel() }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @php
                $statusActionUrl = auth()->user()?->isAdmin()
                    ? route('admin.students.academic-status', $student)
                    : route('dosen.students.academic-status', $student);
                $allowedStatuses = auth()->user()?->isAdmin()
                    ? \App\Models\Student::ACADEMIC_STATUSES
                    : ['aktif' => 'Aktif', 'cuti' => 'Cuti', 'lulus' => 'Lulus'];
            @endphp
            <form id="student-status-form" method="POST" action="{{ $statusActionUrl }}" class="no-print">
                @csrf
                <select id="student-status-select" name="academic_status" aria-label="Status akademik mahasiswa"
                    data-current="{{ $student->academic_status ?? 'aktif' }}"
                    onchange="handleStudentStatusChange(this)"
                    class="text-xs font-mono-data font-semibold px-3 py-1 rounded-full bg-white/15 text-white border border-white/25 cursor-pointer">
                    @foreach($allowedStatuses as $k => $lbl)
                        <option value="{{ $k }}" class="text-[var(--ink)] bg-[var(--card)]" @selected(($student->academic_status ?? 'aktif') === $k)>Status: {{ $lbl }}</option>
                    @endforeach
                </select>
            </form>
            <dialog id="lulus-confirm-modal" oncancel="cancelLulusStatus()" class="rounded-lg p-0 border border-[var(--line)] shadow-2xl w-full max-w-md m-auto text-left">
                <div class="p-5 sm:p-6 bg-[var(--card)]">
                    <h3 class="text-base font-bold text-[var(--ink)]">Konfirmasi Status Lulus</h3>
                    <p class="text-xs text-[var(--muted)] mt-2 leading-relaxed">
                        Jika status <strong class="text-[var(--ink)]">{{ $student->user->name }}</strong> diubah ke <strong>Lulus</strong>, mahasiswa ini akan otomatis dihapus dari daftar bimbingan dan laporan Anda serta akses Wi-Fi lab dinonaktifkan. Seluruh data dan riwayat tetap tersimpan dan masih dapat dilihat di web Admin.
                    </p>
                    <div class="mt-4 flex items-center justify-end gap-2">
                        <button type="button" onclick="cancelLulusStatus()" class="btn-secondary text-xs">Batal</button>
                        <button type="button" onclick="confirmLulusStatus()" class="btn-primary text-xs">Ya, Tandai Lulus</button>
                    </div>
                </div>
            </dialog>
            <script>
                window.handleStudentStatusChange = function (sel) {
                    if (sel.value === 'lulus') {
                        document.getElementById('lulus-confirm-modal').showModal();
                        return;
                    }
                    sel.form.submit();
                };
                window.cancelLulusStatus = function () {
                    const sel = document.getElementById('student-status-select');
                    if (sel) sel.value = sel.dataset.current || 'aktif';
                    document.getElementById('lulus-confirm-modal').close();
                };
                window.confirmLulusStatus = function () {
                    document.getElementById('lulus-confirm-modal').close();
                    document.getElementById('student-status-form').submit();
                };
            </script>
            <span class="text-xs font-mono-data font-bold px-3 py-1 rounded-full {{ $student->wifi_active ? 'bg-[#EFB03C] text-[#1E2A3B]' : 'bg-[#FDA4AF]/20 text-[#FDA4AF]' }}">
                Wi-Fi {{ $student->wifi_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
    </div>

    @if($student->thesis_title)
        <p class="text-sm text-[#F6CF7E] mt-3 pt-3 border-t border-white/15 leading-relaxed">{{ $student->thesis_title }}</p>
    @endif
</section>

{{-- 1. Target & Aktivitas Hari Ini (selalu terbuka di paling atas) --}}
<section class="sheet p-5 mb-4 border-l-4 border-l-[#EFB03C]">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
            <h2 class="text-sm font-bold text-[var(--ink)]">Target &amp; Progres Hari Ini</h2>
            <p class="text-[11px] text-[var(--muted)]">{{ today()->translatedFormat('l, d F Y') }}</p>
        </div>
        @if($todayLeave ?? null)
            @php
                $lvLbl = match ($todayLeave->type) {
                    'sakit' => 'Sakit hari ini',
                    'bimbingan_luar' => 'Bimbingan luar hari ini',
                    default => 'Izin hari ini',
                };
            @endphp
            <span class="pill pill-amber">{{ $lvLbl }} &bull; Bebas wajib lab</span>
        @elseif($todayAtt && $todayAtt->total_presence_minutes > 0)
            <div class="flex items-center gap-1.5">
                <span class="font-mono-data text-xs font-bold text-[var(--ink)]">{{ $todayAtt->formattedPresence() }}</span>
                <span class="pill {{ $todayAtt->focus_score >= 80 ? 'pill-teal' : ($todayAtt->focus_score >= 60 ? 'pill-amber' : 'pill-crimson') }}">Fokus {{ $todayAtt->focus_score }}%</span>
            </div>
        @else
            <span class="pill pill-slate">Belum hadir hari ini</span>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
        <div class="p-3 rounded-lg bg-[var(--card2)] border border-[var(--line)]">
            <div class="text-[11px] font-semibold text-[var(--muted)] mb-1">Target pengerjaan hari ini</div>
            <p class="text-sm font-semibold text-[var(--ink)] leading-relaxed">
                {{ $todayAtt?->daily_goal ?: 'Mahasiswa belum mengisi target hari ini.' }}
            </p>
        </div>
        <div class="p-3 rounded-lg bg-[var(--card2)] border border-[var(--line)]">
            <div class="text-[11px] font-semibold text-[var(--muted)] mb-1">Catatan logbook hari ini</div>
            <p class="text-[var(--ink)] leading-relaxed">
                {{ $todayAtt?->logbook_summary ?: 'Belum ada catatan progres logbook hari ini.' }}
            </p>
        </div>
    </div>

    @if($todayAtt && $canAddNote)
        <form method="POST" action="{{ route('dosen.attendances.note', $todayAtt) }}" class="mt-3 pt-3 border-t border-[var(--line)] flex gap-2 no-print">
            @csrf
            <input name="note" type="text" required aria-label="Masukan bimbingan hari ini" class="field text-xs py-1.5" placeholder="Tulis arahan cepat untuk target hari ini...">
            <button type="submit" class="btn-secondary text-xs shrink-0">Kirim</button>
        </form>
    @endif
</section>

{{-- 2. Tahap & Progres Skripsi (collapsible) --}}
<details class="sheet group mb-4 overflow-hidden">
    <summary class="px-5 py-4 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-[var(--card2)] transition-colors">
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-[var(--ink)]">Tahap &amp; Progres Skripsi</h2>
            <p class="text-[11px] text-[var(--muted)] mt-0.5">{{ $progress['current_stage_label'] }} &bull; {{ $progress['completed_count'] }}/{{ $progress['total_stages'] }} tahap ({{ $progress['actual'] }}%)</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="pill {{ $progress['is_behind'] ? 'pill-crimson' : 'pill-teal' }}">
                {{ $progress['is_behind'] ? 'Terlambat' : 'Sesuai jadwal' }}
            </span>
            <svg class="w-4 h-4 text-[var(--muted)] transition-transform group-open:rotate-180" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
        </div>
    </summary>
    <div class="border-t border-[var(--line)] p-4 bg-[var(--card2)]">
        @include('partials.thesis_progress', ['progress' => $progress, 'actionUrl' => $progressActionUrl])
    </div>
</details>

{{-- 3. Grafik Kehadiran (collapsible, terbuka otomatis jika user baru ganti filter range) --}}
<details class="sheet group mb-4 overflow-hidden" @if(request()->has('range')) open @endif>
    <summary class="px-5 py-4 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-[var(--card2)] transition-colors">
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-[var(--ink)]">Grafik Kehadiran ({{ $lineChart['range_label'] }})</h2>
            <p class="text-[11px] text-[var(--muted)] mt-0.5">Total {{ $lineChart['total_hours'] }} jam &bull; Puncak {{ $lineChart['max_hours'] }} jam</p>
        </div>
        <svg class="w-4 h-4 text-[var(--muted)] shrink-0 transition-transform group-open:rotate-180" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
    </summary>
    <div class="border-t border-[var(--line)] p-4 bg-[var(--card2)]">
        @include('partials.attendance_line_chart', ['lineChart' => $lineChart])
    </div>
</details>

{{-- 4. Riwayat Kehadiran & Logbook (collapsible) --}}
<details class="sheet group mb-4 overflow-hidden">
    <summary class="px-5 py-4 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-[var(--card2)] transition-colors">
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-[var(--ink)]">Riwayat Kehadiran &amp; Logbook (14 Hari Terakhir)</h2>
            <p class="text-[11px] text-[var(--muted)] mt-0.5">{{ $attendances->count() }} catatan kehadiran tersedia</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="pill pill-slate font-mono-data">{{ $attendances->count() }}</span>
            <svg class="w-4 h-4 text-[var(--muted)] transition-transform group-open:rotate-180" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
        </div>
    </summary>
    <div class="border-t border-[var(--line)] p-4 bg-[var(--card2)]">
        @if($attendances->isEmpty())
            <p class="text-xs text-[var(--muted)]">Belum ada riwayat kehadiran tercatat.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($attendances as $att)
                    <div class="sheet p-4 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-[var(--line)]">
                                <div>
                                    <span class="font-bold text-sm text-[var(--ink)]">{{ $att->date->translatedFormat('l, d M Y') }}</span>
                                    @if($att->first_login_at)
                                        <span class="text-xs text-[var(--muted)] font-mono-data ml-1.5">{{ $att->first_login_at->format('H:i') }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono-data text-xs font-bold text-[var(--ink)]">{{ $att->formattedPresence() }}</span>
                                    <span class="pill {{ $att->focus_score >= 80 ? 'pill-teal' : ($att->focus_score >= 60 ? 'pill-amber' : 'pill-crimson') }}">Fokus {{ $att->focus_score }}%</span>
                                </div>
                            </div>

                            <div class="mt-3 space-y-2 text-xs">
                                <div>
                                    <span class="text-[var(--muted)]">Target:</span>
                                    <span class="text-[var(--ink)] font-medium">{{ $att->daily_goal ?: 'Tidak diisi' }}</span>
                                </div>
                                <div>
                                    <span class="text-[var(--muted)]">Catatan progres:</span>
                                    <p class="text-[var(--ink)] mt-0.5 leading-relaxed">{{ $att->logbook_summary ?: 'Mahasiswa belum mengisi catatan progres hari ini.' }}</p>
                                </div>
                                <div class="flex flex-wrap gap-3">
                                    @if($att->evidence_link)
                                        <a href="{{ $att->evidence_link }}" target="_blank" rel="noopener" class="text-[var(--saffron-ink)] font-semibold hover:underline">Buka tautan bukti</a>
                                    @endif
                                    @if($att->evidence_path)
                                        <a href="{{ asset('storage/'.$att->evidence_path) }}" target="_blank" rel="noopener" class="text-[var(--saffron-ink)] font-semibold hover:underline">Lihat lampiran bukti</a>
                                    @endif
                                </div>
                            </div>

                            @if($att->notes->isNotEmpty())
                                <div class="mt-3 pt-2.5 border-t border-[var(--line)] space-y-1.5">
                                    @foreach($att->notes as $n)
                                        <div class="p-2.5 rounded-lg bg-[var(--saffron-soft)] border border-[var(--line)] text-xs">
                                            <div class="font-bold text-[var(--ink)]">{{ $n->supervisor->user->name }}</div>
                                            <p class="text-[var(--ink)] mt-0.5">{{ $n->note }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if($canAddNote)
                            <form method="POST" action="{{ route('dosen.attendances.note', $att) }}" class="pt-3 border-t border-[var(--line)] flex gap-2 no-print">
                                @csrf
                                <input name="note" type="text" required aria-label="Masukan bimbingan" class="field text-xs py-1.5" placeholder="Tulis arahan bimbingan...">
                                <button type="submit" class="btn-secondary text-xs shrink-0">Kirim</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</details>

{{-- 5. Riwayat Izin (collapsible, tampil jika ada) --}}
@if($leaves->isNotEmpty())
    <details class="sheet group mb-4 overflow-hidden">
        <summary class="px-5 py-4 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-[var(--card2)] transition-colors">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-[var(--ink)]">Riwayat Izin</h2>
                <p class="text-[11px] text-[var(--muted)] mt-0.5">{{ $leaves->count() }} pengajuan izin/sakit tercatat</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="pill pill-slate font-mono-data">{{ $leaves->count() }}</span>
                <svg class="w-4 h-4 text-[var(--muted)] transition-transform group-open:rotate-180" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
        </summary>
        <div class="border-t border-[var(--line)] p-4 bg-[var(--card2)]">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                @foreach($leaves->take(6) as $lv)
                    <div class="p-3 rounded-lg bg-[var(--card)] border border-[var(--line)]">
                        <div class="flex justify-between gap-2">
                            <span class="font-semibold text-[var(--ink)]">{{ $lv->date->format('d M Y') }}</span>
                            <span class="pill {{ $lv->status === 'approved' ? 'pill-teal' : ($lv->status === 'pending' ? 'pill-amber' : 'pill-crimson') }}">{{ $lv->status }}</span>
                        </div>
                        <p class="text-[var(--muted)] mt-1">{{ $lv->reason }}</p>
                        @if($lv->attachment_path)
                            <a href="{{ route('leaves.attachment', $lv) }}" target="_blank" rel="noopener" class="inline-block mt-1.5 text-[11px] font-semibold text-[var(--saffron-ink)] hover:underline">Lihat foto / surat bukti</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </details>
@endif

{{-- 6. Aktivitas Domain (di bagian bawah, collapsible, terbuka otomatis jika user pilih tanggal) --}}
<details class="sheet group mb-6 overflow-hidden" @if(request()->has('dns_date')) open @endif>
    <summary class="px-5 py-4 flex items-center justify-between gap-3 cursor-pointer list-none hover:bg-[var(--card2)] transition-colors">
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-[var(--ink)]">
                Aktivitas Domain ({{ $dnsDate->isToday() ? 'Hari Ini' : $dnsDate->translatedFormat('d M Y') }})
            </h2>
            <p class="text-[11px] text-[var(--muted)] mt-0.5">
                {{ $primaryDnsCount }} situs utama &bull; {{ $dnsLogs->count() }} total domain
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="pill pill-slate font-mono-data">{{ $primaryDnsCount }}</span>
            <svg class="w-4 h-4 text-[var(--muted)] transition-transform group-open:rotate-180" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
        </div>
    </summary>
    <div class="border-t border-[var(--line)] p-4 bg-[var(--card2)]">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3 no-print">
            @if($dnsLogs->isNotEmpty())
                <div class="inline-flex rounded-lg border border-[var(--line)] bg-[var(--card2)] p-0.5 text-[11px] font-semibold">
                    <button type="button" id="dns-tab-primary" onclick="filterDnsScope('primary')" class="px-2.5 py-1 rounded-md bg-[var(--navy-d)] text-[#F3EDE2] border border-[var(--navy-d)]">Utama</button>
                    <button type="button" id="dns-tab-all" onclick="filterDnsScope('all')" class="px-2.5 py-1 rounded-md text-[var(--muted)]">Semua ({{ $dnsLogs->count() }})</button>
                </div>
            @else
                <span></span>
            @endif
            <form method="GET" action="{{ $studentShowUrl }}" class="flex items-center gap-1.5">
                <input type="hidden" name="range" value="{{ request('range', 'month') }}">
                <input type="date" name="dns_date" aria-label="Pilih tanggal aktivitas domain"
                    value="{{ $dnsDate->toDateString() }}" max="{{ today()->toDateString() }}"
                    onchange="this.form.submit()"
                    class="px-2 py-1 rounded-lg border border-[var(--line)] text-[11px] font-mono-data bg-[var(--card)] text-[var(--ink)]">
                @if(! $dnsDate->isToday())
                    <a href="{{ $studentShowUrl }}?range={{ urlencode(request('range', 'month')) }}" class="btn-secondary text-[11px] py-1 px-2 min-h-[28px]">Hari ini</a>
                @endif
            </form>
        </div>

        @if($dnsLogs->isEmpty())
            <p class="text-xs text-[var(--muted)]">Belum ada aktivitas domain tercatat pada tanggal ini.</p>
        @else
            <div class="text-[11px] text-[var(--muted)] mb-2" id="dns-visible-note"></div>
            <div class="max-h-72 overflow-y-auto rounded-lg border border-[var(--line)]">
                <table class="w-full text-left text-xs">
                    <thead class="sticky top-0 bg-[var(--card2)] text-[var(--muted)] border-b border-[var(--line)]">
                        <tr>
                            <th class="px-2.5 py-2 font-semibold w-14">Jam</th>
                            <th class="px-2.5 py-2 font-semibold">Domain</th>
                            <th class="px-2 py-2 font-semibold text-right w-12">Akses</th>
                            <th class="px-2.5 py-2 font-semibold text-right w-20">Kategori</th>
                        </tr>
                    </thead>
                    <tbody id="dns-table-body" class="divide-y divide-[var(--line2)] bg-[var(--card)]">
                        @foreach($dnsLogs as $log)
                            @php
                                $catLabel = $log->category === 'productive' ? 'produktif' : ($log->category === 'distraction' ? 'distraksi' : 'netral');
                            @endphp
                            <tr data-primary="{{ $log->is_primary ? '1' : '0' }}" class="hover:bg-[var(--card2)]">
                                <td class="px-2.5 py-2 font-mono-data text-[11px] text-[var(--muted)] whitespace-nowrap">{{ $log->last_seen_at?->format('H:i') ?? '-' }}</td>
                                <td class="px-2.5 py-2 font-mono-data text-[var(--ink)] break-all">{{ $log->domain }}</td>
                                <td class="px-2 py-2 font-mono-data text-[11px] text-right text-[var(--muted)] whitespace-nowrap">{{ $log->hit_count }}x</td>
                                <td class="px-2.5 py-2 text-right whitespace-nowrap">
                                    <span class="pill {{ $log->category === 'productive' ? 'pill-teal' : ($log->category === 'distraction' ? 'pill-crimson' : 'pill-slate') }}">
                                        {{ $catLabel }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <script>
                window.filterDnsScope = function (scope) {
                    const rows = document.querySelectorAll('#dns-table-body tr');
                    let shown = 0;
                    rows.forEach(function (tr) {
                        const show = scope === 'all' || tr.dataset.primary === '1';
                        tr.style.display = show ? '' : 'none';
                        if (show) shown++;
                    });
                    const pBtn = document.getElementById('dns-tab-primary');
                    const aBtn = document.getElementById('dns-tab-all');
                    if (pBtn && aBtn) {
                        pBtn.className = scope === 'primary' ? 'px-2.5 py-1 rounded-md bg-[var(--navy-d)] text-[#F3EDE2] border border-[var(--navy-d)]' : 'px-2.5 py-1 rounded-md text-[var(--muted)]';
                        aBtn.className = scope === 'all' ? 'px-2.5 py-1 rounded-md bg-[var(--navy-d)] text-[#F3EDE2] border border-[var(--navy-d)]' : 'px-2.5 py-1 rounded-md text-[var(--muted)]';
                    }
                    const note = document.getElementById('dns-visible-note');
                    if (note) note.textContent = shown + ' situs ditampilkan';
                };
                window.filterDnsScope('primary');
            </script>
        @endif
    </div>
</details>
@endsection
