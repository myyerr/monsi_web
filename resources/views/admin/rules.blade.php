@extends('layouts.app')
@section('title', 'Aturan Jam Lab | MonSI')

@section('content')
@php
    $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    $selectedDays = old('active_days', $rule->active_days ?? [1,2,3,4,5]);
    $activeDayNames = collect($selectedDays)->map(fn ($d) => $days[(int) $d] ?? null)->filter()->join(', ');
@endphp

<div class="mb-5">
    <h1 class="text-xl font-bold text-[var(--ink)]">Aturan Jam Wajib Lab</h1>
    <p class="text-xs text-[var(--muted)] mt-0.5">Jam buka dan tutup lab bersifat fleksibel; sistem menghitung seluruh durasi terhubung pada hari wajib.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <div class="lg:col-span-8 sheet p-6">
        <form method="POST" action="{{ route('admin.rules.update') }}" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="rule-name" class="block text-xs font-semibold text-[var(--ink)] mb-1">Nama profil aturan</label>
                <input id="rule-name" name="name" type="text" value="{{ old('name', $rule->name) }}" required class="field">
            </div>

            <div>
                <div class="text-xs font-semibold text-[var(--ink)] mb-2">Hari wajib ke lab</div>
                <div class="flex flex-wrap gap-2">
                    @foreach($days as $num => $label)
                        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg border border-[var(--line)] text-xs bg-[var(--card2)] hover:bg-[var(--card2)]">
                            <input type="checkbox" name="active_days[]" value="{{ $num }}" @checked(in_array($num, $selectedDays))>
                            <span class="font-medium text-[var(--ink)]">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="min-presence" class="block text-xs font-semibold text-[var(--ink)] mb-1">Target hadir/hari (jam)</label>
                    <input id="min-presence" name="min_presence_hours" type="number" step="0.5" min="0.5" max="16" value="{{ old('min_presence_hours', round($rule->min_presence_minutes / 60, 2)) }}" required class="field font-mono-data">
                    <div class="text-[11px] text-[var(--muted)] mt-1">Default 6 jam di lab per hari</div>
                </div>
                <div>
                    <label for="min-active" class="block text-xs font-semibold text-[var(--ink)] mb-1">Target aktif/hari (jam)</label>
                    <input id="min-active" name="min_active_hours" type="number" step="0.5" min="0.5" max="16" value="{{ old('min_active_hours', round($rule->min_active_minutes / 60, 2)) }}" required class="field font-mono-data">
                    <div class="text-[11px] text-[var(--muted)] mt-1">Default 3 jam kerja aktif</div>
                </div>
                <div>
                    <label for="min-weekly" class="block text-xs font-semibold text-[var(--ink)] mb-1">Target mingguan (jam)</label>
                    <input id="min-weekly" name="min_weekly_hours" type="number" step="1" min="1" max="80" value="{{ old('min_weekly_hours', round($rule->min_weekly_minutes / 60, 1)) }}" required class="field font-mono-data">
                    <div class="text-[11px] text-[var(--muted)] mt-1">Default 30 jam/minggu</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="idle-timeout" class="block text-xs font-semibold text-[var(--ink)] mb-1">Idle timeout (jam)</label>
                    <input id="idle-timeout" name="idle_timeout_hours" type="number" step="0.5" min="0.5" max="4" value="{{ old('idle_timeout_hours', round($rule->idle_timeout_minutes / 60, 2)) }}" required class="field font-mono-data">
                    <div class="text-[11px] text-[var(--muted)] mt-1">Default 1 jam (aman saat running code)</div>
                </div>
                <div>
                    <label for="max-dev" class="block text-xs font-semibold text-[var(--ink)] mb-1">Maks perangkat/NIM</label>
                    <input id="max-dev" name="max_devices_per_student" type="number" value="{{ old('max_devices_per_student', $rule->max_devices_per_student) }}" required class="field font-mono-data">
                    <div class="text-[11px] text-[var(--muted)] mt-1">Default 2 (laptop + HP)</div>
                </div>
                <div>
                    <label for="absent-alert" class="block text-xs font-semibold text-[var(--ink)] mb-1">Alert absen (hari)</label>
                    <input id="absent-alert" name="absent_alert_days" type="number" value="{{ old('absent_alert_days', $rule->absent_alert_days) }}" required class="field font-mono-data">
                    <div class="text-[11px] text-[var(--muted)] mt-1">Notifikasi otomatis ke dosen</div>
                </div>
            </div>

            <label class="flex items-start gap-2.5 p-3.5 rounded-lg bg-[var(--card2)] border border-[var(--line)] text-xs text-[var(--ink)]">
                <input type="checkbox" name="block_distractions" value="1" class="mt-0.5" @checked(old('block_distractions', $rule->block_distractions))>
                <span>Tandai domain distraksi untuk diblokir di AdGuard Home pada hari wajib lab</span>
            </label>

            <div class="pt-1 flex justify-end">
                <button type="submit" class="btn-primary">Simpan &amp; Perbarui FreeRADIUS</button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-4 space-y-4">
        <section class="sheet-focal p-5 text-xs space-y-3">
            <div class="font-tech text-[10px] uppercase text-[#EFB03C]">KONFIGURASI AKTIF</div>
            <h2 class="text-sm font-bold text-white">Ringkasan Aturan Aktif</h2>
            <div class="space-y-2 pt-2 border-t border-white/15">
                <div class="flex justify-between gap-2">
                    <span class="text-[#D1D5DB]">Hari wajib</span>
                    <span class="font-semibold text-white text-right">{{ $activeDayNames ?: '-' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-[#D1D5DB]">Target hadir</span>
                    <span class="font-mono-data font-semibold text-[#EFB03C]">{{ round($rule->min_presence_minutes / 60, 1) }} jam/hari</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-[#D1D5DB]">Target aktif</span>
                    <span class="font-mono-data font-semibold text-white">{{ round($rule->min_active_minutes / 60, 1) }} jam/hari</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-[#D1D5DB]">Target mingguan</span>
                    <span class="font-mono-data font-semibold text-white">{{ round($rule->min_weekly_minutes / 60, 1) }} jam/minggu</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-[#D1D5DB]">Idle timeout</span>
                    <span class="font-mono-data font-semibold text-white">{{ round($rule->idle_timeout_minutes / 60, 2) }} jam</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-[#D1D5DB]">Batas perangkat</span>
                    <span class="font-mono-data font-semibold text-white">{{ $rule->max_devices_per_student }} perangkat/NIM</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-[#D1D5DB]">Mode blokir distraksi</span>
                    <span class="font-semibold {{ $rule->block_distractions ? 'text-[#EFB03C]' : 'text-[#9CA3AF]' }}">{{ $rule->block_distractions ? 'Aktif' : 'Pantau saja' }}</span>
                </div>
            </div>
        </section>

        <section class="sheet-inset p-4 text-xs text-[var(--ink)] space-y-2">
            <div class="font-bold text-[var(--ink)]">Sinkronisasi Otomatis</div>
            <p class="leading-relaxed">Saat tombol simpan ditekan, nilai <code class="font-mono-data font-semibold text-[var(--ink)]">Idle-Timeout</code> langsung diperbarui di tabel <code class="font-mono-data font-semibold text-[var(--ink)]">radreply</code> untuk semua mahasiswa aktif.</p>
            <div class="pt-2 border-t border-[var(--line)] flex items-center justify-between">
                <span>Pratinjau halaman login Wi-Fi:</span>
                <a href="{{ route('portal.show') }}" class="font-bold text-[var(--ink)] underline">Buka Portal</a>
            </div>
        </section>
    </div>
</div>
@endsection
