<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\DeviceAuthorizationLog;

use PhpSso\Store\Sql\SqlDeviceAuthorizationLog;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestConnection;

#[CoversMethod(SqlDeviceAuthorizationLog::class, 'times')]
#[CoversMethod(SqlDeviceAuthorizationLog::class, 'record')]
final class TimesTest extends TestCase
{
    public function testItListsTheRequestsOfOneAddressSinceATimeOldestFirst(): void
    {
        // Arrange
        $log = new SqlDeviceAuthorizationLog(TestConnection::open());
        $log->record('203.0.113.7', 300, 0);
        $log->record('203.0.113.7', 100, 0);
        $log->record('198.51.100.9', 200, 0);

        // Act
        $times = $log->times('203.0.113.7', 50);

        // Assert
        self::assertSame([100, 300], $times);
    }

    public function testRecordingForgetsTheRequestsThatLeftTheWindow(): void
    {
        // Arrange
        $log = new SqlDeviceAuthorizationLog(TestConnection::open());
        $log->record('203.0.113.7', 100, 0);

        // Act
        $log->record('203.0.113.7', 900, 500);

        // Assert
        self::assertSame([900], $log->times('203.0.113.7', 0));
    }
}
