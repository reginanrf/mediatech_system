<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCsv
{
    public static function download(string $name, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $output = fopen('php://output', 'wb');
            fputcsv($output, $headers, ',', '"', '');
            foreach ($rows as $row) {
                $cells = array_map(static fn ($value) => is_string($value) && preg_match('/^\s*[=+@\-\t\r]/u', $value)
                    ? "'".$value : $value, array_values((array) $row));
                fputcsv($output, $cells, ',', '"', '');
            }
            fclose($output);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
