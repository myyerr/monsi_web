@extends('layouts.app')
@section('title', 'Mahasiswa & Akses Wi-Fi — MonSI')

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-bold text-[#13222E]">Mahasiswa &amp; Akun Wi-Fi Lab</h1>
    <p class="text-xs text-[#526575] mt-0.5">Urutan otomatis: Menunggu &rarr; Aktif &rarr; Cuti &rarr; Lulus &rarr; Nonaktif. Perubahan Wi-Fi langsung sinkron ke FreeRADIUS.</p>
</div>

<form method="GET" action="{{ route('admin.students') }}" class="sheet p-3.5 mb-5 flex flex-wrap items-end gap-2.5 text-xs">
    <div class="flex-1 min-w-[180px]">
        <label class="block text-[11px] font-medium text-[#526575] mb-1">Cari nama / NIM / email</label>
        <input name="q" type="text" value="{{ $search }}" class="field text-xs py-1.5" placeholder="Ketik nama atau NIM...">
    </div>
    <div>
        <label class="block text-[11px] font-medium text-[#526575] mb-1">Status</label>
        <select name="status" class="field text-xs py-1.5">
            <option value="">Semua status</option>
            <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
            <option value="cuti" @selected($statusFilter === 'cuti')>Cuti</option>
            <option value="lulus" @selected($statusFilter === 'lulus')>Lulus</option>
            <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
            <option value="pending" @selected($statusFilter === 'pending')>Menunggu persetujuan</option>
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-medium text-[#526575] mb-1">Program studi</label>
        <select name="prodi" class="field text-xs py-1.5">
            <option value="">Semua prodi</option>
            @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                <option value="{{ $prodi }}" @selected($prodiFilter === $prodi)>{{ $prodi }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn-primary text-xs py-1.5 px-3">Filter</button>
    @if($search !== '' || $statusFilter !== '' || $prodiFilter !== '')
        <a href="{{ route('admin.students') }}" class="btn-secondary text-xs py-1.5 px-3">Reset</a>
    @endif
</form>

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
                        <th class="px-4 py-2.5 font-semibold">Status &amp; Tahap</th>
                        <th class="px-4 py-2.5 font-semibold">Wi-Fi / MAC</th>
                        <th class="px-4 py-2.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE3EA]">
                    @forelse($students as $st)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#13222E]">{{ $st->user->name }}</div>
                                <div class="font-mono-data text-[11px] text-[#526575]">{{ $st->nim }} &bull; {{ $st->prodi }} ({{ $st->angkatan }})</div>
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
                                                {{ $st->wifi_active ? 'Matikan Wi-Fi' : 'Aktifkan Wi-Fi' }}
                                            </button>
                                        </form>
                                        @if(!empty($st->registered_macs))
                                            <form method="POST" action="{{ route('admin.students.reset-macs', $st) }}">
                                                @csrf
                                                <button type="submit" class="btn-secondary text-xs py-1 px-2">Reset MAC</button>
                                            </form>
                                        @endif
                                    @endif
                                    <form method="POST" action="{{ route('admin.students.destroy', $st) }}" onsubmit="return confirm('Hapus permanen akun {{ $st->user->name }} ({{ $st->nim }}) beserta seluruh riwayat kehadirannya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs py-1 px-2 rounded-lg border border-[#FDA4AF] text-[#BE123C] hover:bg-[#FFE4E6]">Hapus</button>
                                    </form>
                                </div>

                                <details class="mt-2">
                                    <summary class="text-[11px] font-medium text-[#0F766E] cursor-pointer">Edit data</summary>
                                    <form method="POST" action="{{ route('admin.students.update', $st) }}" class="mt-2 p-2.5 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] space-y-2 min-w-[230px]">
                                        @csrf
                                        @method('PUT')
                                        <input name="name" type="text" value="{{ $st->user->name }}" required class="field text-xs py-1" placeholder="Nama">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <input name="nim" type="text" value="{{ $st->nim }}" required class="field text-xs py-1 font-mono-data" placeholder="NIM">
                                            <input name="angkatan" type="number" value="{{ $st->angkatan }}" required class="field text-xs py-1 font-mono-data">
                                        </div>
                                        <input name="email" type="email" value="{{ $st->user->email }}" required class="field text-xs py-1" placeholder="Email">
                                        <select name="prodi" required class="field text-xs py-1">
                                            @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                                                <option value="{{ $prodi }}" @selected($st->prodi === $prodi)>{{ $prodi }}</option>
                                            @endforeach
                                        </select>
                                        <select name="supervisor_id" class="field text-xs py-1">
                                            @foreach($supervisors as $sup)
                                                <option value="{{ $sup->id }}" @selected($st->supervisors->contains('id', $sup->id))>{{ $sup->user->name }}</option>
                                            @endforeach
                                        </select>
                                        <input name="thesis_title" type="text" value="{{ $st->thesis_title }}" class="field text-xs py-1" placeholder="Judul skripsi">
                                        <input name="max_devices" type="number" value="{{ $st->max_devices }}" min="1" max="5" required class="field text-xs py-1 font-mono-data">
                                        <button type="submit" class="btn-primary text-xs py-1 w-full">Simpan Perubahan</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-[#526575]">Tidak ada mahasiswa yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="sheet p-5 h-fit">
        <h2 class="text-sm font-semibold text-[#13222E] mb-3">Tambah Mahasiswa &amp; Akun Wi-Fi</h2>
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
            <button type="submit" class="btn-primary w-full">Simpan &amp; Sinkronkan Wi-Fi</button>
        </form>
    </div>
</div>
@endsection
