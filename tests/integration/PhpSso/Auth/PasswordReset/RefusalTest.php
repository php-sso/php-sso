<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Auth\PasswordReset;

use PhpSso\Auth\PasswordReset;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(PasswordReset::class, 'refusal')]
final class RefusalTest extends TestCase
{
    public function testAnAgentIsNotSentALink(): void
    {
        // Arrange
        $support = new Support();
        $agent = $support->data->users->find($support->data->machine('bot', 'bot@example.com'));

        // Act
        $refusal = $support->service->refusal($agent);

        // Assert
        $this->assertSame('Only people have a password.', $refusal);
    }
}
