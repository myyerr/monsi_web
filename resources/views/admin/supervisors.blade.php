@extends('layouts.app')
@section('title', 'Dosen Pembimbing | MonSI Admin')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl font-bold text-[var(--ink)]">Dosen Pembimbing</h1>
        <p class="text-xs text-[var(--muted)] mt-0.5">Kelola akun dosen untuk web dan APK Android. Dosen aktif otomatis muncul di pilihan pembimbing saat pendaftaran mahasiswa.</p>
    </div>
    <button type="button" onclick="document.getElementById('add-supervisor-modal').showModal()" class="btn-primary text-xs sm:text-sm shrink-0">
        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah Dosen
    </button>
</div>

<section class="sheet overflow-hidden">
    <div class="px-5 py-3.5 border-b border-[var(--line)] flex items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-[var(--ink)]">Daftar Dosen</h2>
        <span class="pill pill-slate font-mono-data">{{ $supervisors->count() }} dosen</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-[var(--card2)] text-[var(--muted)] border-b border-[var(--line)]">
                <tr>
                    <th class="px-5 py-3 font-semibold">Dosen</th>
                    <th class="px-5 py-3 font-semibold">NIDN &amp; Prodi</th>
                    <th class="px-5 py-3 font-semibold text-right">Bimbingan</th>
                    <th class="px-5 py-3 font-semibold">Status</th>
                    <th class="px-5 py-3 font-semibold text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[var(--line2)]">
                @forelse($supervisors as $sup)
                    <tr class="hover:bg-[var(--card2)]/60">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-[var(--ink)]">{{ $sup->user->name }}</div>
                            <div class="font-mono-data text-[11px] text-[var(--muted)]">{{ $sup->user->email }}</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="text-[var(--ink)] font-medium">{{ $sup->department ?: 'Sistem Informasi' }}</div>
                            <div class="font-mono-data text-[11px] text-[var(--muted)]">{{ $sup->nidn ? 'NIDN '.$sup->nidn : 'NIDN belum diisi' }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-right font-mono-data font-semibold text-[var(--ink)]">
                            {{ $sup->students_count }} mhs
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="pill {{ $sup->user->is_active ? 'pill-teal' : 'pill-crimson' }}">
                                {{ $sup->user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center justify-center gap-1.5">
                                <button type="button" aria-label="Edit dosen {{ $sup->user->name }}" title="Edit dosen" onclick="document.getElementById('edit-sup-{{ $sup->id }}').showModal()" class="icon-btn bg-[#0284C7]">
                                    <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </button>
                                <form method="POST" action="{{ route('admin.supervisors.toggle', $sup) }}">
                                    @csrf
                                    <button type="submit" aria-label="{{ $sup->user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $sup->user->name }}" title="{{ $sup->user->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}" class="icon-btn {{ $sup->user->is_active ? 'bg-[#64748B]' : 'bg-[#EFB03C]' }}">
                                        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.supervisors.reset-password', $sup) }}" onsubmit="return confirm('Reset password {{ $sup->user->name }}?')">
                                    @csrf
                                    <button type="submit" aria-label="Reset password {{ $sup->user->name }}" title="Reset password" class="icon-btn bg-[#EFB03C]">
                                        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.supervisors.destroy', $sup) }}" onsubmit="return confirm('Hapus permanen akun dosen {{ $sup->user->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus dosen {{ $sup->user->name }}" title="Hapus akun" class="icon-btn bg-[#D2663F]">
                                        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    </button>
                                </form>
                            </div>

                            <dialog id="edit-sup-{{ $sup->id }}" class="rounded-lg p-0 border border-[var(--line)] shadow-xl w-full max-w-md m-auto">
                                <div class="p-5">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-sm font-bold text-[var(--ink)]">Edit Dosen</h3>
                                        <button type="button" aria-label="Tutup dialog" onclick="this.closest('dialog').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
                                    </div>
                                    <form method="POST" action="{{ route('admin.supervisors.update', $sup) }}" class="space-y-3 text-left">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="block text-xs font-semibold mb-1">Nama lengkap &amp; gelar</label>
                                            <input name="name" type="text" value="{{ $sup->user->name }}" required class="field">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold mb-1">Email</label>
                                            <input name="email" type="email" value="{{ $sup->user->email }}" required class="field">
                                        </div>
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">NIDN (opsional)</label>
                                                <input name="nidn" type="text" value="{{ $sup->nidn }}" class="field font-mono-data">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold mb-1">No. HP (opsional)</label>
                                                <input name="phone" type="text" value="{{ $sup->phone }}" class="field font-mono-data">
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold mb-1">Program studi</label>
                                            <select name="department" required class="field">
                                                @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                                                    <option value="{{ $prodi }}" @selected($sup->department === $prodi)>{{ $prodi }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="flex items-center justify-end gap-2 pt-2">
                                            <button type="button" onclick="this.closest('dialog').close()" class="btn-secondary text-xs">Batal</button>
                                            <button type="submit" class="btn-primary text-xs">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </dialog>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-[var(--muted)]">Belum ada dosen terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<dialog id="add-supervisor-modal" class="rounded-lg p-0 border border-[var(--line)] shadow-xl w-full max-w-md m-auto">
    <div class="p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-[var(--ink)]">Tambah Akun Dosen</h2>
            <button type="button" aria-label="Tutup dialog" onclick="this.closest('dialog').close()" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg leading-none px-1">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.supervisors.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1">Nama lengkap &amp; gelar</label>
                <input name="name" type="text" required class="field" placeholder="Dr. Ahmad Fauzi, M.Kom.">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Email login</label>
                <input name="email" type="email" required class="field" placeholder="ahmad@kampus.ac.id">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-semibold mb-1">NIDN (opsional)</label>
                    <input name="nidn" type="text" class="field font-mono-data">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">No. HP (opsional)</label>
                    <input name="phone" type="text" class="field font-mono-data">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Program studi</label>
                <select name="department" required class="field">
                    @foreach(\App\Models\Student::PRODI_LIST as $prodi)
                        <option value="{{ $prodi }}" @selected(old('department') === $prodi)>{{ $prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Password awal</label>
                <input name="password" type="text" required minlength="6" class="field font-mono-data" placeholder="Min 6 karakter">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="btn-secondary text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Akun Dosen</button>
            </div>
        </form>
    </div>
</dialog>
@endsection
