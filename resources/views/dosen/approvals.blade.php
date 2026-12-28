@extends('layouts.app')
@section('title', 'Persetujuan & Izin | MonSI Dosen')

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-bold text-[#122026]">Persetujuan Bimbingan &amp; Pengajuan Izin</h1>
    <p class="text-xs text-[#4B5E63] mt-0.5">Kelola pendaftaran akun Wi-Fi mahasiswa baru dan pengajuan izin tidak hadir lab.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
    <section class="sheet overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#DCE1DC] flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#122026]">Pengajuan Izin</h2>
            <span class="pill {{ $pendingLeaves->isNotEmpty() ? 'pill-amber' : 'pill-slate' }} font-mono-data">{{ $pendingLeaves->count() }} menunggu</span>
        </div>
        <div class="p-4 space-y-3">
            @forelse($pendingLeaves as $lv)
                <div class="p-3.5 rounded-xl bg-[#F3F4F0] border border-[#DCE1DC] text-xs flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-[#122026]">{{ $lv->student->user->name }} <span class="font-mono-data text-[11px] font-normal text-[#4B5E63]">{{ $lv->student->nim }}</span></div>
                        <div class="text-[11px] text-[#4B5E63] mt-0.5">{{ $lv->date->format('d M Y') }} &bull; {{ str_replace('_', ' ', $lv->type) }}</div>
                        <p class="mt-2 text-[#122026] leading-relaxed">{{ $lv->reason }}</p>
                        @if($lv->attachment_path)
                            @php $isImg = preg_match('/\.(jpe?g|png|webp)$/i', $lv->attachment_path); @endphp
                            <div class="mt-2">
                                <a href="{{ asset('storage/'.$lv->attachment_path) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-semibold text-[#5A6A18] hover:underline">
                                    Lihat bukti {{ $isImg ? 'foto' : 'surat' }}
                                </a>
                                @if($isImg)
                                    <a href="{{ asset('storage/'.$lv->attachment_path) }}" target="_blank" rel="noopener" class="block mt-1.5">
                                        <img src="{{ asset('storage/'.$lv->attachment_path) }}" alt="Bukti izin {{ $lv->student->user->name }}" width="160" height="100" class="rounded-lg border border-[#2A2B22]/30 max-h-28 w-auto object-cover">
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <form method="POST" action="{{ route('dosen.leaves.decide', $lv) }}">
                            @csrf
                            <input type="hidden" name="decision" value="approved">
                            <button type="submit" aria-label="Setujui izin {{ $lv->student->user->name }}" title="Setujui izin" class="icon-btn bg-[#0F766E]">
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
                <p class="text-xs text-[#4B5E63] py-2">Tidak ada pengajuan izin yang menunggu persetujuan.</p>
            @endforelse
        </div>
    </section>

    <section class="sheet overflow-hidden">
        <div class="px-5 py-3.5 border-b border-[#DCE1DC] flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#122026]">Pendaftaran Bimbingan Baru</h2>
            <span class="pill {{ $pendingStudents->isNotEmpty() ? 'pill-amber' : 'pill-slate' }} font-mono-data">{{ $pendingStudents->count() }} menunggu</span>
        </div>
        <div class="p-4 space-y-3">
            @forelse($pendingStudents as $ps)
                <div class="p-3.5 rounded-xl bg-[#F3F4F0] border border-[#DCE1DC] text-xs flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-bold text-[#122026]">{{ $ps->user->name }}</div>
                        <div class="font-mono-data text-[11px] text-[#4B5E63] mt-0.5">{{ $ps->nim }} &bull; {{ $ps->prodi }} ({{ $ps->angkatan }})</div>
                        <div class="font-mono-data text-[11px] text-[#4B5E63]">{{ $ps->user->email }}</div>
                        @if($ps->thesis_title)
                            <p class="text-[#122026] mt-1.5 leading-relaxed">{{ $ps->thesis_title }}</p>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('dosen.students.approve', $ps) }}" class="shrink-0">
                        @csrf
                        <button type="submit" aria-label="Setujui dan aktifkan Wi-Fi {{ $ps->user->name }}" title="Setujui & Aktifkan Wi-Fi" class="icon-btn bg-[#0F766E]">
                            <svg class="w-4 h-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        </button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-[#4B5E63] py-2">Tidak ada pendaftaran mahasiswa baru yang menunggu.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
