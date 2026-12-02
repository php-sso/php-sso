<?php

declare(strict_types=1);

namespace PhpSso\Store\Sql;

use PDO;
use PhpSso\Store\DeviceAuthorizationLog;

final class SqlDeviceAuthorizationLog implements DeviceAuthorizationLog
{
    private PDO $pdo;

    public function __construct(Connection $db)
    {
        $this->pdo = $db->pdo;
    }

    public function times(string $ip, int $since): array
    {
        $stmt = $this->pdo->prepare('SELECT created_at FROM device_authorization_log WHERE ip = ? AND created_at > ? ORDER BY created_at');
        $stmt->execute([$ip, $since]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function record(string $ip, int $at, int $keepAfter): void
    {
        $this->pdo->prepare('INSERT INTO device_authorization_log (ip, created_at) VALUES (?, ?)')->execute([$ip, $at]);
        $this->pdo->prepare('DELETE FROM device_authorization_log WHERE created_at <= ?')->execute([$keepAfter]);
    }
}
