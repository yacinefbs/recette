<?php

namespace App\Services\FileConversion;

use DomainException;
use Illuminate\Http\UploadedFile;
use JsonException;
use SimpleXMLElement;

class StructuredDataDriver implements ConversionDriver
{
    public function supports(array $conversion): bool
    {
        return true;
    }

    public function convert(UploadedFile $file, array $conversion): FileConversionResult
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $conversion['input_extensions'], true)) {
            throw new DomainException('Choose a file with the expected .'.implode(' or .', $conversion['input_extensions']).' extension.');
        }

        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new DomainException('The uploaded file could not be read.');
        }

        $converted = match ($conversion['slug']) {
            'csv-to-json' => $this->csvToJson($contents),
            'json-to-csv' => $this->jsonToCsv($contents),
            'xml-to-json' => $this->xmlToJson($contents),
            default => throw new DomainException('This data conversion is not available.'),
        };

        return new FileConversionResult(
            $converted,
            $conversion['output_extension'],
            $conversion['output_extension'] === 'csv' ? 'text/csv; charset=UTF-8' : 'application/json; charset=UTF-8',
        );
    }

    private function csvToJson(string $contents): string
    {
        if (str_contains($contents, "\0") || ! mb_check_encoding($contents, 'UTF-8')) {
            throw new DomainException('The CSV file must contain valid UTF-8 text.');
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);
        $firstLine = fgets($stream);
        if ($firstLine === false) {
            fclose($stream);
            throw new DomainException('The CSV file is empty.');
        }

        $delimiter = $this->detectDelimiter($firstLine);
        rewind($stream);
        $headers = fgetcsv($stream, 0, $delimiter, '"', '');
        if ($headers === false || $headers === [null]) {
            fclose($stream);
            throw new DomainException('The CSV file must include a header row.');
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $headers = array_map(fn ($header) => trim((string) $header), $headers);
        if (count($headers) > config('file-converter.max_csv_columns') || in_array('', $headers, true) || count(array_unique($headers)) !== count($headers)) {
            fclose($stream);
            throw new DomainException('CSV headers must be non-empty, unique and within the supported column limit.');
        }

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            if (count($row) !== count($headers)) {
                fclose($stream);
                throw new DomainException('Each CSV row must have the same number of columns as the header.');
            }
            $rows[] = array_combine($headers, $row);
            if (count($rows) > config('file-converter.max_csv_rows')) {
                fclose($stream);
                throw new DomainException('The CSV file exceeds the supported row limit.');
            }
        }
        fclose($stream);

        return $this->encodeJson($rows);
    }

    private function jsonToCsv(string $contents): string
    {
        try {
            $rows = json_decode($contents, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new DomainException('The JSON file is not valid JSON.');
        }

        if (! is_array($rows) || $rows === [] || count($rows) > config('file-converter.max_csv_rows')) {
            throw new DomainException('JSON must be a non-empty array of objects within the supported row limit.');
        }

        $objects = [];
        $headers = [];
        foreach ($rows as $row) {
            if (! is_object($row)) {
                throw new DomainException('Every item in the JSON array must be an object.');
            }

            $values = get_object_vars($row);
            if ($values === []) {
                throw new DomainException('Each JSON object must contain at least one field.');
            }
            $objects[] = $values;
            $headers = array_values(array_unique(array_merge($headers, array_keys($values))));
        }

        if (count($headers) > config('file-converter.max_csv_columns')) {
            throw new DomainException('The JSON file exceeds the supported column limit.');
        }

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, array_map(fn ($header) => $this->safeSpreadsheetCell((string) $header), $headers), ',', '"', '');
        foreach ($objects as $object) {
            $values = [];
            foreach ($headers as $header) {
                $value = $object[$header] ?? null;
                $cell = is_scalar($value) || $value === null
                    ? (string) ($value ?? '')
                    : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                $values[] = $this->safeSpreadsheetCell($cell);
            }
            fputcsv($stream, $values, ',', '"', '');
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    private function xmlToJson(string $contents): string
    {
        if (str_contains($contents, "\0") || ! mb_check_encoding($contents, 'UTF-8')) {
            throw new DomainException('The XML file must contain valid UTF-8 text.');
        }

        $previousErrorState = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($contents, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_NOBLANKS);
            if (! $xml) {
                throw new DomainException('The XML file is not well-formed.');
            }
            if ($xml->getNamespaces(true) !== []) {
                throw new DomainException('XML namespaces are not supported by this converter yet.');
            }

            return $this->encodeJson([$xml->getName() => $this->elementToArray($xml)]);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorState);
        }
    }

    private function elementToArray(SimpleXMLElement $element): mixed
    {
        $attributes = [];
        foreach ($element->attributes() as $name => $value) {
            $attributes[$name] = (string) $value;
        }

        $children = [];
        foreach ($element->children() as $child) {
            $children[$child->getName()][] = $this->elementToArray($child);
        }
        foreach ($children as $name => $values) {
            $children[$name] = count($values) === 1 ? $values[0] : $values;
        }

        $text = trim((string) $element);
        if ($attributes === [] && $children === []) {
            return $text;
        }

        $result = $children;
        if ($attributes !== []) {
            $result['@attributes'] = $attributes;
        }
        if ($text !== '' && $children !== []) {
            $result['@value'] = $text;
        } elseif ($text !== '' && $attributes !== []) {
            $result['@value'] = $text;
        }

        return $result;
    }

    private function detectDelimiter(string $line): string
    {
        $candidates = [',', ';', "\t", '|'];
        $counts = array_map(fn ($delimiter) => count(str_getcsv($line, $delimiter, '"', '')), $candidates);
        $index = array_search(max($counts), $counts, true);

        return $counts[$index] > 1 ? $candidates[$index] : ',';
    }

    private function safeSpreadsheetCell(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }

    private function encodeJson(array $value): string
    {
        try {
            return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new DomainException('The file contains data that cannot be represented as JSON.');
        }
    }
}
