@extends('layouts.app')
@section('title', 'Aturan Jam Lab — MonSI')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Aturan Jam Wajib Lab</h1>
    <p class="text-xs text-[#526575] mt-0.5">Jam buka dan tutup lab bersifat fleksibel; sistem menghitung seluruh durasi terhubung pada hari wajib.</p>
</div>

<div class="sheet p-6 max-w-2xl">
    <form method="POST" action="{{ route('admin.rules.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-medium mb-1">Nama profil aturan</label>
            <input name="name" type="text" value="{{ old('name', $rule->name) }}" required class="field">
        </div>

        <div>
            <label class="block text-xs font-medium mb-2">Hari wajib ke lab</label>
            @php
                $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
                $selectedDays = old('active_days', $rule->active_days ?? [1,2,3,4,5]);
            @endphp
            <div class="flex flex-wrap gap-2">
                @foreach($days as $num => $label)
                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#DCE3EA] text-xs cursor-pointer bg-[#F5F7F9]">
                        <input type="checkbox" name="active_days[]" value="{{ $num }}" @checked(in_array($num, $selectedDays))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div>
                <label class="block text-xs font-medium mb-1">Target hadir/hari (menit)</label>
                <input name="min_presence_minutes" type="number" value="{{ old('min_presence_minutes', $rule->min_presence_minutes) }}" required class="field font-mono-data">
                <div class="text-[11px] text-[#526575] mt-0.5">360 = 6 jam di lab</div>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Target aktif/hari (menit)</label>
                <input name="min_active_minutes" type="number" value="{{ old('min_active_minutes', $rule->min_active_minutes) }}" required class="field font-mono-data">
                <div class="text-[11px] text-[#526575] mt-0.5">180 = 3 jam aktif</div>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Target mingguan (menit)</label>
                <input name="min_weekly_minutes" type="number" value="{{ old('min_weekly_minutes', $rule->min_weekly_minutes) }}" required class="field font-mono-data">
                <div class="text-[11px] text-[#526575] mt-0.5">1800 = 30 jam/minggu</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div>
                <label class="block text-xs font-medium mb-1">Idle timeout (menit)</label>
                <input name="idle_timeout_minutes" type="number" value="{{ old('idle_timeout_minutes', $rule->idle_timeout_minutes) }}" required class="field font-mono-data">
                <div class="text-[11px] text-[#526575] mt-0.5">Longgar agar aman saat running code</div>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Maks perangkat/NIM</label>
                <input name="max_devices_per_student" type="number" value="{{ old('max_devices_per_student', $rule->max_devices_per_student) }}" required class="field font-mono-data">
                <div class="text-[11px] text-[#526575] mt-0.5">Default 2 (laptop + HP)</div>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Alert absen (hari)</label>
                <input name="absent_alert_days" type="number" value="{{ old('absent_alert_days', $rule->absent_alert_days) }}" required class="field font-mono-data">
                <div class="text-[11px] text-[#526575] mt-0.5">Notifikasi otomatis ke dosen</div>
            </div>
        </div>

        <label class="flex items-center gap-2 text-xs text-[#13222E] pt-1">
            <input type="checkbox" name="block_distractions" value="1" @checked(old('block_distractions', $rule->block_distractions))>
            <span>Tandai domain distraksi untuk diblokir di AdGuard Home pada hari wajib lab</span>
        </label>

        <div class="pt-2">
            <button type="submit" class="btn-primary">Simpan & Perbarui FreeRADIUS</button>
        </div>
    </form>
</div>
@endsection
