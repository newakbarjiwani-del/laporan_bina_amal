@extends('layouts.yayasan')

@section('title', 'Export Import Data')
@section('meta_description', 'Import data siswa Yayasan Bina Amal dari Excel.')

@section('yayasan_content')
<header class="page-hero">
    <p class="page-kicker">Master Data / Export Import Data</p>
    <div class="page-hero-row">
        <h2 class="page-title">Export Import Data</h2>
        <a href="{{ \App\Support\Portal::route('export-import.template') }}" class="btn-secondary shrink-0">Download Template</a>
    </div>
    <p class="page-subtitle">Pilih unit di dropdown, unggah Excel (NIS, NAMA, GENDER, KELAS, KELOMPOK, ANGKATAN, ALAMAT, GENUS, NO WA WALSAN), preview, lalu kirim.</p>
</header>

<article class="panel max-w-xl p-5">
    <form method="POST" action="{{ \App\Support\Portal::route('export-import.upload') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        <div>
            <label for="CODE01" class="form-label">Unit</label>
            <x-yayasan.select id="CODE01" name="CODE01" required autofocus>
                <option value="">Pilih sekolah</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->CODE01 }}" @selected(old('CODE01') === $school->CODE01)>
                        {{ $school->DESC01 }} ({{ $school->CODE01 }})
                    </option>
                @endforeach
            </x-yayasan.select>
        </div>
        <div>
            <label for="file" class="form-label">File Excel (.xlsx)</label>
            <input id="file" name="file" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required class="form-input">
        </div>
        <div class="pt-1">
            <button type="submit" class="btn-primary">Upload &amp; Preview</button>
        </div>
    </form>
</article>
@endsection
