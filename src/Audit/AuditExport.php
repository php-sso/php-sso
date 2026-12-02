<?php

declare(strict_types=1);

namespace PhpSso\Audit;

use PhpSso\Store\AuditLog;

/**
 * The audit log as a file: CSV for a spreadsheet, or JSON Lines (one JSON object per line, like `SSO_AUDIT_STREAM`) for a log system.
 * Newest first, for the same filters as the audit page, and never more than {@see self::LIMIT} entries, so one request cannot read the whole table into memory.
 *
 * @phpstan-import-type Filter from AuditLog
 */
final class AuditExport
{
    public const LIMIT = 100000;

    public const FORMATS = ['csv', 'jsonl'];

    private const BATCH = 1000;

    private const COLUMNS = ['time_utc', 'actor', 'actor_sub', 'ip', 'action', 'target_type', 'target', 'target_label', 'detail'];

    /** @param positive-int $limit the most entries one export holds (a parameter for the tests) */
    public function __construct(private AuditLog $log, private int $limit = self::LIMIT)
    {
    }

    /**
     * @param Filter $filter
     * @param 'csv'|'jsonl' $format
     * @return array{body: string, content_type: string, extension: string, rows: int, truncated: bool}
     */
    public function export(array $filter, string $format): array
    {
        $rows = [];
        $truncated = false;
        for ($offset = 0; ; $offset += self::BATCH) {
            $want = min(self::BATCH, $this->limit - $offset);
            $batch = $this->log->search($filter, $want, $offset);
            array_push($rows, ...$batch);
            if (count($batch) < $want) {
                break;
            }
            if ($offset + $want >= $this->limit) {
                $truncated = $this->log->count($filter) > $this->limit;
                break;
            }
        }

        return $format === 'csv'
            ? ['body' => $this->csv($rows), 'content_type' => 'text/csv; charset=utf-8', 'extension' => 'csv', 'rows' => count($rows), 'truncated' => $truncated]
            : ['body' => $this->jsonLines($rows), 'content_type' => 'application/x-ndjson; charset=utf-8', 'extension' => 'jsonl', 'rows' => count($rows), 'truncated' => $truncated];
    }

    /** @param list<array<string, mixed>> $rows */
    private function csv(array $rows): string
    {
        $out = fopen('php://temp', 'w+');
        assert($out !== false);
        fputcsv($out, self::COLUMNS, ',', '"', '', "\n");
        foreach ($rows as $row) {
            fputcsv($out, array_map($this->safeCell(...), [
                gmdate('Y-m-d\TH:i:s\Z', (int) $row['at']), $row['actor'], $row['actor_sub'] ?? '', $row['ip'], $row['action'],
                $row['target_type'] ?? '', $row['target'] ?? '', $row['target_label'] ?? '',
                $row['detail'] === [] ? '' : json_encode($row['detail'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]), ',', '"', '', "\n");
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** @param list<array<string, mixed>> $rows */
    private function jsonLines(array $rows): string
    {
        $lines = '';
        foreach ($rows as $row) {
            unset($row['id']);
            $lines .= json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
        }

        return $lines;
    }

    /** A spreadsheet runs a cell that starts with one of these as a formula, and a name or a label is typed by people. */
    private function safeCell(mixed $value): string
    {
        $text = (string) $value;

        return $text !== '' && strpbrk($text[0], "=+-@\t\r") !== false ? "'" . $text : $text;
    }
}
