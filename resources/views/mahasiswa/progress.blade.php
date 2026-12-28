@extends('layouts.app')
@section('title', 'Progres Skripsi | MonSI')

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-bold text-[#122026]">Progres &amp; Tahapan Skripsi</h1>
    <p class="text-xs text-[#4B5E63] mt-0.5">{{ $student->user->name }} &bull; Pembimbing: {{ $student->supervisors->pluck('user.name')->join(', ') ?: '-' }}</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <div class="lg:col-span-8">
        @include('partials.thesis_progress', ['progress' => $progress, 'actionUrl' => route('mahasiswa.progress.update')])
    </div>

    <div class="lg:col-span-4">
        <section class="sheet p-5">
            <h2 class="text-sm font-bold text-[#122026] mb-1">Perbarui Tahap Milestone</h2>
            <p class="text-xs text-[#4B5E63] mb-4">Naikkan tahapan saat selesai bab atau sidang untuk membuka badge dan membagikan kabar ke Feed Lab.</p>
            <form method="POST" action="{{ route('mahasiswa.stage.update') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label for="st-stage" class="block text-xs font-semibold mb-1">Tahap saat ini</label>
                    <select id="st-stage" name="current_stage" class="field">
                        @foreach($stages as $key => $label)
                            <option value="{{ $key }}" @selected($student->current_stage === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="st-title" class="block text-xs font-semibold mb-1">Judul skripsi</label>
                    <textarea id="st-title" name="thesis_title" rows="3" class="field">{{ old('thesis_title', $student->thesis_title) }}</textarea>
                </div>
                <button type="submit" class="btn-primary w-full">Perbarui &amp; Bagikan Progres</button>
            </form>
        </section>
    </div>
</div>
@endsection
