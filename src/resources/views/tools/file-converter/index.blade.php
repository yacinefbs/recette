@extends('pages.layout')

@section('hero')
    <section class="tt-hero tt-hero--page">
        <div class="container">
            <span class="tt-eyebrow">Free online tools</span>
            <h1>Free Online File Converter</h1>
            <p class="tt-lead">{{ $seo['description'] }}</p>
            <ul class="tt-crumbs">
                <li><a href="{{ url('/') }}">Home</a></li>
                <li aria-current="page">File Converter</li>
            </ul>
        </div>
    </section>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/file-converter.css') }}">
@endpush

@section('content')
    <section class="tt-file-converter" data-file-converter-page="index">
        <p class="tt-file-converter__intro">Choose a category or search the available converters. This first release focuses on structured data and PNG/JPG images; unsupported formats are not listed.</p>

        <label class="tt-file-converter__search">
            <span>Find a converter</span>
            <input class="form-control" type="search" placeholder="Search CSV to JSON, PNG to JPG..." aria-label="Search available file converters" data-file-converter-search>
        </label>

        <h2>Browse categories</h2>
        <div class="tt-file-converter__grid">
            @foreach ($categories as $slug => $category)
                @php($categoryConversions = array_filter($conversions, fn ($item) => $item['category'] === $category['key']))
                @if ($categoryConversions !== [])
                    <a class="tt-file-converter__card" href="{{ route('tools.file-converter.page', $slug) }}" data-file-converter-item data-search-text="{{ strtolower($category['title'].' '.$category['description'].' '.implode(' ', array_map(fn ($item) => $item['from'].' '.$item['to'], $categoryConversions))) }}">
                        <span class="tt-file-converter__eyebrow">{{ count($categoryConversions) }} available conversions</span>
                        <h3>{{ $category['title'] }}</h3>
                        <p>{{ $category['description'] }}</p>
                        <span class="tt-file-converter__formats">{{ implode(' · ', array_unique(array_map(fn ($item) => $item['from'].' → '.$item['to'], $categoryConversions))) }}</span>
                    </a>
                @endif
            @endforeach
        </div>

        <h2 class="mt-5">Available converters</h2>
        <div class="tt-file-converter__grid">
            @foreach ($conversions as $slug => $conversion)
                <a class="tt-file-converter__card" href="{{ route('tools.file-converter.page', $slug) }}" data-file-converter-item data-search-text="{{ strtolower($conversion['from'].' to '.$conversion['to'].' '.$conversion['description']) }}">
                    <span class="tt-file-converter__eyebrow">{{ ucfirst($conversion['category']) }} converter</span>
                    <h3>{{ $conversion['from'] }} to {{ $conversion['to'] }}</h3>
                    <p>{{ $conversion['description'] }}</p>
                    <span class="tt-file-converter__link">Open converter &rarr;</span>
                </a>
            @endforeach
        </div>
        <p class="tt-file-converter__empty" data-file-converter-empty hidden>No available converter matches that search.</p>

        <aside class="tt-file-converter__privacy">
            <h2>File privacy</h2>
            <p>Files are handled for the conversion request and are not intentionally saved to public storage. The current limit is one file up to {{ number_format(config('file-converter.max_upload_kb') / 1024, 0) }} MB per conversion.</p>
        </aside>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/file-converter.js') }}" defer></script>
@endpush
