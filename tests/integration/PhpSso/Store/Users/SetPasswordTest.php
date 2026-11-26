<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Users;

use DomainException;
use PhpSso\Store\Users;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestData;

#[CoversMethod(Users::class, 'setPassword')]
final class SetPasswordTest extends TestCase
{
    public function testItRefusesAnAgent(): void
    {
        // Arrange
        $data = new TestData();
        $sub = $data->machine('bot');
        $this->expectException(DomainException::class);

        // Act
        $data->users->setPassword($sub, 'secret-pass');

        // Assert (the exception above)
    }
}
