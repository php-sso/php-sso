<?php

declare(strict_types=1);

namespace PhpSso\Store\Sql\Migrations;

use PhpSso\Store\Sql\Connection;

/**
 * Account types (PhpSso\Store\AccountType): `users.type`, and `users.created_by_client` for the app that made the account
 * (no foreign key: the account stays when the app goes). Accounts that are not people may have no email address (an empty one), so the unique
 * email index of the email sign-in modes is dropped here, for the app to build again without the empty addresses.
 */
final class AddAccountTypes extends SqlMigration
{
    public function id(): string
    {
        return '0010';
    }

    public function description(): string
    {
        return 'Account types';
    }

    public function up(Connection $db): void
    {
        $this->addColumn($db, 'users', 'type', $db->dialect->name() === 'mysql' ? 'VARCHAR(16) NOT NULL DEFAULT \'person\'' : 'TEXT NOT NULL DEFAULT \'person\'');
        $this->addColumn($db, 'users', 'created_by_client', $db->dialect->name() === 'mysql' ? 'VARCHAR(255)' : 'TEXT');

        $db->enforceUniqueEmail(false);
        // MySQL cannot use the unique index (an expression that leaves out empty addresses) to look an address up.
        if ($db->dialect->name() === 'mysql' && !$db->indexExists('users', 'users_email_lookup')) {
            $db->pdo->exec('CREATE INDEX users_email_lookup ON users ((LOWER(email)))');
        }
    }
}
