<?php

declare(strict_types=1);

namespace PhpSso\Store\Sql\Migrations;

use PhpSso\Store\Sql\Connection;

/** Front-channel logout: the URL the sign-out page loads in a hidden frame, and whether it gets `iss` and `sid` added. */
final class AddClientFrontchannelLogout extends SqlMigration
{
    public function id(): string
    {
        return '0012';
    }

    public function description(): string
    {
        return 'Front-channel logout URL per client';
    }

    public function up(Connection $db): void
    {
        $this->addColumn($db, 'clients', 'frontchannel_logout_uri', 'TEXT');
        $this->addColumn($db, 'clients', 'frontchannel_logout_session_required', 'INTEGER NOT NULL DEFAULT 0');
    }
}
