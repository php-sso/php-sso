<?php

declare(strict_types=1);

namespace PhpSso\Store;

/** What a user record says about itself, whatever stores it. */
final class UserState
{
    /** @param array<string, mixed> $user the user row */
    public static function isLocked(array $user): bool
    {
        return ($user['locked_at'] ?? null) !== null;
    }

    /**
     * Whether the account is a human's. Only those sign in as people do. A type this version does not know counts as not a person.
     *
     * @param array<string, mixed> $user the user row
     */
    public static function isPerson(array $user): bool
    {
        return ($user['type'] ?? AccountType::Person->value) === AccountType::Person->value;
    }
}
