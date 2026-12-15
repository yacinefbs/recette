@extends('pages.layout')

@section('hero')
    <section class="tt-hero tt-hero--page">
        <div class="container">
            <span class="tt-eyebrow">File Converter</span>
            <h1>{{ $category['title'] }}</h1>
            <p class="tt-lead">{{ $category['description'] }}</p>
            <ul class="tt-crumbs">
                <li><a href="{{ url('/') }}">Home</a></li>
                <li><a href="{{ route('tools.file-converter') }}">File Converter</a></li>
                <li aria-current="page">{{ $category['title'] }}</li>
            </ul>
        </div>
    </section>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/file-converter.css') }}">
@endpush

@section('content')
    <section class="tt-file-converter" data-file-converter-page="{{ $category['key'] }}">
        <p class="tt-file-converter__intro">{{ $category['intro'] }}</p>
        <h2>Available {{ strtolower($category['title']) }}s</h2>
        <div class="tt-file-converter__grid">
            @foreach ($conversions as $slug => $conversion)
                <a class="tt-file-converter__card" href="{{ route('tools.file-converter.page', $slug) }}">
                    <span class="tt-file-converter__eyebrow">{{ $conversion['from'] }} &rarr; {{ $conversion['to'] }}</span>
                    <h3>{{ $conversion['from'] }} to {{ $conversion['to'] }} Converter</h3>
                    <p>{{ $conversion['description'] }}</p>
                    <span class="tt-file-converter__link">Open converter &rarr;</span>
                </a>
            @endforeach
        </div>
        <p class="mt-4"><a href="{{ route('tools.file-converter') }}">Browse all available file converters</a></p>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/file-converter.js') }}" defer></script>
@endpush
