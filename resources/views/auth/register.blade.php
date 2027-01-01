@extends('layouts.app')
@section('title', 'Daftar Mahasiswa | MonSI')

@section('content')
<div class="w-full max-w-4xl">
    <div class="sheet overflow-hidden grid grid-cols-1 md:grid-cols-12">
        <div class="md:col-span-4 bg-[var(--navy-d)] text-white p-6 sm:p-7 flex flex-col justify-between gap-6">
            <div>
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-3">
                    <span class="w-11 h-11 rounded-lg bg-[var(--card)] p-1.5 flex items-center justify-center shrink-0 shadow-sm">
                        <img src="/images/prodi-if-mark.png?v=5" alt="Teknik Informatika UTM" width="34" height="34" class="w-full h-full object-contain">
                    </span>
                    <span class="leading-tight">
                        <span class="block font-extrabold text-sm tracking-tight text-white">Teknik Informatika</span>
                        <span class="block text-[10px] font-mono-data text-[#EFB03C] uppercase tracking-wider">MonSI &bull; UTM</span>
                    </span>
                </a>
                <div class="font-tech text-[10px] uppercase text-[#EFB03C] mt-6">REGISTRASI LAB</div>
                <h1 class="text-xl font-bold text-white mt-2 leading-snug">
                    Pendaftaran Mahasiswa Skripsi
                </h1>
                <p class="text-xs text-[#D1D5DB] mt-2 leading-relaxed">
                    Daftarkan NIM dan akun Anda agar bisa terhubung ke Wi-Fi Lab Skripsi dan mencatat progres harian.
                </p>
            </div>

            <ol class="space-y-2.5 text-xs text-[#E5E7EB] pt-4 border-t border-white/15">
                <li class="flex items-start gap-2">
                    <span class="font-mono-data font-bold text-[#EFB03C]">1.</span>
                    <span>Isi identitas lengkap memakai email kampus <code class="font-mono-data text-[#EFB03C]">nim@{{ $emailDomain }}</code>.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="font-mono-data font-bold text-[#EFB03C]">2.</span>
                    <span>Dosen pembimbing meninjau pendaftaran Anda.</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="font-mono-data font-bold text-[#EFB03C]">3.</span>
                    <span>Setelah disetujui, masukkan kode 6 digit dari email kampus untuk mengaktifkan akun &amp; Wi-Fi lab.</span>
                </li>
            </ol>
        </div>

        <div class="md:col-span-8 p-6 sm:p-7 bg-[var(--card)]">
            <h2 class="text-base font-bold text-[var(--ink)] mb-1">Data Mahasiswa</h2>
            <p class="text-xs text-[var(--muted)] mb-5">Wajib gunakan email kampus resmi sesuai NIM (<code class="font-mono-data text-[var(--saffron-ink)] font-semibold">nim@{{ $emailDomain }}</code>).</p>

            @if($errors->any())
                <div role="alert" class="mb-4 px-3.5 py-2.5 rounded-lg bg-[var(--terra-soft)] border border-[#FDA4AF] text-xs text-[#D2663F]">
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
                        <label for="reg_nim" class="block text-xs font-semibold text-[var(--ink)] mb-1">NIM</label>
                        <input id="reg_nim" name="nim" type="text" value="{{ old('nim') }}" required autofocus class="field font-mono-data" placeholder="230411100001">
                    </div>
                    <div>
                        <label for="reg_name" class="block text-xs font-semibold text-[var(--ink)] mb-1">Nama lengkap</label>
                        <input id="reg_name" name="name" type="text" value="{{ old('name') }}" required class="field">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="reg_email" class="block text-xs font-semibold text-[var(--ink)] mb-1">Email Kampus ({{ '@' . $emailDomain }})</label>
                        <input id="reg_email" name="email" type="email" value="{{ old('email') }}" required class="field font-mono-data text-xs" placeholder="220411100001@{{ $emailDomain }}">
                    </div>
                    <div>
                        <label for="reg_angkatan" class="block text-xs font-semibold text-[var(--ink)] mb-1">Angkatan</label>
                        <input id="reg_angkatan" name="angkatan" type="number" value="{{ old('angkatan', 2022) }}" required class="field font-mono-data">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="reg_prodi" class="block text-xs font-semibold text-[var(--ink)] mb-1">Program studi</label>
                        <select id="reg_prodi" name="prodi" required class="field">
                            @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                                <option value="{{ $prodi }}" @selected(old('prodi') === $prodi)>{{ $prodi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="reg_supervisor" class="block text-xs font-semibold text-[var(--ink)] mb-1">Dosen pembimbing</label>
                        <select id="reg_supervisor" name="supervisor_id" required class="field">
                            <option value="">Pilih dosen pembimbing</option>
                            @foreach($supervisors as $sup)
                                <option value="{{ $sup->id }}" @selected(old('supervisor_id') == $sup->id)>{{ $sup->user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="reg_title" class="block text-xs font-semibold text-[var(--ink)] mb-1">Judul sementara skripsi (opsional)</label>
                    <input id="reg_title" name="thesis_title" type="text" value="{{ old('thesis_title') }}" class="field">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="reg_pass" class="block text-xs font-semibold text-[var(--ink)] mb-1">Password</label>
                        <input id="reg_pass" name="password" type="password" required class="field" placeholder="Minimal 6 karakter">
                    </div>
                    <div>
                        <label for="reg_pass_conf" class="block text-xs font-semibold text-[var(--ink)] mb-1">Konfirmasi password</label>
                        <input id="reg_pass_conf" name="password_confirmation" type="password" required class="field">
                    </div>
                </div>

                <button type="submit" class="btn-primary w-full mt-2">Kirim pendaftaran</button>
            </form>

            <div class="mt-5 pt-4 border-t border-[var(--line)] flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="text-[var(--muted)]">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-[var(--saffron-ink)] hover:underline">Masuk di sini</a></span>
                <a href="{{ route('verify.show') }}" class="font-semibold text-[var(--saffron-ink)] hover:underline">Masukkan kode verifikasi</a>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        const nimInput = document.getElementById('reg_nim');
        const emailInput = document.getElementById('reg_email');
        const angkatanInput = document.getElementById('reg_angkatan');
        if (!nimInput || !emailInput) return;
        const domain = @json($emailDomain);
        nimInput.addEventListener('input', function () {
            const digits = nimInput.value.replace(/[^0-9]/g, '');
            if (digits.length >= 4 && (!emailInput.dataset.manual || emailInput.value === '')) {
                emailInput.value = digits + '@' + domain;
            }
            if (angkatanInput && !angkatanInput.dataset.manual && digits.length >= 2) {
                let year = null;
                if (digits.startsWith('20') && digits.length >= 4) {
                    year = parseInt(digits.slice(0, 4), 10);
                } else {
                    year = 2000 + parseInt(digits.slice(0, 2), 10);
                }
                if (year >= 2018 && year <= 2030) {
                    angkatanInput.value = String(year);
                }
            }
        });
        emailInput.addEventListener('input', function () {
            emailInput.dataset.manual = '1';
        });
        if (angkatanInput) {
            angkatanInput.addEventListener('input', function () {
                angkatanInput.dataset.manual = '1';
            });
        }
    })();
</script>
@endsection
