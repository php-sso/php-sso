<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Auth\Impersonation;

use PhpSso\Auth\Impersonation;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(Impersonation::class, 'refusal')]
final class RefusalTest extends TestCase
{
    public function testItRefusesAnAgent(): void
    {
        // Arrange
        $support = new Support();
        $agent = $support->data->users->find($support->data->machine('bot'));

        // Act
        $refusal = $support->impersonation->refusal($support->admin(), $agent);

        // Assert
        $this->assertSame('Only people can be impersonated.', $refusal);
    }
}
