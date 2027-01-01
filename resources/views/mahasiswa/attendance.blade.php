@extends('layouts.app')
@section('title', 'Kalender & Izin | MonSI')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl font-bold text-[var(--ink)]">Kalender Kehadiran &amp; Izin</h1>
        <p class="text-xs text-[var(--muted)] mt-0.5">Target harian lab: {{ intdiv($rule->min_presence_minutes, 60) }} jam &bull; Riwayat kehadiran otomatis dari Wi-Fi lab.</p>
    </div>
    <button type="button" onclick="document.getElementById('add-leave-modal').showModal()" class="btn-primary text-xs sm:text-sm shrink-0">
        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Ajukan Izin / Sakit
    </button>
</div>

<div class="space-y-5 mb-5">
    @include('partials.attendance_line_chart', ['lineChart' => $lineChart])
    @include('partials.attendance_calendar', ['calendar' => $calendar])
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <section class="lg:col-span-8 sheet overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[var(--line)]">
            <h2 class="text-sm font-semibold text-[var(--ink)]">Riwayat Kehadiran &amp; Catatan Dosen (14 Hari Terakhir)</h2>
        </div>
        <div class="divide-y divide-[var(--line2)]">
            @forelse($history as $row)
                <div class="p-4 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold text-[var(--ink)]">{{ $row->date->translatedFormat('l, d M Y') }}</span>
                            @if($row->first_login_at)
                                <span class="font-mono-data text-[11px] text-[var(--muted)] ml-1.5">{{ $row->first_login_at->format('H:i') }}–{{ $row->last_activity_at?->format('H:i') ?? '...' }}</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono-data font-semibold text-[var(--ink)]">{{ $row->formattedPresence() }}</span>
                            <span class="pill {{ $row->status === 'hadir_penuh' ? 'pill-teal' : ($row->status === 'kurang_jam' ? 'pill-amber' : ($row->status === 'tidak_hadir' ? 'pill-crimson' : 'pill-slate')) }}">
                                {{ str_replace('_', ' ', $row->status) }}
                            </span>
                        </div>
                    </div>
                    @if($row->logbook_summary)
                        <p class="text-[var(--muted)] mt-1.5 leading-relaxed">{{ $row->logbook_summary }}</p>
                    @endif
                    @foreach($row->notes as $n)
                        <div class="mt-2 p-2.5 rounded-lg bg-[var(--saffron-soft)] border border-[var(--line)] text-[var(--ink)]">
                            <span class="font-bold text-[var(--ink)]">{{ $n->supervisor->user->name }}:</span> {{ $n->note }}
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="p-6 text-xs text-[var(--muted)]">Belum ada riwayat kehadiran tercatat.</div>
            @endforelse
        </div>
    </section>

    <section class="lg:col-span-4 sheet p-5">
        <h2 class="text-sm font-semibold text-[var(--ink)] mb-3">Riwayat Pengajuan Izin</h2>
        @forelse($leaves as $lv)
            <div class="py-2.5 border-b border-[var(--line)] last:border-0 text-xs">
                <div class="flex justify-between gap-2">
                    <span class="font-semibold text-[var(--ink)]">{{ $lv->date->format('d M Y') }} ({{ str_replace('_', ' ', $lv->type) }})</span>
                    <span class="pill {{ $lv->status === 'approved' ? 'pill-teal' : ($lv->status === 'pending' ? 'pill-amber' : 'pill-crimson') }}">{{ $lv->status }}</span>
                </div>
                <p class="text-[var(--muted)] mt-1">{{ $lv->reason }}</p>
                @if($lv->attachment_path)
                    <a href="{{ route('leaves.attachment', $lv) }}" target="_blank" rel="noopener" class="inline-block mt-1.5 text-[11px] font-semibold text-[var(--saffron-ink)] hover:underline">Lihat foto / surat bukti</a>
                @endif
            </div>
        @empty
            <p class="text-xs text-[var(--muted)]">Belum ada pengajuan izin.</p>
        @endforelse
    </section>
</div>

<dialog id="add-leave-modal" class="rounded-lg p-0 border border-[var(--line)] shadow-xl w-full max-w-md m-auto">
    <div class="p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-[var(--ink)]">Ajukan Izin / Sakit</h2>
            <button type="button" aria-label="Tutup dialog" onclick="this.closest('dialog').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
        </div>
        <form method="POST" action="{{ route('mahasiswa.leaves.store') }}" enctype="multipart/form-data" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="lv-date" class="block text-xs font-semibold mb-1">Tanggal</label>
                    <input id="lv-date" name="date" type="date" value="{{ today()->toDateString() }}" required class="field">
                </div>
                <div>
                    <label for="lv-type" class="block text-xs font-semibold mb-1">Jenis</label>
                    <select id="lv-type" name="type" class="field">
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="bimbingan_luar">Bimbingan luar</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="lv-reason" class="block text-xs font-semibold mb-1">Alasan</label>
                <textarea id="lv-reason" name="reason" rows="3" required class="field" placeholder="Jelaskan alasan singkat..."></textarea>
            </div>
            <div>
                <label for="lv-file" class="block text-xs font-semibold mb-1">Foto / surat bukti (wajib)</label>
                <input id="lv-file" name="attachment" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="field text-xs">
                <p class="text-[11px] text-[var(--muted)] mt-1">Wajib lampirkan surat dokter atau foto bukti kegiatan (JPG/PNG/WEBP/PDF, maks 4 MB).</p>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="btn-secondary text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Kirim Pengajuan Izin</button>
            </div>
        </form>
    </div>
</dialog>
@endsection
