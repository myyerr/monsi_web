@extends('layouts.app')
@section('title', 'Progres Skripsi | MonSI')

@section('content')
<div class="mb-5">
    <h1 class="text-xl font-bold text-[var(--ink)]">Progres &amp; Tahapan Skripsi</h1>
    <p class="text-xs text-[var(--muted)] mt-0.5">{{ $student->user->name }} &bull; Pembimbing: {{ $student->supervisors->pluck('user.name')->join(', ') ?: '-' }}</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
    <div class="lg:col-span-8">
        @include('partials.thesis_progress', ['progress' => $progress, 'actionUrl' => null])
    </div>

    <div class="lg:col-span-4">
        <section class="sheet p-5">
            <h2 class="text-sm font-bold text-[var(--ink)] mb-1">Judul Skripsi</h2>
            <p class="text-xs text-[var(--muted)] mb-4">Perbarui judul skripsi Anda jika ada revisi dari pembimbing.</p>
            <form method="POST" action="{{ route('mahasiswa.stage.update') }}" class="space-y-3.5">
                @csrf
                <div>
                    <label for="st-title" class="block text-xs font-semibold mb-1">Judul skripsi saat ini</label>
                    <textarea id="st-title" name="thesis_title" rows="4" class="field" placeholder="Tuliskan judul skripsi Anda...">{{ old('thesis_title', $student->thesis_title) }}</textarea>
                </div>
                <button type="submit" class="btn-primary w-full">Simpan Judul Skripsi</button>
            </form>
        </section>
    </div>
</div>
@endsection
