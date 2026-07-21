<?php
class CsvExporter {
    public static function output(string $filename, array $headers, array $rows): void {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::sanitizeRow($headers), ';');
        foreach ($rows as $row) {
            fputcsv($out, self::sanitizeRow($row), ';');
        }
        fclose($out);
        exit;
    }

    private static function sanitizeRow(array $row): array {
        return array_map(function ($value) {
            $value = (string)($value ?? '');
            return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
        }, $row);
    }
}
?>
