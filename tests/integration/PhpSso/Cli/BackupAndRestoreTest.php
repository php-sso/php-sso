<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Cli;

use PhpSso\Auth\Mfa\Mfa;
use PhpSso\Auth\Mfa\SecretBox;
use PhpSso\Auth\Mfa\Totp;
use PhpSso\Keys;
use PhpSso\OAuthServer\Jwt\JwtDecoder;
use PhpSso\OAuthServer\Jwt\JwtEncoder;
use PhpSso\Store\Sql\Connection;
use PhpSso\Store\Sql\SqlMfaFactors;
use PhpSso\Store\Sql\SqlSettings;
use PhpSso\Store\Sql\SqlStorage;
use PhpSso\Store\StorageOptions;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\ReadsEveryTable;
use Tests\integration\PhpSso\Support\RunsCommands;
use Tests\unit\PhpSso\Support\UsesBackupFiles;

/**
 * The disaster drill of docs/content/backup.md, with the real scripts: back up an installation that has been used (a person with a
 * password and an authenticator app, a key that was rotated, a token signed before the rotation), restore it into a new database and a
 * new key folder, and check that the new installation works, not only that the rows are there.
 */
#[CoversNothing]
final class BackupAndRestoreTest extends TestCase
{
    use ReadsEveryTable;
    use RunsCommands;
    use UsesBackupFiles;

    private int $enrolledAt;
    private string $secret;

    /** @var list<string> */
    private array $recoveryCodes;

    private string $token;

    /** An installation that has been in use, backed up to `$archive`. */
    private function backedUpInstallation(string $archive): void
    {
        $this->enrolledAt = time();
        $keys = $this->work . '/keys-a';
        $database = $this->work . '/a.sqlite';

        $db = Connection::sqlite($database);
        $storage = new SqlStorage($db, new StorageOptions(3600, ['openid']));
        $sub = $storage->users()->create(['username' => 'alice', 'password' => 'correct horse', 'name' => 'Alice', 'email' => 'alice@example.com', 'email_verified' => true, 'is_admin' => false]);
        $storage->clients()->insert(['client_id' => 'app', 'name' => 'App', 'secret_hash' => null, 'confidential' => false, 'redirect_uris' => ['http://localhost/cb'],
            'grants' => ['authorization_code'], 'backchannel_logout_uri' => null, 'post_logout_redirect_uris' => []]);
        $mfa = new Mfa(new SqlMfaFactors($db), new SecretBox($keys . '/mfa.key'), new SqlSettings($db), 'Test SSO');
        $this->secret = $mfa->newSecret();
        $this->recoveryCodes = $mfa->enroll($storage->users()->find($sub), $this->secret, Totp::code($this->secret, intdiv($this->enrolledAt, 30)), $this->enrolledAt) ?? [];
        $this->token = (new JwtEncoder((new Keys($keys))->provider))->encode(['sub' => $sub]);

        $rotate = $this->runScript('keys', ['rotate', '--now'], $database, $keys);
        $this->assertSame(0, $rotate['code'], $rotate['err']);
        $backup = $this->runScript('backup', [$archive], $database, $keys);
        $this->assertSame(0, $backup['code'], $backup['err']);
    }

    public function testARestoredInstallationHasTheSameDataKeysAndSecrets(): void
    {
        // Arrange
        $archive = $this->work . '/drill.tar.gz';
        $this->backedUpInstallation($archive);
        $database = $this->work . '/b.sqlite';
        $keys = $this->work . '/keys-b';

        // Act
        $restore = $this->runScript('restore', [$archive], $database, $keys);

        // Assert
        $this->assertSame(0, $restore['code'], $restore['err']);
        $before = $this->everything(Connection::sqlite($this->work . '/a.sqlite'));
        $after = $this->everything($restored = Connection::sqlite($database));
        unset($before['audit_log'], $after['audit_log']); // the restore itself is written to the new log
        $this->assertSame($before, $after);

        $this->assertSame((new Keys($this->work . '/keys-a'))->provider->signingKey()->kid, (new Keys($keys))->provider->signingKey()->kid, 'the rotated key signs');
        $sub = $restored->pdo->query("SELECT sub FROM users WHERE username = 'alice'")->fetchColumn();
        $this->assertSame($sub, (new JwtDecoder((new Keys($keys))->provider))->decode($this->token)['claims']['sub'] ?? null, 'a token signed before the rotation still verifies');

        $mfa = new Mfa(new SqlMfaFactors($restored), new SecretBox($keys . '/mfa.key'), new SqlSettings($restored), 'Test SSO');
        $this->assertTrue($mfa->verify($sub, Totp::code($this->secret, intdiv($this->enrolledAt, 30) + 1), $this->enrolledAt + 30), 'the authenticator code is accepted: mfa.key came along');
        $this->assertTrue($mfa->verify($sub, $this->recoveryCodes[0]), 'a recovery code is accepted');
        $hash = $restored->pdo->query("SELECT password_hash FROM users WHERE username = 'alice'")->fetchColumn();
        $this->assertTrue(password_verify('correct horse', $hash), 'the password still works');
    }

    public function testTheRestoreIsWrittenToTheAuditLogOfTheNewInstallation(): void
    {
        // Arrange
        $archive = $this->work . '/drill.tar.gz';
        $this->backedUpInstallation($archive);

        // Act
        $this->runScript('restore', [$archive], $this->work . '/b.sqlite', $this->work . '/keys-b');

        // Assert
        $row = Connection::sqlite($this->work . '/b.sqlite')->pdo->query("SELECT action FROM audit_log WHERE action = 'backup.restore'")->fetchColumn();
        $this->assertSame('backup.restore', $row);
    }

    public function testRestoringOverAnInstallationThatHasPeopleIsRefusedAndChangesNothing(): void
    {
        // Arrange
        $archive = $this->work . '/drill.tar.gz';
        $this->backedUpInstallation($archive);
        $this->runScript('restore', [$archive], $this->work . '/b.sqlite', $this->work . '/keys-b');
        $before = $this->everything(Connection::sqlite($this->work . '/b.sqlite'));

        // Act
        $again = $this->runScript('restore', [$archive], $this->work . '/b.sqlite', $this->work . '/keys-b');

        // Assert
        $this->assertSame(1, $again['code']);
        $this->assertStringContainsString('already has people', $again['err']);
        $this->assertSame($before, $this->everything(Connection::sqlite($this->work . '/b.sqlite')));
    }
}
