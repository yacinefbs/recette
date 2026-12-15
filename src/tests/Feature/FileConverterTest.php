<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FileConverterTest extends TestCase
{
    public function test_file_converter_pages_only_list_supported_conversions(): void
    {
        $this->get(route('tools.file-converter'))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('tools.file-converter').'">', false)
            ->assertSee(asset('assets/images/social/file-converter-og.jpg'))
            ->assertSee(route('tools.file-converter.page', 'data-converter'))
            ->assertSee(route('tools.file-converter.page', 'csv-to-json'))
            ->assertSee(route('tools.file-converter.page', 'png-to-jpg'))
            ->assertSee(route('tools.file-converter.page', 'jpg-to-png'))
            ->assertSee('Find a converter');

        $this->get(route('tools.file-converter.page', 'csv-to-json'))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('tools.file-converter.page', 'csv-to-json').'">', false)
            ->assertSee('How to convert CSV to JSON')
            ->assertSee('Frequently asked questions');

        if (! Schema::hasTable('recipes')) {
            Schema::create('recipes', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('image_path')->nullable();
                $table->timestamps();
            });
        }

        $sitemap = $this->get('/sitemap.xml')->assertOk();
        $sitemap->assertSee('<loc>'.route('tools.file-converter').'</loc>', false)
            ->assertSee('<loc>'.route('tools.file-converter.page', 'data-converter').'</loc>', false)
            ->assertSee('<loc>'.route('tools.file-converter.page', 'csv-to-json').'</loc>', false);

        $this->get('/llms.txt')->assertOk()->assertSee(route('tools.file-converter'));
        $this->get(route('tools.file-converter.page', 'mp4-to-mp3'))->assertNotFound();
    }

    public function test_csv_to_json_converts_header_rows_and_detects_semicolon_delimiters(): void
    {
        $response = $this->post(route('tools.file-converter.convert', 'csv-to-json'), [
            'file' => UploadedFile::fake()->createWithContent('people.csv', "name;age\nAda;36\nGrace;85\n"),
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertHeader('content-type', 'application/json; charset=UTF-8')
            ->assertDownload('converted.json');

        $this->assertSame(
            "[\n    {\n        \"name\": \"Ada\",\n        \"age\": \"36\"\n    },\n    {\n        \"name\": \"Grace\",\n        \"age\": \"85\"\n    }\n]",
            $response->streamedContent(),
        );
    }

    public function test_json_to_csv_preserves_nested_values_as_json_cells(): void
    {
        $response = $this->post(route('tools.file-converter.convert', 'json-to-csv'), [
            'file' => UploadedFile::fake()->createWithContent(
                'data.json',
                '[{"name":"Ada","profile":{"city":"London"}},{"name":"Grace","active":true}]',
            ),
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertDownload('converted.csv');
        $this->assertSame(
            "name,profile,active\nAda,\"{\"\"city\"\":\"\"London\"\"}\",\nGrace,,1\n",
            $response->streamedContent(),
        );
    }

    public function test_json_to_csv_neutralizes_spreadsheet_formulas(): void
    {
        $response = $this->post(route('tools.file-converter.convert', 'json-to-csv'), [
            'file' => UploadedFile::fake()->createWithContent('data.json', '[{"value":"=1+1"}]'),
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertDownload('converted.csv');
        $this->assertSame("value\n'=1+1\n", $response->streamedContent());
    }

    public function test_xml_to_json_preserves_attributes_and_repeated_elements(): void
    {
        $response = $this->post(route('tools.file-converter.convert', 'xml-to-json'), [
            'file' => UploadedFile::fake()->createWithContent(
                'data.xml',
                '<catalog source="test"><item>one</item><item>two</item></catalog>',
            ),
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertDownload('converted.json');
        $this->assertSame(
            "{\n    \"catalog\": {\n        \"item\": [\n            \"one\",\n            \"two\"\n        ],\n        \"@attributes\": {\n            \"source\": \"test\"\n        }\n    }\n}",
            $response->streamedContent(),
        );
    }

    public function test_structured_data_converters_reject_mismatched_and_malformed_files(): void
    {
        $this->post(route('tools.file-converter.convert', 'csv-to-json'), [
            'file' => UploadedFile::fake()->createWithContent('data.txt', "name,age\nAda,36"),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Choose a file with the expected .csv extension.');

        $this->post(route('tools.file-converter.convert', 'xml-to-json'), [
            'file' => UploadedFile::fake()->createWithContent('data.xml', '<root>'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'The XML file is not well-formed.');
    }

    public function test_png_to_jpg_returns_a_valid_image_download(): void
    {
        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        $response = $this->post(route('tools.file-converter.convert', 'png-to-jpg'), [
            'file' => UploadedFile::fake()->createWithContent('source.png', $png),
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertHeader('content-type', 'image/jpeg')
            ->assertDownload('converted.jpg');

        $converted = imagecreatefromstring($response->streamedContent());
        $this->assertNotFalse($converted);
        $this->assertSame(2, imagesx($converted));
        $this->assertSame(2, imagesy($converted));
        imagedestroy($converted);
    }

    public function test_jpg_to_png_returns_a_valid_image_download(): void
    {
        $image = imagecreatetruecolor(3, 2);
        ob_start();
        imagejpeg($image);
        $jpeg = ob_get_clean();
        imagedestroy($image);

        $response = $this->post(route('tools.file-converter.convert', 'jpg-to-png'), [
            'file' => UploadedFile::fake()->createWithContent('source.jpg', $jpeg),
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertDownload('converted.png');

        $converted = imagecreatefromstring($response->streamedContent());
        $this->assertNotFalse($converted);
        $this->assertSame(3, imagesx($converted));
        $this->assertSame(2, imagesy($converted));
        imagedestroy($converted);
    }

    public function test_uploads_over_the_configured_limit_are_rejected(): void
    {
        $this->post(route('tools.file-converter.convert', 'csv-to-json'), [
            'file' => UploadedFile::fake()->createWithContent('large.csv', str_repeat('a', 2100000)),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');
    }
}
