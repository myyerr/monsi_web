@extends('layouts.app')
@section('title', 'Masuk — MonSI')

@section('content')
<div class="w-full max-w-md">
    <div class="mb-6 flex flex-col items-center text-center">
        <img src="/images/monsi-logo.png" alt="MonSI" style="width:56px;height:56px;" class="block object-contain mb-2.5">
        <h1 class="text-xl font-bold text-[#13222E] leading-tight">MonSI</h1>
        <p class="text-xs text-[#526575] mt-0.5">Sistem Monitoring Skripsi & Wi-Fi Lab</p>
    </div>

    <div class="sheet p-6">
        <h2 class="text-base font-semibold text-[#13222E] mb-1">Masuk ke dashboard</h2>
        <p class="text-xs text-[#526575] mb-5">Gunakan email kampus atau NIM untuk mahasiswa.</p>

        @if($errors->any())
            <div class="mb-4 px-3 py-2.5 rounded-lg bg-[#FFE4E6] text-xs text-[#BE123C]">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label for="identifier" class="block text-xs font-medium text-[#13222E] mb-1">Email atau NIM</label>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" required autofocus class="field" placeholder="20220001 atau dosen@lab.local">
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-[#13222E] mb-1">Password</label>
                <input id="password" name="password" type="password" required class="field" placeholder="Masukkan password">
            </div>

            <label class="flex items-center gap-2 text-xs text-[#526575]">
                <input type="checkbox" name="remember" class="rounded border-[#DCE3EA]">
                Tetap masuk di perangkat ini
            </label>

            <button type="submit" class="btn-primary w-full">Masuk</button>
        </form>

        <div class="mt-5 pt-4 border-t border-[#DCE3EA] flex items-center justify-between text-xs">
            <a href="{{ route('register') }}" class="font-medium text-[#0F766E] hover:underline">Daftar mahasiswa baru</a>
            <a href="{{ route('portal.show') }}" class="text-[#526575] hover:text-[#13222E]">Halaman Wi-Fi Lab</a>
        </div>
        <div class="mt-3 text-center">
            <a href="https://github.com/myyerr/monsi_app/releases/latest/download/monsi-dosen.apk" target="_blank" rel="noopener" class="text-xs font-medium text-[#0F766E] hover:underline">Unduh Aplikasi Android Dosen (.apk)</a>
        </div>
    </div>

    @if(! app()->isProduction())
        <div class="mt-4 sheet p-4 text-xs text-[#526575] space-y-1">
            <div class="font-semibold text-[#13222E]">Akun demo lokal</div>
            <div>Admin: <span class="font-mono-data">admin@lab.local</span> / <span class="font-mono-data">admin123</span></div>
            <div>Dosen: <span class="font-mono-data">dosen@lab.local</span> / <span class="font-mono-data">dosen123</span></div>
            <div>Mahasiswa: <span class="font-mono-data">20220001</span> / <span class="font-mono-data">mahasiswa123</span></div>
        </div>
    @endif
</div>
@endsection
