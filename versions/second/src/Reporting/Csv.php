<?php
declare(strict_types=1);

namespace STS\Reporting;

final class Csv
{
    public static function encode(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'w+');
        if ($stream === false) {
            throw new \RuntimeException('CSV stream could not be created.');
        }
        try {
            foreach ([$headers, ...$rows] as $row) {
                $cells = array_map(static function (mixed $cell): string {
                    $value = $cell === null ? '' : (string) $cell;
                    if (preg_match('/^[\s\x{FEFF}\x00-\x1F]*[=+\-@]|^[\t\r\n]/u', $value) === 1) {
                        $value = "'" . $value;
                    }
                    return $value;
                }, array_values($row));
                fputcsv($stream, $cells, ',', '"', '', "\r\n");
            }
            rewind($stream);
            $content = stream_get_contents($stream);
            if ($content === false) {
                throw new \RuntimeException('CSV stream could not be read.');
            }
            return $content;
        } finally {
            fclose($stream);
        }
    }
}
