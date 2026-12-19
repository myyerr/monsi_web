@extends('layouts.app')
@section('title', 'Kategori Domain — MonSI')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Kamus Kategori Domain DNS</h1>
    <p class="text-xs text-[#526575] mt-0.5">Dipakai untuk menghitung skor fokus dari log DNS AdGuard Home.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 sheet overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#F5F7F9] text-[#526575] border-b border-[#DCE3EA]">
                    <tr>
                        <th class="px-4 py-2.5 font-semibold">Domain</th>
                        <th class="px-4 py-2.5 font-semibold">Label</th>
                        <th class="px-4 py-2.5 font-semibold">Kategori</th>
                        <th class="px-4 py-2.5 font-semibold">Blokir</th>
                        <th class="px-4 py-2.5 font-semibold"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#DCE3EA]">
                    @foreach($domains as $d)
                        <tr>
                            <td class="px-4 py-2.5 font-mono-data text-[#13222E]">{{ $d->domain_pattern }}</td>
                            <td class="px-4 py-2.5">{{ $d->label }}</td>
                            <td class="px-4 py-2.5">
                                <span class="pill {{ $d->category === 'productive' ? 'pill-teal' : ($d->category === 'distraction' ? 'pill-crimson' : 'pill-slate') }}">
                                    {{ $d->category }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-[#526575]">{{ $d->block_during_lab ? 'Ya' : 'Tidak' }}</td>
                            <td class="px-4 py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.domains.delete', $d) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-[#BE123C] hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="sheet p-5 h-fit">
        <h2 class="text-sm font-semibold text-[#13222E] mb-3">Tambah Aturan Domain</h2>
        <form method="POST" action="{{ route('admin.domains.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium mb-1">Pola domain</label>
                <input name="domain_pattern" type="text" required class="field font-mono-data" placeholder="contoh: kaggle.com">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Nama layanan</label>
                <input name="label" type="text" required class="field" placeholder="Kaggle">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Kategori</label>
                <select name="category" required class="field">
                    <option value="productive">Produktif</option>
                    <option value="neutral">Netral / AI</option>
                    <option value="distraction">Distraksi</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-xs">
                <input type="checkbox" name="block_during_lab" value="1">
                <span>Blokir saat jam wajib lab</span>
            </label>
            <button type="submit" class="btn-primary w-full">Simpan domain</button>
        </form>
    </div>
</div>
@endsection
