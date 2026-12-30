@extends('layouts.app')
@section('title', $student->user->name . ' | Detail Bimbingan')

@section('content')
@php
    $backUrl = $backUrl ?? route('dosen.dashboard');
    $backLabel = $backLabel ?? 'Kembali ke daftar bimbingan';
    $studentShowUrl = $studentShowUrl ?? route('dosen.students.show', $student);
    $progressActionUrl = $progressActionUrl ?? route('dosen.students.progress', $student);
    $canAddNote = $canAddNote ?? true;
@endphp
<section class="sheet-focal p-5 sm:p-6 mb-5">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3 no-print">
        <a href="{{ $backUrl }}" class="text-xs font-semibold text-[#D4ED57] hover:underline">{{ $backLabel }}</a>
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
            <span class="text-xs font-mono-data font-semibold px-3 py-1 rounded-full bg-white/12 text-white">{{ $student->academicStatusLabel() }}</span>
            <span class="text-xs font-mono-data font-bold px-3 py-1 rounded-full {{ $student->wifi_active ? 'bg-[#D4ED57] text-[#111827]' : 'bg-[#FDA4AF]/20 text-[#FDA4AF]' }}">
                Wi-Fi {{ $student->wifi_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
    </div>

    @if($student->thesis_title)
        <p class="text-sm text-[#DCE8AD] mt-3 pt-3 border-t border-white/15 leading-relaxed">{{ $student->thesis_title }}</p>
    @endif
</section>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-5 items-start">
    <div class="lg:col-span-7">
        @include('partials.attendance_line_chart', ['lineChart' => $lineChart])
    </div>

    <div class="lg:col-span-5 space-y-5">
        <section class="sheet p-4">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-[#122026]">
                        Aktivitas Domain ({{ $dnsDate->isToday() ? 'Hari Ini' : $dnsDate->translatedFormat('d M Y') }})
                    </h2>
                    @if($dnsLogs->isNotEmpty())
                        <span class="pill pill-slate">{{ $dnsLogs->count() }}</span>
                    @endif
                </div>
                <form method="GET" action="{{ $studentShowUrl }}" class="flex items-center gap-1.5 no-print">
                    <input type="hidden" name="range" value="{{ request('range', 'month') }}">
                    <input type="date" name="dns_date" aria-label="Pilih tanggal aktivitas domain"
                        value="{{ $dnsDate->toDateString() }}" max="{{ today()->toDateString() }}"
                        onchange="this.form.submit()"
                        class="px-2 py-1 rounded-lg border border-[#C9CFC6] text-[11px] font-mono-data bg-white text-[#122026]">
                    @if(! $dnsDate->isToday())
                        <a href="{{ $studentShowUrl }}?range={{ urlencode(request('range', 'month')) }}" class="btn-secondary text-[11px] py-1 px-2 min-h-[28px]">Hari ini</a>
                    @endif
                </form>
            </div>
            @if($dnsLogs->isEmpty())
                <p class="text-xs text-[#4B5E63]">Belum ada aktivitas domain tercatat pada tanggal ini.</p>
            @else
                <div class="flex items-center justify-between gap-2 mb-2.5 no-print">
                    <div class="inline-flex rounded-lg border border-[#C9CFC6] bg-[#F3F4F0] p-0.5 text-[11px] font-semibold">
                        <button type="button" id="dns-tab-primary" onclick="filterDnsScope('primary')" class="px-2.5 py-1 rounded-md bg-[#D4ED57] text-[#111827] border border-[#2A2B22]">Utama</button>
                        <button type="button" id="dns-tab-all" onclick="filterDnsScope('all')" class="px-2.5 py-1 rounded-md text-[#4B5563]">Semua ({{ $dnsLogs->count() }})</button>
                    </div>
                    <span id="dns-visible-note" class="text-[11px] text-[#4B5E63]"></span>
                </div>
                <div class="max-h-72 overflow-y-auto rounded-lg border border-[#DCE1DC]">
                    <table class="w-full text-left text-xs">
                        <thead class="sticky top-0 bg-[#F3F4F0] text-[#4B5E63] border-b border-[#DCE1DC]">
                            <tr>
                                <th class="px-2.5 py-2 font-semibold w-14">Jam</th>
                                <th class="px-2.5 py-2 font-semibold">Domain</th>
                                <th class="px-2 py-2 font-semibold text-right w-12">Akses</th>
                                <th class="px-2.5 py-2 font-semibold text-right w-20">Kategori</th>
                            </tr>
                        </thead>
                        <tbody id="dns-table-body" class="divide-y divide-[#DCE1DC] bg-white">
                            @foreach($dnsLogs as $log)
                                @php
                                    $catLabel = $log->category === 'productive' ? 'produktif' : ($log->category === 'distraction' ? 'distraksi' : 'netral');
                                @endphp
                                <tr data-primary="{{ $log->is_primary ? '1' : '0' }}" class="hover:bg-[#F6F7F4]">
                                    <td class="px-2.5 py-2 font-mono-data text-[11px] text-[#4B5E63] whitespace-nowrap">{{ $log->last_seen_at?->format('H:i') ?? '-' }}</td>
                                    <td class="px-2.5 py-2 font-mono-data text-[#122026] break-all">{{ $log->domain }}</td>
                                    <td class="px-2 py-2 font-mono-data text-[11px] text-right text-[#4B5E63] whitespace-nowrap">{{ $log->hit_count }}x</td>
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
                            pBtn.className = scope === 'primary' ? 'px-2.5 py-1 rounded-md bg-[#D4ED57] text-[#111827] border border-[#2A2B22]' : 'px-2.5 py-1 rounded-md text-[#4B5563]';
                            aBtn.className = scope === 'all' ? 'px-2.5 py-1 rounded-md bg-[#D4ED57] text-[#111827] border border-[#2A2B22]' : 'px-2.5 py-1 rounded-md text-[#4B5563]';
                        }
                        const note = document.getElementById('dns-visible-note');
                        if (note) note.textContent = shown + ' situs ditampilkan';
                    };
                    window.filterDnsScope('primary');
                </script>
            @endif
        </section>

        @if($leaves->isNotEmpty())
            <section class="sheet-inset p-4">
                <h2 class="text-sm font-semibold text-[#122026] mb-2.5">Riwayat Izin</h2>
                <div class="space-y-2 text-xs">
                    @foreach($leaves->take(4) as $lv)
                        <div class="p-2.5 rounded-lg bg-white border border-[#DCE1DC]">
                            <div class="flex justify-between gap-2">
                                <span class="font-semibold text-[#122026]">{{ $lv->date->format('d M Y') }}</span>
                                <span class="pill {{ $lv->status === 'approved' ? 'pill-teal' : ($lv->status === 'pending' ? 'pill-amber' : 'pill-crimson') }}">{{ $lv->status }}</span>
                            </div>
                            <p class="text-[#4B5E63] mt-1">{{ $lv->reason }}</p>
                            @if($lv->attachment_path)
                                <a href="{{ route('leaves.attachment', $lv) }}" target="_blank" rel="noopener" class="inline-block mt-1.5 text-[11px] font-semibold text-[#5A6A18] hover:underline">Lihat foto / surat bukti</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

<div class="mb-6">
    @include('partials.thesis_progress', ['progress' => $progress, 'actionUrl' => $progressActionUrl])
</div>

<section>
    <h2 class="text-base font-bold text-[#122026] mb-3">Riwayat Kehadiran &amp; Logbook (14 Hari Terakhir)</h2>

    @if($attendances->isEmpty())
        <div class="sheet p-6 text-sm text-[#4B5E63]">Belum ada riwayat kehadiran tercatat.</div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($attendances as $att)
                <div class="sheet p-4 flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-[#DCE1DC]">
                            <div>
                                <span class="font-bold text-sm text-[#122026]">{{ $att->date->translatedFormat('l, d M Y') }}</span>
                                @if($att->first_login_at)
                                    <span class="text-xs text-[#4B5E63] font-mono-data ml-1.5">{{ $att->first_login_at->format('H:i') }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono-data text-xs font-bold text-[#122026]">{{ $att->formattedPresence() }}</span>
                                <span class="pill {{ $att->focus_score >= 80 ? 'pill-teal' : ($att->focus_score >= 60 ? 'pill-amber' : 'pill-crimson') }}">Fokus {{ $att->focus_score }}%</span>
                            </div>
                        </div>

                        <div class="mt-3 space-y-2 text-xs">
                            <div>
                                <span class="text-[#4B5E63]">Target:</span>
                                <span class="text-[#122026] font-medium">{{ $att->daily_goal ?: 'Tidak diisi' }}</span>
                            </div>
                            <div>
                                <span class="text-[#4B5E63]">Catatan progres:</span>
                                <p class="text-[#122026] mt-0.5 leading-relaxed">{{ $att->logbook_summary ?: 'Mahasiswa belum mengisi catatan progres hari ini.' }}</p>
                            </div>
                            <div class="flex flex-wrap gap-3">
                                @if($att->evidence_link)
                                    <a href="{{ $att->evidence_link }}" target="_blank" rel="noopener" class="text-[#5A6A18] font-semibold hover:underline">Buka tautan bukti</a>
                                @endif
                                @if($att->evidence_path)
                                    <a href="{{ asset('storage/'.$att->evidence_path) }}" target="_blank" rel="noopener" class="text-[#5A6A18] font-semibold hover:underline">Lihat lampiran bukti</a>
                                @endif
                            </div>
                        </div>

                        @if($att->notes->isNotEmpty())
                            <div class="mt-3 pt-2.5 border-t border-[#C9CFC6] space-y-1.5">
                                @foreach($att->notes as $n)
                                    <div class="p-2.5 rounded-lg bg-[#DCE8AD] border border-[#2A2B22]/30 text-xs">
                                        <div class="font-bold text-[#111827]">{{ $n->supervisor->user->name }}</div>
                                        <p class="text-[#2A2B22] mt-0.5">{{ $n->note }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if($canAddNote)
                        <form method="POST" action="{{ route('dosen.attendances.note', $att) }}" class="pt-3 border-t border-[#DCE1DC] flex gap-2 no-print">
                            @csrf
                            <input name="note" type="text" required aria-label="Masukan bimbingan" class="field text-xs py-1.5" placeholder="Tulis arahan bimbingan...">
                            <button type="submit" class="btn-secondary text-xs shrink-0">Kirim</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
