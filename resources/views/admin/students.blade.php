@extends('layouts.app')
@section('title', 'Mahasiswa & Akses Wi-Fi — MonSI')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Mahasiswa & Akun Wi-Fi Lab</h1>
    <p class="text-xs text-[#526575] mt-0.5">Setiap perubahan akun langsung disinkronkan ke tabel `radcheck` dan `radreply` FreeRADIUS.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 sheet overflow-hidden">
        <div class="px-4 py-3.5 border-b border-[#DCE3EA]">
            <h2 class="text-sm font-semibold text-[#13222E]">Daftar Mahasiswa ({{ $students->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F5F7F9] text-[#526575] border-b border-[#DCE3EA]">
                    <tr>
                        <th class="px-4 py-2.5 font-semibold">Mahasiswa</th>
                        <th class="px-4 py-2.5 font-semibold">Tahap</th>
                        <th class="px-4 py-2.5 font-semibold">Wi-Fi / MAC</th>
                        <th class="px-4 py-2.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE3EA]">
                    @foreach($students as $st)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#13222E]">{{ $st->user->name }}</div>
                                <div class="font-mono-data text-[11px] text-[#526575]">{{ $st->nim }}</div>
                                <div class="text-[11px] text-[#526575]">{{ $st->supervisors->pluck('user.name')->join(', ') ?: 'Belum ada pembimbing' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="pill pill-slate">{{ $st->stageLabel() }}</span>
                                <form method="POST" action="{{ route('admin.students.academic-status', $st) }}" class="mt-1.5">
                                    @csrf
                                    <select name="academic_status" onchange="this.form.submit()" class="text-[11px] rounded border border-[#DCE3EA] bg-white px-1.5 py-0.5 text-[#13222E]">
                                        @foreach(\App\Models\Student::ACADEMIC_STATUSES as $k => $lbl)
                                            <option value="{{ $k }}" @selected(($st->academic_status ?? 'aktif') === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td class="px-4 py-3">
                                @if($st->approval_status === 'pending')
                                    <span class="pill pill-amber">Menunggu</span>
                                @elseif($st->wifi_active)
                                    <span class="pill pill-teal">Aktif (maks {{ $st->max_devices }})</span>
                                @else
                                    <span class="pill pill-crimson">Nonaktif</span>
                                @endif
                                @if(!empty($st->registered_macs))
                                    <div class="font-mono-data text-[10px] text-[#526575] mt-1">
                                        {{ count($st->registered_macs) }} MAC tercatat
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    @if($st->approval_status === 'pending')
                                        <form method="POST" action="{{ route('admin.students.approve', $st) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn-primary text-xs py-1 px-2">Setujui</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.students.toggle-wifi', $st) }}">
                                            @csrf
                                            <button type="submit" class="btn-secondary text-xs py-1 px-2">
                                                {{ $st->wifi_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        @if(!empty($st->registered_macs))
                                            <form method="POST" action="{{ route('admin.students.reset-macs', $st) }}">
                                                @csrf
                                                <button type="submit" class="btn-secondary text-xs py-1 px-2">Reset MAC</button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="sheet p-5 h-fit">
        <h2 class="text-sm font-semibold text-[#13222E] mb-3">Tambah Mahasiswa & Akun Wi-Fi</h2>
        <form method="POST" action="{{ route('admin.students.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium mb-1">Nama lengkap</label>
                <input name="name" type="text" required class="field">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-medium mb-1">NIM</label>
                    <input name="nim" type="text" required class="field font-mono-data">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Angkatan</label>
                    <input name="angkatan" type="number" value="2022" required class="field font-mono-data">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Email</label>
                <input name="email" type="email" required class="field">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Program studi</label>
                <select name="prodi" required class="field">
                    @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                        <option value="{{ $prodi }}">{{ $prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Dosen pembimbing</label>
                <select name="supervisor_id" required class="field">
                    @foreach($supervisors as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Judul skripsi (opsional)</label>
                <input name="thesis_title" type="text" class="field">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-medium mb-1">Password awal Wi-Fi</label>
                    <input name="wifi_password" type="text" required class="field font-mono-data" placeholder="Min 6 huruf">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Maks perangkat</label>
                    <input name="max_devices" type="number" value="2" min="1" max="5" required class="field font-mono-data">
                </div>
            </div>
            <button type="submit" class="btn-primary w-full">Simpan & Sinkronkan Wi-Fi</button>
        </form>
    </div>
</div>
@endsection
