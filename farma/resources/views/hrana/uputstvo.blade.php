@extends('layouts.app')
@section('title', 'Uputstvo za hranu')

@include('partials._stil-panel')
@push('styles')
<style>
    .uputstvo { padding: 20px; line-height: 1.6; }
    .uputstvo h1 { font-size: 1.6rem; font-weight: 700; }
    .uputstvo h2 { font-size: 1.15rem; font-weight: 700; color: #2d6a4f; margin: 1.6rem 0 .5rem; }
    .uputstvo ol, .uputstvo ul { padding-left: 1.4rem; }
    .uputstvo li { margin-bottom: .35rem; }
    .uputstvo code { font: inherit; font-weight: 700; color: inherit; background: #eef6f1; padding: 0 5px; border-radius: 4px; }
</style>
@endpush

@section('content')
<div class="container mt-4 mb-5" style="max-width: 760px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <a href="{{ route('hrana.index') }}" class="text-secondary text-decoration-none py-2"><i class="bi bi-arrow-left me-1"></i>Hrana</a>
        <a href="{{ route('hrana.uputstvo.pdf') }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-pdf me-1"></i>Preuzmi PDF</a>
    </div>
    <article class="panel uputstvo">{!! $tekst !!}</article>
</div>
@endsection
