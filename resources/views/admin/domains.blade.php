@extends('layouts.app')
@section('title', 'Kategori Domain | MonSI')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
    <div>
        <h1 class="text-xl font-bold text-[#122026]">Kamus Kategori Domain DNS</h1>
        <p class="text-xs text-[#4B5E63] mt-0.5">Dipakai untuk menghitung skor fokus otomatis dari log DNS AdGuard Home.</p>
    </div>
    <button type="button" onclick="document.getElementById('add-domain-modal').showModal()" class="btn-primary text-xs sm:text-sm shrink-0">
        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah Aturan Domain
    </button>
</div>

<div class="grid grid-cols-3 gap-3 mb-5">
    <div class="sheet p-4">
        <div class="text-xs text-[#4B5E63]">Produktif</div>
        <div class="text-2xl font-bold font-mono-data text-[#0F766E] mt-1">{{ $domains->where('category', 'productive')->count() }}</div>
    </div>
    <div class="sheet p-4">
        <div class="text-xs text-[#4B5E63]">Netral / AI</div>
        <div class="text-2xl font-bold font-mono-data text-[#122026] mt-1">{{ $domains->where('category', 'neutral')->count() }}</div>
    </div>
    <div class="sheet p-4">
        <div class="text-xs text-[#4B5E63]">Distraksi</div>
        <div class="text-2xl font-bold font-mono-data text-[#BE123C] mt-1">{{ $domains->where('category', 'distraction')->count() }}</div>
    </div>
</div>

<section class="sheet overflow-hidden">
    <div class="px-5 py-3.5 border-b border-[#DCE1DC] flex items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-[#122026]">Daftar Aturan Domain</h2>
        <span class="pill pill-slate font-mono-data">{{ $domains->count() }} aturan</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-[#F3F4F0] text-[#4B5E63] border-b border-[#DCE1DC]">
                <tr>
                    <th class="px-5 py-3 font-semibold">Pola Domain</th>
                    <th class="px-5 py-3 font-semibold">Nama Layanan</th>
                    <th class="px-5 py-3 font-semibold">Kategori</th>
                    <th class="px-5 py-3 font-semibold">Blokir saat Jam Lab</th>
                    <th class="px-5 py-3 font-semibold text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#DCE1DC]">
                @forelse($domains as $d)
                    <tr class="hover:bg-[#F3F4F0]/60">
                        <td class="px-5 py-3 font-mono-data font-semibold text-[#122026]">{{ $d->domain_pattern }}</td>
                        <td class="px-5 py-3 text-[#122026]">{{ $d->label }}</td>
                        <td class="px-5 py-3">
                            <span class="pill {{ $d->category === 'productive' ? 'pill-teal' : ($d->category === 'distraction' ? 'pill-crimson' : 'pill-slate') }}">
                                {{ $d->category === 'productive' ? 'Produktif' : ($d->category === 'distraction' ? 'Distraksi' : 'Netral') }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-[#4B5E63]">{{ $d->block_during_lab ? 'Ya' : 'Tidak' }}</td>
                        <td class="px-5 py-3">
                            <div class="flex items-center justify-center">
                                <form method="POST" action="{{ route('admin.domains.delete', $d) }}" onsubmit="return confirm('Hapus aturan domain {{ $d->domain_pattern }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus domain {{ $d->domain_pattern }}" title="Hapus aturan domain" class="icon-btn bg-[#DC2626]">
                                        <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-[#4B5E63]">Belum ada aturan domain yang terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<dialog id="add-domain-modal" class="rounded-2xl p-0 border border-[#DCE1DC] shadow-xl w-full max-w-md m-auto">
    <div class="p-5 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-[#122026]">Tambah Aturan Domain</h2>
            <button type="button" aria-label="Tutup dialog" onclick="this.closest('dialog').close()" class="text-[#4B5E63] hover:text-[#122026] text-lg leading-none px-1">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.domains.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1">Pola domain</label>
                <input name="domain_pattern" type="text" required class="field font-mono-data" placeholder="contoh: kaggle.com">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Nama layanan</label>
                <input name="label" type="text" required class="field" placeholder="Kaggle">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Kategori</label>
                <select name="category" required class="field">
                    <option value="productive">Produktif</option>
                    <option value="neutral">Netral / AI</option>
                    <option value="distraction">Distraksi</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-xs text-[#122026]">
                <input type="checkbox" name="block_during_lab" value="1">
                <span>Blokir saat jam wajib lab</span>
            </label>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="this.closest('dialog').close()" class="btn-secondary text-xs">Batal</button>
                <button type="submit" class="btn-primary text-xs">Simpan Domain</button>
            </div>
        </form>
    </div>
</dialog>
@endsection
