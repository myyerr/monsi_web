@extends('layouts.app')
@section('title', 'Dosen Pembimbing — MonSI Admin')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Dosen Pembimbing</h1>
    <p class="text-xs text-[#526575] mt-0.5">Kelola akun dosen untuk web dan APK Android. Dosen yang aktif otomatis muncul di pilihan pembimbing saat pendaftaran mahasiswa.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 sheet overflow-hidden">
        <div class="px-4 py-3.5 border-b border-[#DCE3EA]">
            <h2 class="text-sm font-semibold text-[#13222E]">Daftar Dosen ({{ $supervisors->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F5F7F9] text-[#526575] border-b border-[#DCE3EA]">
                    <tr>
                        <th class="px-4 py-2.5 font-semibold">Dosen</th>
                        <th class="px-4 py-2.5 font-semibold text-right">Bimbingan</th>
                        <th class="px-4 py-2.5 font-semibold">Status</th>
                        <th class="px-4 py-2.5 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE3EA]">
                    @forelse($supervisors as $sup)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#13222E]">{{ $sup->user->name }}</div>
                                <div class="font-mono-data text-[11px] text-[#526575]">{{ $sup->user->email }}</div>
                                <div class="text-[11px] text-[#526575]">
                                    {{ $sup->nidn ? 'NIDN '.$sup->nidn : 'NIDN -' }} &bull; {{ $sup->department ?: 'Sistem Informasi' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-right font-mono-data font-semibold text-[#13222E]">
                                {{ $sup->students_count }} mhs
                            </td>
                            <td class="px-4 py-3">
                                <span class="pill {{ $sup->user->is_active ? 'pill-teal' : 'pill-crimson' }}">
                                    {{ $sup->user->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1.5">
                                    <form method="POST" action="{{ route('admin.supervisors.toggle', $sup) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary text-xs py-1 px-2">
                                            {{ $sup->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.supervisors.reset-password', $sup) }}" onsubmit="return confirm('Reset password {{ $sup->user->name }}?')">
                                        @csrf
                                        <button type="submit" class="btn-secondary text-xs py-1 px-2">Reset Password</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.supervisors.destroy', $sup) }}" onsubmit="return confirm('Hapus permanen akun dosen {{ $sup->user->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs py-1 px-2 rounded-lg border border-[#FDA4AF] text-[#BE123C] hover:bg-[#FFE4E6]">Hapus</button>
                                    </form>
                                </div>
                                <details class="mt-2">
                                    <summary class="text-[11px] font-medium text-[#0F766E] cursor-pointer">Edit data</summary>
                                    <form method="POST" action="{{ route('admin.supervisors.update', $sup) }}" class="mt-2 p-2.5 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] space-y-2 min-w-[220px]">
                                        @csrf
                                        @method('PUT')
                                        <input name="name" type="text" value="{{ $sup->user->name }}" required class="field text-xs py-1" placeholder="Nama lengkap">
                                        <input name="email" type="email" value="{{ $sup->user->email }}" required class="field text-xs py-1" placeholder="Email">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <input name="nidn" type="text" value="{{ $sup->nidn }}" class="field text-xs py-1 font-mono-data" placeholder="NIDN">
                                            <input name="phone" type="text" value="{{ $sup->phone }}" class="field text-xs py-1 font-mono-data" placeholder="No. HP">
                                        </div>
                                        <select name="department" required class="field text-xs py-1">
                                            @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                                                <option value="{{ $prodi }}" @selected($sup->department === $prodi)>{{ $prodi }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn-primary text-xs py-1 w-full">Simpan Perubahan</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-[#526575]">Belum ada dosen terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="sheet p-5 h-fit">
        <h2 class="text-sm font-semibold text-[#13222E] mb-3">Tambah Akun Dosen</h2>
        <form method="POST" action="{{ route('admin.supervisors.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium mb-1">Nama lengkap &amp; gelar</label>
                <input name="name" type="text" required class="field" placeholder="Dr. Ahmad Fauzi, M.Kom.">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Email login</label>
                <input name="email" type="email" required class="field" placeholder="ahmad@kampus.ac.id">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-medium mb-1">NIDN (opsional)</label>
                    <input name="nidn" type="text" class="field font-mono-data">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">No. HP (opsional)</label>
                    <input name="phone" type="text" class="field font-mono-data">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Program studi</label>
                <select name="department" required class="field">
                    @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                        <option value="{{ $prodi }}" @selected(old('department') === $prodi)>{{ $prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Password awal</label>
                <input name="password" type="text" required minlength="6" class="field font-mono-data" placeholder="Min 6 karakter">
            </div>
            <button type="submit" class="btn-primary w-full">Simpan Akun Dosen</button>
        </form>
    </div>
</div>
@endsection
