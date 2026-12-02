<?php

declare(strict_types=1);

namespace Tests\unit\PhpSso\Audit\AuditExport;

use PhpSso\Audit\AuditExport;
use PhpSso\Store\AuditLog;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(AuditExport::class, 'export')]
final class ExportTest extends TestCase
{
    /** @return array<string, mixed> */
    private function row(int $id, string $actor = 'alice', string $label = 'bob', array $detail = []): array
    {
        return ['id' => $id, 'at' => 1795337223, 'actor_sub' => 'sub-a', 'actor' => $actor, 'ip' => '203.0.113.7', 'action' => 'user.lock',
            'target_type' => 'user', 'target' => 'sub-x', 'target_label' => $label, 'detail' => $detail];
    }

    /** @param list<array<string, mixed>> $rows */
    private function log(array $rows): AuditLog
    {
        $log = $this->createStub(AuditLog::class);
        $log->method('search')->willReturnCallback(static fn (array $f, int $limit, int $offset): array => array_slice($rows, $offset, $limit));
        $log->method('count')->willReturn(count($rows));

        return $log;
    }

    public function testItWritesACsvWithAHeaderAndOneLinePerEntry(): void
    {
        // Arrange
        $export = new AuditExport($this->log([$this->row(1, detail: ['admin' => true])]));

        // Act
        $file = $export->export([], 'csv');

        // Assert
        $lines = explode("\n", trim($file['body']));
        self::assertSame('time_utc,actor,actor_sub,ip,action,target_type,target,target_label,detail', $lines[0]);
        self::assertSame('2026-11-22T08:47:03Z,alice,sub-a,203.0.113.7,user.lock,user,sub-x,bob,"{""admin"":true}"', $lines[1]);
        self::assertSame(1, $file['rows']);
        self::assertSame('text/csv; charset=utf-8', $file['content_type']);
    }

    public function testItKeepsASpreadsheetFromRunningANameAsAFormula(): void
    {
        // Arrange
        $export = new AuditExport($this->log([$this->row(1, actor: '=HYPERLINK("http://evil")', label: '@SUM(A1)')]));

        // Act
        $file = $export->export([], 'csv');

        // Assert
        self::assertStringContainsString("\"'=HYPERLINK(\"\"http://evil\"\")\"", $file['body']);
        self::assertStringContainsString("'@SUM(A1)", $file['body']);
    }

    public function testItWritesOneJsonObjectPerLineWithoutTheRowId(): void
    {
        // Arrange
        $export = new AuditExport($this->log([$this->row(1), $this->row(2, actor: 'carol')]));

        // Act
        $file = $export->export([], 'jsonl');

        // Assert
        $lines = explode("\n", trim($file['body']));
        self::assertCount(2, $lines);
        $first = json_decode($lines[0], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('alice', $first['actor']);
        self::assertSame('user.lock', $first['action']);
        self::assertArrayNotHasKey('id', $first);
        self::assertSame('carol', json_decode($lines[1], true, flags: JSON_THROW_ON_ERROR)['actor']);
    }

    public function testItStopsAtTheLimitAndSaysSo(): void
    {
        // Arrange
        $rows = [];
        for ($i = 1; $i <= 2500; $i++) {
            $rows[] = $this->row($i);
        }
        $export = new AuditExport($this->log($rows), 2000);

        // Act
        $file = $export->export([], 'jsonl');

        // Assert
        self::assertSame(2000, $file['rows']);
        self::assertTrue($file['truncated']);
    }

    public function testItIsNotTruncatedWhenTheLogIsExactlyAsLongAsTheLimit(): void
    {
        // Arrange
        $rows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $rows[] = $this->row($i);
        }
        $export = new AuditExport($this->log($rows), 2000);

        // Act
        $file = $export->export([], 'csv');

        // Assert
        self::assertSame(2000, $file['rows']);
        self::assertFalse($file['truncated']);
    }
}
