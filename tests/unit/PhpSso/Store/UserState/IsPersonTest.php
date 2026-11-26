<?php

declare(strict_types=1);

namespace Tests\unit\PhpSso\Store\UserState;

use PhpSso\Store\UserState;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversMethod(UserState::class, 'isPerson')]
final class IsPersonTest extends TestCase
{
    #[TestWith([['type' => 'person'], true])]
    #[TestWith([[], true])]
    #[TestWith([['type' => 'agent'], false])]
    #[TestWith([['type' => 'service'], false])]
    #[TestWith([['type' => 'something-newer'], false])]
    public function testOnlyAPersonIsAPerson(array $user, bool $expected): void
    {
        // Arrange (the row above)

        // Act
        $isPerson = UserState::isPerson($user);

        // Assert
        $this->assertSame($expected, $isPerson);
    }
}
