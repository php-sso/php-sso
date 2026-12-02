<?php

declare(strict_types=1);

namespace Tests\unit\PhpSso\OAuth\DeviceAuthorizationThrottle;

use PhpSso\OAuth\DeviceAuthorizationThrottle;
use PhpSso\Store\DeviceAuthorizationLog;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(DeviceAuthorizationThrottle::class, 'lockedFor')]
#[CoversMethod(DeviceAuthorizationThrottle::class, 'record')]
final class LockedForTest extends TestCase
{
    private const NOW = 10000;

    public function testItAllowsRequestsUntilTheLimitIsReached(): void
    {
        // Arrange
        $throttle = new DeviceAuthorizationThrottle($this->log(), ['per_ip' => 3, 'window_seconds' => 600]);
        $throttle->record('203.0.113.7', self::NOW - 10);
        $throttle->record('203.0.113.7', self::NOW - 9);

        // Act
        $wait = $throttle->lockedFor('203.0.113.7', self::NOW);

        // Assert
        self::assertNull($wait);
    }

    public function testItLocksTheAddressOnceTheLimitIsReachedUntilTheOldestRequestLeavesTheWindow(): void
    {
        // Arrange
        $throttle = new DeviceAuthorizationThrottle($this->log(), ['per_ip' => 3, 'window_seconds' => 600]);
        foreach ([100, 50, 10] as $secondsAgo) {
            $throttle->record('203.0.113.7', self::NOW - $secondsAgo);
        }

        // Act
        $wait = $throttle->lockedFor('203.0.113.7', self::NOW);

        // Assert
        self::assertSame(500, $wait);
    }

    public function testAnotherAddressIsNotAffected(): void
    {
        // Arrange
        $throttle = new DeviceAuthorizationThrottle($this->log(), ['per_ip' => 1, 'window_seconds' => 600]);
        $throttle->record('203.0.113.7', self::NOW - 10);

        // Act
        $wait = $throttle->lockedFor('198.51.100.9', self::NOW);

        // Assert
        self::assertNull($wait);
    }

    public function testRequestsOutsideTheWindowDoNotCount(): void
    {
        // Arrange
        $throttle = new DeviceAuthorizationThrottle($this->log(), ['per_ip' => 1, 'window_seconds' => 600]);
        $throttle->record('203.0.113.7', self::NOW - 601);

        // Act
        $wait = $throttle->lockedFor('203.0.113.7', self::NOW);

        // Assert
        self::assertNull($wait);
    }

    public function testItNeverLocksWhenSwitchedOff(): void
    {
        // Arrange
        $throttle = new DeviceAuthorizationThrottle($this->log(), ['enabled' => false, 'per_ip' => 1]);
        $throttle->record('203.0.113.7', self::NOW - 1);
        $throttle->record('203.0.113.7', self::NOW - 1);

        // Act
        $wait = $throttle->lockedFor('203.0.113.7', self::NOW);

        // Assert
        self::assertNull($wait);
    }

    private function log(): DeviceAuthorizationLog
    {
        return new class implements DeviceAuthorizationLog {
            /** @var array<string, list<int>> */
            private array $times = [];

            public function times(string $ip, int $since): array
            {
                return array_values(array_filter($this->times[$ip] ?? [], static fn (int $t): bool => $t > $since));
            }

            public function record(string $ip, int $at, int $keepAfter): void
            {
                $this->times[$ip][] = $at;
                sort($this->times[$ip]);
            }
        };
    }
}
