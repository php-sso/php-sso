<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Cli;

use PhpSso\Store\Sql\Connection;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\RunsCommands;
use Tests\unit\PhpSso\Support\UsesBackupFiles;

/** `bin/keys` as an operator runs it: the key rotation of docs/content/security/signing-keys.md. */
#[CoversNothing]
final class KeysTest extends TestCase
{
    use RunsCommands;
    use UsesBackupFiles;

    public function testRotatingAddsAKeyThatIsPublishedAtOnce(): void
    {
        // Arrange
        $keys = $this->work . '/keys';
        $this->runScript('keys', ['list'], $this->work . '/sso.sqlite', $keys);

        // Act
        $rotate = $this->runScript('keys', ['rotate', '--now'], $this->work . '/sso.sqlite', $keys);
        $list = $this->runScript('keys', ['list'], $this->work . '/sso.sqlite', $keys);

        // Assert
        $this->assertSame(0, $rotate['code'], $rotate['err']);
        $this->assertStringContainsString('is published now', $rotate['out']);
        $this->assertCount(2, array_filter(explode("\n", $list['out']), static fn (string $l): bool => preg_match('/^[0-9a-f]{16} /', $l) === 1));
    }

    public function testASecondRotationIsRefusedWhileOneIsWaiting(): void
    {
        // Arrange
        $keys = $this->work . '/keys';
        $this->runScript('keys', ['rotate'], $this->work . '/sso.sqlite', $keys);

        // Act
        $second = $this->runScript('keys', ['rotate'], $this->work . '/sso.sqlite', $keys);

        // Assert
        $this->assertSame(1, $second['code']);
        $this->assertCount(1, glob($keys . '/ring/*.pub'));
    }

    public function testAnUnknownOptionIsRefusedAndChangesNothing(): void
    {
        // Arrange
        $keys = $this->work . '/keys';

        // Act
        $result = $this->runScript('keys', ['rotate', '--soon'], $this->work . '/sso.sqlite', $keys);

        // Assert
        $this->assertSame(2, $result['code']);
        $this->assertStringContainsString('Unknown option --soon', $result['err']);
        $this->assertSame([], glob($keys . '/ring/*') ?: []);
    }

    public function testARotationIsWrittenToTheAuditLogAsTheOperatorWhoRanIt(): void
    {
        // Arrange
        $database = $this->work . '/sso.sqlite';

        // Act
        $this->runScript('keys', ['rotate', '--now'], $database, $this->work . '/keys');

        // Assert
        $row = Connection::sqlite($database)->pdo->query("SELECT actor, action FROM audit_log WHERE action = 'keys.rotate'")->fetch();
        $this->assertSame(['actor' => 'cli:' . $this->operator(), 'action' => 'keys.rotate'], ['actor' => $row['actor'], 'action' => $row['action']]);
    }

    public function testPruneRunsWithNothingToRemove(): void
    {
        // Arrange
        $keys = $this->work . '/keys';
        $this->runScript('keys', ['rotate', '--now'], $this->work . '/sso.sqlite', $keys);

        // Act
        $result = $this->runScript('keys', ['prune'], $this->work . '/sso.sqlite', $keys);

        // Assert
        $this->assertSame(0, $result['code'], $result['err']);
        $this->assertStringContainsString('Removed', $result['out']);
    }

    /** The name the command records: the user of the process, which is not necessarily the `USER` of this one. */
    private function operator(): string
    {
        $uid = function_exists('posix_geteuid') ? posix_geteuid() : null;

        return $uid !== null && function_exists('posix_getpwuid') ? (posix_getpwuid($uid)['name'] ?? 'tester') : 'tester';
    }
}
