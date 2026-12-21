@extends('layouts.app')
@section('title', 'Persetujuan & Izin — MonSI Dosen')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Persetujuan Bimbingan &amp; Pengajuan Izin</h1>
    <p class="text-xs text-[#526575] mt-0.5">Kelola pendaftaran akun Wi-Fi mahasiswa baru dan izin tidak hadir lab.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <section class="sheet p-5 h-fit">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-semibold text-[#13222E]">Pengajuan Izin ({{ $pendingLeaves->count() }})</h2>
        </div>
        @forelse($pendingLeaves as $lv)
            <div class="p-3 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] text-xs mb-3 last:mb-0">
                <div class="font-semibold text-[#13222E]">{{ $lv->student->user->name }} <span class="font-mono-data text-[11px] text-[#526575]">{{ $lv->student->nim }}</span></div>
                <div class="text-[11px] text-[#526575] mt-0.5">{{ $lv->date->format('d M Y') }} &bull; {{ str_replace('_', ' ', $lv->type) }}</div>
                <p class="mt-1.5 text-[#13222E]">{{ $lv->reason }}</p>
                <div class="mt-2.5 flex gap-2">
                    <form method="POST" action="{{ route('dosen.leaves.decide', $lv) }}">
                        @csrf
                        <input type="hidden" name="decision" value="approved">
                        <button type="submit" class="btn-primary text-xs py-1 px-2.5">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('dosen.leaves.decide', $lv) }}">
                        @csrf
                        <input type="hidden" name="decision" value="rejected">
                        <button type="submit" class="btn-secondary text-xs py-1 px-2.5">Tolak</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="text-xs text-[#526575]">Tidak ada pengajuan izin yang menunggu persetujuan.</p>
        @endforelse
    </section>

    <section class="sheet p-5 h-fit">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-semibold text-[#13222E]">Pendaftaran Bimbingan Baru ({{ $pendingStudents->count() }})</h2>
        </div>
        @forelse($pendingStudents as $ps)
            <div class="p-3 rounded-lg bg-[#F5F7F9] border border-[#DCE3EA] text-xs mb-3 last:mb-0">
                <div class="font-semibold text-[#13222E]">{{ $ps->user->name }}</div>
                <div class="font-mono-data text-[11px] text-[#526575]">{{ $ps->nim }} &bull; {{ $ps->user->email }}</div>
                @if($ps->thesis_title)
                    <p class="text-[#526575] mt-1">{{ $ps->thesis_title }}</p>
                @endif
                <form method="POST" action="{{ route('dosen.students.approve', $ps) }}" class="mt-2.5">
                    @csrf
                    <button type="submit" class="btn-primary text-xs py-1 px-2.5">Setujui &amp; Aktifkan Wi-Fi</button>
                </form>
            </div>
        @empty
            <p class="text-xs text-[#526575]">Tidak ada pendaftaran mahasiswa baru yang menunggu.</p>
        @endforelse
    </section>
</div>
@endsection
