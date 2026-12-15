@extends('pages.layout')

@section('hero')
    <section class="tt-hero tt-hero--page">
        <div class="container">
            <span class="tt-eyebrow">Free {{ $conversion['from'] }} to {{ $conversion['to'] }} tool</span>
            <h1>{{ $conversion['from'] }} to {{ $conversion['to'] }} Converter</h1>
            <p class="tt-lead">{{ $conversion['description'] }}</p>
            <ul class="tt-crumbs">
                <li><a href="{{ url('/') }}">Home</a></li>
                <li><a href="{{ route('tools.file-converter') }}">File Converter</a></li>
                <li><a href="{{ route('tools.file-converter.page', $conversion['category'].'-converter') }}">{{ ucfirst($conversion['category']) }} Converter</a></li>
                <li aria-current="page">{{ $conversion['from'] }} to {{ $conversion['to'] }}</li>
            </ul>
        </div>
    </section>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/css/file-converter.css') }}">
@endpush

@section('content')
    <article class="tt-file-converter" data-file-converter-page="{{ $conversion['slug'] }}">
        <p class="tt-file-converter__intro">{{ $conversion['intro'] }}</p>
        <section class="tt-file-converter__upload" aria-labelledby="file-converter-upload-heading">
            <h2 id="file-converter-upload-heading">Convert {{ $conversion['from'] }} to {{ $conversion['to'] }}</h2>
            <form action="{{ route('tools.file-converter.convert', $conversion['slug']) }}" method="POST" enctype="multipart/form-data" data-file-converter-form data-converter="{{ $conversion['slug'] }}" data-output-filename="converted.{{ $conversion['output_extension'] }}">
                @csrf
                <label class="tt-file-converter__dropzone" data-file-converter-dropzone>
                    <input type="file" name="file" accept="{{ implode(',', array_map(fn ($extension) => '.'.$extension, $conversion['input_extensions'])) }}" required data-file-converter-input>
                    <span class="tt-file-converter__dropzone-title">Choose a {{ $conversion['from'] }} file or drop it here</span>
                    <span class="tt-file-converter__file-name" data-file-converter-file-name>No file selected</span>
                    <span class="tt-file-converter__limit">One file · Up to {{ number_format(config('file-converter.max_upload_kb') / 1024, 0) }} MB</span>
                </label>
                <button class="tt-file-converter__button" type="submit" disabled>Convert to {{ $conversion['to'] }}</button>
                <p class="tt-file-converter__status" role="status" aria-live="polite" data-file-converter-status></p>
                <p class="tt-file-converter__error" role="alert" hidden data-file-converter-error></p>
            </form>
        </section>

        <section class="tt-file-converter__instructions">
            <h2>How to convert {{ $conversion['from'] }} to {{ $conversion['to'] }}</h2>
            <ol>
                @foreach ($conversion['steps'] as $step)
                    <li>{{ $step }}</li>
                @endforeach
            </ol>
            <h2>About this conversion</h2>
            <p>{{ $conversion['intro'] }}</p>
            <p>Only one file is processed per request. The upload is limited to {{ number_format(config('file-converter.max_upload_kb') / 1024, 0) }} MB. The converter returns a clear error if the file is malformed, exceeds the supported limits or does not match the selected source format.</p>
            @if ($conversion['slug'] === 'json-to-csv')
                <p>Text that could be evaluated as a spreadsheet formula is prefixed with an apostrophe in the CSV output.</p>
            @endif
            <h2>File privacy</h2>
            <p>The uploaded file is processed for this request and is not intentionally saved to public storage. The converted result is returned directly to your browser; the converter does not store a conversion history.</p>
        </section>

        <section class="tt-file-converter__faq">
            <h2>Frequently asked questions</h2>
            @foreach ($conversion['faq'] as $faq)
                <h3>{{ $faq['question'] }}</h3>
                <p>{{ $faq['answer'] }}</p>
            @endforeach
        </section>

        @if ($related !== [])
            <nav class="tt-file-converter__related" aria-label="Related converters">
                <h2>Related converters</h2>
                <ul>
                    @foreach ($related as $slug => $item)
                        <li><a href="{{ route('tools.file-converter.page', $slug) }}">{{ $item['from'] }} to {{ $item['to'] }} Converter</a></li>
                    @endforeach
                    <li><a href="{{ route('tools.file-converter.page', $conversion['category'].'-converter') }}">{{ ucfirst($conversion['category']) }} Converter</a></li>
                </ul>
            </nav>
        @endif
    </article>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/file-converter.js') }}" defer></script>
@endpush
