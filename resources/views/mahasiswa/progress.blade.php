@extends('layouts.app')
@section('title', 'Progres Skripsi — MonSI')

@section('content')
<div class="mb-6">
    <h1 class="text-xl font-bold text-[#13222E]">Progres &amp; Tahapan Skripsi</h1>
    <p class="text-xs text-[#526575] mt-0.5">{{ $student->user->name }} &bull; Pembimbing: {{ $student->supervisors->pluck('user.name')->join(', ') ?: '-' }}</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2">
        @include('partials.thesis_progress', ['progress' => $progress, 'actionUrl' => route('mahasiswa.progress.update')])
    </div>

    <div class="space-y-5">
        <section class="sheet p-5">
            <h2 class="text-sm font-semibold text-[#13222E] mb-1">Perbarui Tahap Milestone</h2>
            <p class="text-xs text-[#526575] mb-3">Naikkan tahapan saat selesai bab/sidang untuk membuka badge dan membagikan kabar ke Feed Lab.</p>
            <form method="POST" action="{{ route('mahasiswa.stage.update') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium mb-1">Tahap saat ini</label>
                    <select name="current_stage" class="field">
                        @foreach($stages as $key => $label)
                            <option value="{{ $key }}" @selected($student->current_stage === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Judul skripsi</label>
                    <textarea name="thesis_title" rows="3" class="field">{{ old('thesis_title', $student->thesis_title) }}</textarea>
                </div>
                <button type="submit" class="btn-primary w-full">Perbarui &amp; Bagikan Progres</button>
            </form>
        </section>
    </div>
</div>
@endsection
