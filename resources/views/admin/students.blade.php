@extends('layouts.app')
@section('title', 'Mahasiswa & Akses Wi-Fi | MonSI')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl font-bold text-[var(--ink)]">Mahasiswa &amp; Akun Wi-Fi Lab</h1>
        <p class="text-xs text-[var(--muted)] mt-0.5">Urutan status: Menunggu, Aktif, Cuti, Lulus, lalu Nonaktif. Perubahan Wi-Fi langsung sinkron ke FreeRADIUS.</p>
    </div>
    <button type="button" onclick="document.getElementById('add-student-modal').showModal()" class="btn-primary text-xs sm:text-sm shrink-0">
        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah Mahasiswa
    </button>
</div>

<form method="GET" action="{{ route('admin.students') }}" class="sheet p-4 mb-5 flex flex-wrap items-end gap-3 text-xs">
    <div class="flex-1 min-w-[200px]">
        <label for="st-q" class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Cari nama, NIM, atau email</label>
        <input id="st-q" name="q" type="text" value="{{ $search }}" class="field text-xs py-2" placeholder="Ketik nama atau NIM...">
    </div>
    <div class="min-w-[160px]">
        <label for="st-status" class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Status</label>
        <select id="st-status" name="status" class="field text-xs py-2">
            <option value="">Semua status</option>
            <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
            <option value="cuti" @selected($statusFilter === 'cuti')>Cuti</option>
            <option value="lulus" @selected($statusFilter === 'lulus')>Lulus</option>
            <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
            <option value="pending" @selected($statusFilter === 'pending')>Menunggu persetujuan</option>
        </select>
    </div>
    <div class="min-w-[180px]">
        <label for="st-prodi" class="block text-[11px] font-semibold text-[var(--muted)] mb-1">Program studi</label>
        <select id="st-prodi" name="prodi" class="field text-xs py-2">
            <option value="">Semua prodi</option>
            @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                <option value="{{ $prodi }}" @selected($prodiFilter === $prodi)>{{ $prodi }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn-primary text-xs">Filter</button>
    @if($search !== '' || $statusFilter !== '' || $prodiFilter !== '')
        <a href="{{ route('admin.students') }}" class="btn-secondary text-xs">Reset</a>
    @endif
</form>

<section class="sheet overflow-hidden">
    <div class="px-5 py-3.5 border-b border-[var(--line)] flex items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-[var(--ink)]">Daftar Mahasiswa</h2>
        <span class="pill pill-slate font-mono-data">{{ $students->count() }} akun</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-[var(--card2)] text-[var(--muted)] border-b border-[var(--line)]">
                <tr>
                    <th class="px-5 py-3 font-semibold">Mahasiswa</th>
                    <th class="px-5 py-3 font-semibold">Program Studi &amp; Pembimbing</th>
                    <th class="px-5 py-3 font-semibold">Status &amp; Tahap</th>
                    <th class="px-5 py-3 font-semibold">Wi-Fi</th>
                    <th class="px-5 py-3 font-semibold text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line2)]">
                @forelse($students as $st)
                    <tr class="hover:bg-[var(--card2)]/60">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('admin.students.show', $st) }}" class="font-semibold text-[var(--ink)] hover:text-[var(--saffron-ink)] hover:underline">{{ $st->user->name }}</a>
                            <div class="font-mono-data text-[11px] text-[var(--muted)]">{{ $st->nim }} &bull; {{ $st->user->email }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="text-[var(--ink)] font-medium">{{ $st->prodi }} ({{ $st->angkatan }})</div>
                            <div class="text-[11px] text-[var(--muted)]">{{ $st->supervisors->pluck('user.name')->join(', ') ?: 'Belum ada pembimbing' }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="pill pill-slate">{{ $st->stageLabel() }}</span>
                                <form method="POST" action="{{ route('admin.students.academic-status', $st) }}">
                                    @csrf
                                    <select aria-label="Status akademik {{ $st->user->name }}" name="academic_status" onchange="this.form.submit()" class="text-[11px] rounded-lg border border-[var(--line)] bg-[var(--card)] px-2 py-1 text-[var(--ink)]">
                                        @foreach(\App\Models\Student::ACADEMIC_STATUSES as $k => $lbl)
                                            <option value="{{ $k }}" @selected(($st->academic_status ?? 'aktif') === $k)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            @if($st->approval_status === 'pending')
                                <span class="pill pill-amber">Menunggu</span>
                            @elseif($st->approval_status === 'awaiting_verification')
                                <span class="pill pill-teal">Menunggu OTP</span>
                            @elseif($st->approval_status === 'rejected')
                                <span class="pill pill-crimson">Ditolak</span>
                            @elseif($st->wifi_active)
                                <span class="pill pill-teal">Aktif</span>
                            @else
                                <span class="pill pill-crimson">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center justify-center gap-1.5">
                                @if(in_array($st->approval_status, ['pending', 'awaiting_verification'], true))
                                    <form method="POST" action="{{ route('admin.students.approve', $st) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="{{ $st->approval_status === 'awaiting_verification' ? 'resend' : 'approve' }}">
                                        <button type="submit" aria-label="{{ $st->approval_status === 'awaiting_verification' ? 'Kirim ulang OTP' : 'Setujui dan kirim OTP' }} {{ $st->user->name }}" title="{{ $st->approval_status === 'awaiting_verification' ? 'Kirim ulang kode OTP' : 'Setujui & Kirim Kode OTP' }}" class="icon-btn bg-[#EFB03C]">
                                            <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                        </button>
                                    </form>
                                    <button type="button" onclick="openStudentRejectModal('{{ route('admin.students.approve', $st) }}', @js($st->user->name . ' (' . $st->nim . ')'))" aria-label="Tolak pendaftaran {{ $st->user->name }}" title="Tolak dengan alasan" class="icon-btn bg-[#EFB03C]">
                                        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('admin.students.toggle-wifi', $st) }}">
                                        @csrf
                                        <button type="submit" aria-label="{{ $st->wifi_active ? 'Matikan Wi-Fi' : 'Aktifkan Wi-Fi' }} {{ $st->user->name }}" title="{{ $st->wifi_active ? 'Matikan Wi-Fi' : 'Aktifkan Wi-Fi' }}" class="icon-btn {{ $st->wifi_active ? 'bg-[#EFB03C]' : 'bg-[#EFB03C]' }}">
                                            <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('admin.students.show', $st) }}" aria-label="Lihat detail {{ $st->user->name }}" title="Lihat detail mahasiswa" class="icon-btn bg-[var(--navy-d)]">
                                    <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>

                                <button type="button" aria-label="Edit mahasiswa {{ $st->user->name }}" title="Edit mahasiswa" onclick="document.getElementById('edit-st-{{ $st->id }}').showModal()" class="icon-btn bg-[#0284C7]">
                                    <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </button>

                                <form method="POST" action="{{ route('admin.students.destroy', $st) }}" onsubmit="return confirm('Hapus permanen akun {{ $st->user->name }} ({{ $st->nim }}) beserta seluruh riwayat kehadirannya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus mahasiswa {{ $st->user->name }}" title="Hapus akun" class="icon-btn bg-[#D2663F]">
                                        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    </button>
                                </form>
                            </div>

                            <dialog id="edit-st-{{ $st->id }}" class="rounded-lg p-0 border border-[var(--line)] shadow-xl w-full max-w-md m-auto">
                                <div class="p-5">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-sm font-bold text-[var(--ink)]">Edit Mahasiswa: {{ $st->nim }}</h3>
                                        <button type="button" aria-label="Tutup dialog" onclick="this.closest('dialog').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
                                    </div>
                                    <form method="POST" action="{{ route('admin.students.update', $st) }}" class="space-y-3 text-left">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="block text-xs font-semibold mb-1">Nama lengkap</label>
                                            <input name="name" type="text" value="{{ $st->user->name }}" required class="field">
                                        </div>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">NIM</label>
                                                <input name="nim" type="text" value="{{ $st->nim }}" required class="field font-mono-data">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">Angkatan</label>
                                                <input name="angkatan" type="number" value="{{ $st->angkatan }}" required class="field font-mono-data">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold mb-1">Email</label>
                                            <input name="email" type="email" value="{{ $st->user->email }}" required class="field">
                                        </div>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">Program studi</label>
                                                <select name="prodi" required class="field">
                                                    @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                                                        <option value="{{ $prodi }}" @selected($st->prodi === $prodi)>{{ $prodi }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">Maks perangkat</label>
                                                <input name="max_devices" type="number" value="{{ $st->max_devices }}" min="1" max="5" required class="field font-mono-data">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold mb-1">Dosen pembimbing</label>
                                            <select name="supervisor_id" class="field">
                                                @foreach($supervisors as $sup)
                                                    <option value="{{ $sup->id }}" @selected($st->supervisors->contains('id', $sup->id))>{{ $sup->user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold mb-1">Judul skripsi</label>
                                            <input name="thesis_title" type="text" value="{{ $st->thesis_title }}" class="field">
                                        </div>
                                        <div class="flex items-center justify-end gap-2 pt-2">
                                            <button type="button" onclick="this.closest('dialog').close()" class="btn-secondary text-xs">Batal</button>
                                            <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                    @if(!empty($st->registered_macs))
                                        <div class="mt-4 pt-3 border-t border-[var(--line)] flex items-center justify-between text-[11px] text-[var(--muted)]">
                                            <span>{{ count($st->registered_macs) }} MAC perangkat tercatat</span>
                                            <form method="POST" action="{{ route('admin.students.reset-macs', $st) }}">
                                                @csrf
                                                <button type="submit" class="text-[var(--saffron-ink)] font-semibold hover:underline">Reset catatan MAC</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </dialog>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-[var(--muted)]">Tidak ada mahasiswa yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<dialog id="add-student-modal" class="rounded-lg p-0 border border-[var(--line)] shadow-xl w-full max-w-md m-auto">
    <div class="p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-[var(--ink)]">Tambah Mahasiswa &amp; Akun Wi-Fi</h2>
            <button type="button" aria-label="Tutup dialog" onclick="this.closest('dialog').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.students.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1">Nama lengkap</label>
                <input name="name" type="text" required class="field">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold mb-1">NIM</label>
                    <input name="nim" type="text" required class="field font-mono-data">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Angkatan</label>
                    <input name="angkatan" type="number" value="2022" required class="field font-mono-data">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Email</label>
                <input name="email" type="email" required class="field">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Program studi</label>
                <select name="prodi" required class="field">
                    @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                        <option value="{{ $prodi }}">{{ $prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Dosen pembimbing</label>
                <select name="supervisor_id" required class="field">
                    @foreach($supervisors as $sup)
                        <option value="{{ $sup->id }}">{{ $sup->user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Judul skripsi (opsional)</label>
                <input name="thesis_title" type="text" class="field">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold mb-1">Password awal Wi-Fi</label>
                    <input name="wifi_password" type="text" required class="field font-mono-data" placeholder="Min 6 huruf">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Maks perangkat</label>
                    <input name="max_devices" type="number" value="2" min="1" max="5" required class="field font-mono-data">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="btn-secondary text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan &amp; Sinkronkan Wi-Fi</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="student-reject-modal" class="rounded-lg p-0 border border-[var(--line)] shadow-2xl w-full max-w-md m-auto">
    <div class="p-5 sm:p-6 bg-[var(--card)]">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold text-[var(--ink)]">Tolak Pendaftaran Mahasiswa</h2>
            <button type="button" aria-label="Tutup dialog" onclick="document.getElementById('student-reject-modal').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
        </div>
        <p id="student-reject-target" class="text-xs text-[var(--muted)] mb-3"></p>
        <form id="student-reject-form" method="POST" action="" class="space-y-3.5">
            @csrf
            <input type="hidden" name="action" value="reject">
            <div>
                <label for="student-reject-reason" class="block text-xs font-semibold text-[var(--ink)] mb-1">Alasan penolakan (wajib, dikirim ke email mahasiswa)</label>
                <textarea id="student-reject-reason" name="reason" rows="3" required class="field" placeholder="Tuliskan alasan penolakan..."></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="document.getElementById('student-reject-modal').close()" class="btn-secondary text-xs">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-[#D2663F] hover:bg-[#B91C1C] text-white font-bold text-xs border border-[var(--line)] min-h-[40px]">Tolak &amp; Kirim Email</button>
            </div>
        </form>
    </div>
</dialog>
<script>
    window.openStudentRejectModal = function (url, label) {
        document.getElementById('student-reject-form').action = url;
        document.getElementById('student-reject-target').textContent = 'Mahasiswa: ' + label;
        document.getElementById('student-reject-reason').value = '';
        document.getElementById('student-reject-modal').showModal();
    };
</script>
@endsection
