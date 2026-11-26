<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Sql\Migrations\AddAccountTypes;

use PhpSso\Store\Sql\Connection;
use PhpSso\Store\Sql\Migrations\AddAccountTypes;
use PhpSso\Store\Sql\Migrations\Migrations;
use PhpSso\Store\Sql\Migrations\Migrator;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(AddAccountTypes::class, 'up')]
final class UpTest extends TestCase
{
    public function testTheUsersThatWereThereBecomePeople(): void
    {
        // Arrange
        $db = Connection::sqlite(':memory:', migrate: false);
        (new Migrator($db, array_values(array_filter(Migrations::all(), static fn ($m): bool => $m->id() < '0010'))))->migrate();
        $db->pdo->exec("INSERT INTO users (sub, username, name, email) VALUES ('sub-1', 'alice', 'Alice', 'alice@example.com')");

        // Act
        (new Migrator($db))->migrate();

        // Assert
        $this->assertSame('person', $db->pdo->query("SELECT type FROM users WHERE sub = 'sub-1'")->fetchColumn());
    }

    public function testItDropsTheOldUniqueEmailIndexSoThatItIsBuiltAgain(): void
    {
        // Arrange
        $db = Connection::sqlite(':memory:', migrate: false);
        (new Migrator($db, array_values(array_filter(Migrations::all(), static fn ($m): bool => $m->id() < '0010'))))->migrate();
        $db->pdo->exec('CREATE UNIQUE INDEX users_email_unique ON users (email COLLATE NOCASE)');

        // Act
        (new Migrator($db))->migrate();

        // Assert
        $this->assertFalse($db->indexExists('users', 'users_email_unique'));
    }
}
