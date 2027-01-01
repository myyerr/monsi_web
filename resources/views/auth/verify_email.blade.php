@extends('layouts.app')
@section('title', 'Aktivasi Kode Verifikasi | MonSI')

@section('content')
<div class="w-full max-w-3xl">
    <div class="sheet overflow-hidden grid grid-cols-1 md:grid-cols-12">
        <div class="md:col-span-5 bg-[var(--navy-d)] text-white p-6 sm:p-8 flex flex-col justify-between gap-6">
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
                <div class="font-tech text-[10px] uppercase text-[#EFB03C] mt-6">AKTIVASI AKUN</div>
                <h1 class="text-xl font-bold text-white mt-2 leading-snug">
                    Verifikasi Email Kampus
                </h1>
                <p class="text-xs text-[#D1D5DB] mt-2 leading-relaxed">
                    Setelah dosen pembimbing menyetujui pendaftaran, sistem mengirim kode 6 digit ke email kampus <code class="font-mono-data text-[#EFB03C]">nim@student.trunojoyo.ac.id</code>.
                </p>
            </div>

            <div class="pt-4 border-t border-white/15 text-[11px] font-mono-data text-[#F6CF7E] space-y-1">
                <div>Kode berlaku 24 jam (maks 5x percobaan).</div>
                <div>Cek folder Inbox atau Spam email UTM.</div>
            </div>
        </div>

        <div class="md:col-span-7 p-6 sm:p-8 bg-[var(--card)]">
            <h2 class="text-base font-bold text-[var(--ink)] mb-1">Masukkan Kode Verifikasi</h2>
            <p class="text-xs text-[var(--muted)] mb-4">Masukkan NIM dan kode 6 digit dari email untuk mengaktifkan akun portal dan Wi-Fi lab.</p>

            @if(session('status'))
                <div role="status" class="mb-4 px-3.5 py-2.5 rounded-lg bg-[var(--saffron-soft)] border border-[var(--line)] text-xs text-[var(--ink)] font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if($student)
                @if($student->approval_status === 'pending')
                    <div class="mb-4 px-3.5 py-2.5 rounded-lg bg-[#FEF3C7] border border-[#D97706] text-xs text-[#92400E]">
                        <strong>Status NIM {{ $student->nim }}:</strong> Menunggu persetujuan dosen pembimbing / admin lab. Kode verifikasi belum dikirim.
                    </div>
                @elseif($student->approval_status === 'awaiting_verification')
                    <div class="mb-4 px-3.5 py-2.5 rounded-lg bg-[var(--saffron-soft)] border border-[#EFB03C] text-xs text-[var(--ink)]">
                        <strong>Status NIM {{ $student->nim }}:</strong> Sudah disetujui! Silakan cek email <span class="font-mono-data font-semibold">{{ $student->user->email }}</span> dan masukkan kode 6 digit di bawah.
                    </div>
                @elseif($student->approval_status === 'approved')
                    <div class="mb-4 px-3.5 py-2.5 rounded-lg bg-[var(--saffron-soft)] border border-[#EFB03C] text-xs text-[var(--ink)]">
                        <strong>Akun NIM {{ $student->nim }} sudah aktif!</strong> Silakan langsung <a href="{{ route('login') }}" class="underline font-bold">masuk di sini</a>.
                    </div>
                @elseif($student->approval_status === 'rejected')
                    <div role="alert" class="mb-4 px-3.5 py-2.5 rounded-lg bg-[var(--terra-soft)] border border-[#D2663F] text-xs text-[#D2663F]">
                        <strong>Pendaftaran NIM {{ $student->nim }} ditolak.</strong>
                        @if($student->rejection_reason)
                            <div class="mt-1">Alasan: {{ $student->rejection_reason }}</div>
                        @endif
                    </div>
                @endif
            @endif

            @if($errors->any())
                <div role="alert" class="mb-4 px-3.5 py-2.5 rounded-lg bg-[var(--terra-soft)] border border-[#FDA4AF] text-xs text-[#D2663F]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('verify.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="verify-nim" class="block text-xs font-semibold text-[var(--ink)] mb-1">NIM</label>
                    <input id="verify-nim" name="nim" type="text" value="{{ old('nim', $nim) }}" required class="field font-mono-data" placeholder="Contoh: 220411100001">
                </div>

                <div>
                    <label for="verify-code" class="block text-xs font-semibold text-[var(--ink)] mb-1">Kode Verifikasi 6 Digit</label>
                    <input id="verify-code" name="code" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required autofocus class="field font-mono-data text-lg tracking-[0.35em] text-center font-bold" placeholder="000000">
                </div>

                <button type="submit" class="btn-primary w-full">Aktifkan Akun &amp; Wi-Fi Lab</button>
            </form>

            <div class="mt-5 pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs">
                <a href="{{ route('login') }}" class="font-semibold text-[var(--saffron-ink)] hover:underline">Kembali ke halaman masuk</a>
                <a href="{{ route('register') }}" class="text-[var(--muted)] hover:text-[var(--ink)]">Daftar ulang</a>
            </div>
        </div>
    </div>
</div>
@endsection
