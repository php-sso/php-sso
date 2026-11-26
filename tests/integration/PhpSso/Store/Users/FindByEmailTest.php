<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Users;

use PhpSso\Store\AccountType;
use PhpSso\Store\Users;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestData;

#[CoversMethod(Users::class, 'findByEmail')]
final class FindByEmailTest extends TestCase
{
    public function testItReturnsNullForAnUnknownAddress(): void
    {
        // Arrange
        $data = new TestData();
        $data->user('alice');

        // Act
        $user = $data->users->findByEmail('nobody@example.com');

        // Assert
        $this->assertNull($user);
    }

    #[TestWith([AccountType::Agent])]
    #[TestWith([AccountType::Service])]
    public function testItOnlyFindsPeople(AccountType $type): void
    {
        // Arrange
        $data = new TestData();
        $data->machine('bot', 'bot@example.com', $type);

        // Act
        $user = $data->users->findByEmail('bot@example.com');

        // Assert
        $this->assertNull($user);
    }

    public function testAnAgentWithTheSameAddressDoesNotHideThePerson(): void
    {
        // Arrange
        $data = new TestData();
        $alice = $data->user('alice');
        $data->machine('bot', 'alice@example.com');

        // Act
        $user = $data->users->findByEmail('alice@example.com');

        // Assert
        $this->assertSame($alice, $user['sub']);
    }

    public function testAnEmptyAddressFindsNoOne(): void
    {
        // Arrange
        $data = new TestData();
        $data->users->create(['username' => 'bare', 'password' => null, 'name' => 'Bare', 'email' => '', 'email_verified' => false, 'is_admin' => false]);

        // Act
        $user = $data->users->findByEmail('');

        // Assert
        $this->assertNull($user);
    }
}
