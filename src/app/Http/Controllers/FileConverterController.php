<?php

namespace App\Http\Controllers;

use App\Services\FileConversion\FileConversionService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class FileConverterController extends Controller
{
    public function index(FileConversionService $service)
    {
        $categories = $service->categories();
        $conversions = $service->activeConversions();
        $seo = [
            'title' => 'Free Online File Converter – Documents, Images and Data | TopicTrail',
            'description' => 'Convert supported image and data files online for free. Choose a format, upload one file and download the result.',
            'canonical' => route('tools.file-converter'),
            'schema' => [[
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => 'Free Online File Converter',
                'url' => route('tools.file-converter'),
                'description' => 'Browse supported image and structured data file conversions.',
            ]],
        ];

        return view('tools.file-converter.index', compact('categories', 'conversions', 'seo'));
    }

    public function page(string $converter, FileConversionService $service)
    {
        $categories = $service->categories();
        if (isset($categories[$converter])) {
            $category = $categories[$converter];
            $conversions = $service->categoryConversions($category['key']);
            abort_if($conversions === [], 404);
            $seo = [
                'title' => $category['title'].' – Free Online File Converter | TopicTrail',
                'description' => $category['description'],
                'canonical' => route('tools.file-converter.page', $converter),
                'schema' => [[
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => $category['title'],
                    'url' => route('tools.file-converter.page', $converter),
                    'description' => $category['description'],
                ]],
            ];

            return view('tools.file-converter.category', compact('category', 'conversions', 'seo'));
        }

        $conversion = $service->activeConversions()[$converter] ?? null;
        abort_if($conversion === null, 404);

        $related = array_intersect_key(
            $service->activeConversions(),
            array_flip($conversion['related']),
        );
        $seo = [
            'title' => $conversion['seo_title'],
            'description' => $conversion['description'],
            'canonical' => route('tools.file-converter.page', $converter),
            'schema' => [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebApplication',
                    'name' => $conversion['from'].' to '.$conversion['to'].' Converter – '.config('app.name'),
                    'applicationCategory' => 'UtilitiesApplication',
                    'operatingSystem' => 'All',
                    'url' => route('tools.file-converter.page', $converter),
                    'description' => $conversion['description'],
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'File Converter', 'item' => route('tools.file-converter')],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $conversion['from'].' to '.$conversion['to'], 'item' => route('tools.file-converter.page', $converter)],
                    ],
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(
                        fn ($faq) => [
                            '@type' => 'Question',
                            'name' => $faq['question'],
                            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                        ],
                        $conversion['faq'],
                    ),
                ],
            ],
        ];

        return view('tools.file-converter.converter', compact('conversion', 'related', 'seo'));
    }

    public function convert(string $converter, Request $request, FileConversionService $service)
    {
        abort_unless(isset($service->activeConversions()[$converter]), 404);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.config('file-converter.max_upload_kb')],
        ]);

        try {
            $result = $service->convert($converter, $validated['file']);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            Log::error('File conversion failed unexpectedly.', [
                'converter' => $converter,
                'exception' => $exception,
            ]);

            return response()->json(['message' => 'The conversion could not be completed. Please try again.'], 500);
        }

        return response()->streamDownload(
            static function () use ($result): void {
                echo $result->contents;
            },
            'converted.'.$result->extension,
            [
                'Content-Type' => $result->mimeType,
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
