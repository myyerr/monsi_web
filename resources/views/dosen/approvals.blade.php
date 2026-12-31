@extends('layouts.app')
@section('title', 'Persetujuan & Izin | MonSI Dosen')

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-bold text-[#111827]">Persetujuan Bimbingan &amp; Pengajuan Izin</h1>
    <p class="text-xs text-[#4B5563] mt-0.5">Kelola pendaftaran mahasiswa baru (kirim kode OTP ke email kampus atau tolak dengan alasan) dan pengajuan izin lab.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
    <section class="sheet overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#C7D3E3] flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#111827]">Pengajuan Izin</h2>
            <span class="pill {{ $pendingLeaves->isNotEmpty() ? 'pill-amber' : 'pill-slate' }} font-mono-data">{{ $pendingLeaves->count() }} menunggu</span>
        </div>
        <div class="p-4 space-y-3">
            @forelse($pendingLeaves as $lv)
                <div class="p-3.5 rounded-xl bg-[#EDF2F7] border border-[#171F4D]/25 text-xs flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-[#111827]">{{ $lv->student->user->name }} <span class="font-mono-data text-[11px] font-normal text-[#4B5563]">{{ $lv->student->nim }}</span></div>
                        <div class="text-[11px] text-[#4B5563] mt-0.5">{{ $lv->date->format('d M Y') }} &bull; {{ str_replace('_', ' ', $lv->type) }}</div>
                        <p class="mt-2 text-[#111827] leading-relaxed">{{ $lv->reason }}</p>
                        @if($lv->attachment_path)
                            @php $isImg = preg_match('/\.(jpe?g|png|webp)$/i', $lv->attachment_path); @endphp
                            <div class="mt-2">
                                <a href="{{ route('leaves.attachment', $lv) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-semibold text-[#156CB0] hover:underline">
                                    Lihat bukti {{ $isImg ? 'foto' : 'surat' }}
                                </a>
                                @if($isImg)
                                    <a href="{{ route('leaves.attachment', $lv) }}" target="_blank" rel="noopener" class="block mt-1.5">
                                        <img src="{{ route('leaves.attachment', $lv) }}" alt="Bukti izin {{ $lv->student->user->name }}" width="160" height="100" class="rounded-lg border border-[#171F4D]/30 max-h-28 w-auto object-cover">
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <form method="POST" action="{{ route('dosen.leaves.decide', $lv) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approved">
                            <button type="submit" aria-label="Setujui izin {{ $lv->student->user->name }}" title="Setujui izin" class="icon-btn bg-[#156CB0]">
                                <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('dosen.leaves.decide', $lv) }}">
                            @csrf
                            <input type="hidden" name="decision" value="rejected">
                            <button type="submit" aria-label="Tolak izin {{ $lv->student->user->name }}" title="Tolak izin" class="icon-btn bg-[#DC2626]">
                                <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-xs text-[#4B5563] py-2">Tidak ada pengajuan izin yang menunggu persetujuan.</p>
            @endforelse
        </div>
    </section>

    <section class="sheet overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#C7D3E3] flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#111827]">Pendaftaran Bimbingan Baru</h2>
            <span class="pill {{ $pendingStudents->isNotEmpty() ? 'pill-amber' : 'pill-slate' }} font-mono-data">{{ $pendingStudents->count() }} antrean</span>
        </div>
        <div class="p-4 space-y-3">
            @forelse($pendingStudents as $ps)
                <div class="p-3.5 rounded-xl bg-[#EDF2F7] border border-[#171F4D]/25 text-xs flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-[#111827]">{{ $ps->user->name }}</span>
                            @if($ps->approval_status === 'awaiting_verification')
                                <span class="pill pill-teal">Menunggu OTP</span>
                            @else
                                <span class="pill pill-amber">Menunggu setuju</span>
                            @endif
                        </div>
                        <div class="font-mono-data text-[11px] text-[#4B5563] mt-0.5">{{ $ps->nim }} &bull; {{ $ps->prodi }} ({{ $ps->angkatan }})</div>
                        <div class="font-mono-data text-[11px] text-[#4B5563] truncate">{{ $ps->user->email }}</div>
                        @if($ps->thesis_title)
                            <p class="text-[#111827] mt-1.5 leading-relaxed">{{ $ps->thesis_title }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <form method="POST" action="{{ route('dosen.students.approve', $ps) }}">
                            @csrf
                            <input type="hidden" name="action" value="{{ $ps->approval_status === 'awaiting_verification' ? 'resend' : 'approve' }}">
                            <button type="submit" aria-label="{{ $ps->approval_status === 'awaiting_verification' ? 'Kirim ulang kode verifikasi' : 'Setujui dan kirim kode OTP' }} {{ $ps->user->name }}" title="{{ $ps->approval_status === 'awaiting_verification' ? 'Kirim ulang kode OTP ke email' : 'Setujui & Kirim Kode OTP' }}" class="icon-btn bg-[#156CB0]">
                                <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            </button>
                        </form>
                        <button type="button" onclick="openDosenRejectModal('{{ route('dosen.students.approve', $ps) }}', @js($ps->user->name . ' (' . $ps->nim . ')'))" aria-label="Tolak pendaftaran {{ $ps->user->name }}" title="Tolak dengan alasan" class="icon-btn bg-[#DC2626]">
                            <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>
                </div>
            @empty
                <p class="text-xs text-[#4B5563] py-2">Tidak ada pendaftaran mahasiswa baru yang menunggu.</p>
            @endforelse
        </div>
    </section>
</div>

<dialog id="dosen-reject-modal" class="rounded-2xl p-0 border-[1.5px] border-[#171F4D] shadow-2xl w-full max-w-md m-auto">
    <div class="p-5 sm:p-6 bg-white">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-[#111827]">Tolak Pendaftaran</h2>
            <button type="button" aria-label="Tutup dialog" onclick="document.getElementById('dosen-reject-modal').close()" class="text-[#4B5563] hover:text-[#111827] text-lg leading-none px-1">&times;</button>
        </div>
        <p id="dosen-reject-target" class="text-xs text-[#4B5563] mb-3"></p>
        <form id="dosen-reject-form" method="POST" action="" class="space-y-3.5">
            @csrf
            <input type="hidden" name="action" value="reject">
            <div>
                <label for="dosen-reject-reason" class="block text-xs font-semibold text-[#111827] mb-1">Alasan penolakan (wajib, dikirim ke email mahasiswa)</label>
                <textarea id="dosen-reject-reason" name="reason" rows="3" required class="field" placeholder="Misal: Bukan mahasiswa bimbingan saya atau data judul skripsi belum sesuai..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="document.getElementById('dosen-reject-modal').close()" class="btn-secondary text-xs">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#DC2626] hover:bg-[#B91C1C] text-white font-bold text-xs border-[1.5px] border-[#171F4D] min-h-[40px]">Tolak &amp; Kirim Email</button>
            </div>
        </form>
    </div>
</dialog>

<script>
    window.openDosenRejectModal = function (actionUrl, label) {
        document.getElementById('dosen-reject-form').action = actionUrl;
        document.getElementById('dosen-reject-target').textContent = 'Mahasiswa: ' + label;
        document.getElementById('dosen-reject-reason').value = '';
        document.getElementById('dosen-reject-modal').showModal();
    };
</script>
@endsection
