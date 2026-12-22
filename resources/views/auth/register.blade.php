@extends('layouts.app')
@section('title', 'Daftar Mahasiswa — MonSI')

@section('content')
<div class="w-full max-w-lg">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#13222E]">Pendaftaran Mahasiswa Skripsi</h1>
        <p class="text-xs text-[#526575] mt-1">Akun Wi-Fi lab akan aktif setelah disetujui Admin Lab atau Dosen Pembimbing.</p>
    </div>

    <div class="sheet p-6">
        @if($errors->any())
            <div class="mb-4 px-3 py-2.5 rounded-lg bg-[#FFE4E6] text-xs text-[#BE123C]">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register.post') }}" class="space-y-3.5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-medium mb-1">Nama lengkap</label>
                    <input name="name" type="text" value="{{ old('name') }}" required class="field">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">NIM</label>
                    <input name="nim" type="text" value="{{ old('nim') }}" required class="field font-mono-data" placeholder="20220010">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-medium mb-1">Email</label>
                    <input name="email" type="email" value="{{ old('email') }}" required class="field">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Angkatan</label>
                    <input name="angkatan" type="number" value="{{ old('angkatan', 2022) }}" required class="field font-mono-data">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-medium mb-1">Program studi</label>
                    <select name="prodi" required class="field">
                        @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                            <option value="{{ $prodi }}" @selected(old('prodi') === $prodi)>{{ $prodi }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Dosen pembimbing</label>
                    <select name="supervisor_id" required class="field">
                        <option value="">Pilih dosen pembimbing</option>
                        @foreach($supervisors as $sup)
                            <option value="{{ $sup->id }}" @selected(old('supervisor_id') == $sup->id)>{{ $sup->user->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium mb-1">Judul sementara skripsi (opsional)</label>
                <input name="thesis_title" type="text" value="{{ old('thesis_title') }}" class="field">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label class="block text-xs font-medium mb-1">Password</label>
                    <input name="password" type="password" required class="field" placeholder="Minimal 6 karakter">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Konfirmasi password</label>
                    <input name="password_confirmation" type="password" required class="field">
                </div>
            </div>

            <button type="submit" class="btn-primary w-full mt-2">Kirim pendaftaran</button>
        </form>

        <div class="mt-4 pt-4 border-t border-[#DCE3EA] text-xs text-center">
            Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-[#0F766E] hover:underline">Masuk di sini</a>
        </div>
    </div>
</div>
@endsection
