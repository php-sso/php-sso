<?php

declare(strict_types=1);

namespace PhpSso\Store\Sql\Migrations;

use PhpSso\Store\Sql\Connection;

/**
 * The address of the API a client serves (`clients.resource_address`, NULL when it has none): the `resource` (RFC 8707) other
 * clients ask for to get a token for it. One address belongs to one client.
 */
final class AddResourceAddress extends SqlMigration
{
    public function id(): string
    {
        return '0011';
    }

    public function description(): string
    {
        return 'Resource address per client';
    }

    public function up(Connection $db): void
    {
        $this->addColumn($db, 'clients', 'resource_address', $db->dialect->name() === 'mysql' ? 'VARCHAR(512)' : 'TEXT');
        if (!$db->indexExists('clients', 'clients_resource_address')) {
            $db->pdo->exec('CREATE UNIQUE INDEX clients_resource_address ON clients (resource_address)');
        }
    }
}
