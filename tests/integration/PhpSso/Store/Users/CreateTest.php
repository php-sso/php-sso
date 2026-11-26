<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Users;

use PHPUnit\Framework\Attributes\TestWith;
use PhpSso\Store\AccountType;
use DomainException;
use PhpSso\Store\DuplicateValue;
use PhpSso\Store\Users;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestData;

#[CoversMethod(Users::class, 'create')]
final class CreateTest extends TestCase
{
    public function testAUserNameDifferingOnlyInCaseIsTaken(): void
    {
        // Arrange
        $data = new TestData();
        $data->user('alice');
        $this->expectException(DuplicateValue::class);

        // Act
        $data->users->create(['username' => 'ALICE', 'password' => 'secret-pass', 'name' => 'Other', 'email' => 'other@example.com', 'email_verified' => false, 'is_admin' => false]);

        // Assert (the exception above)
    }

    public function testAUserIsAPersonUnlessSaidOtherwise(): void
    {
        // Arrange
        $data = new TestData();

        // Act
        $sub = $data->user('alice');

        // Assert
        $this->assertSame('person', $data->users->find($sub)['type']);
        $this->assertNull($data->users->find($sub)['created_by_client']);
    }

    public function testItKeepsTheTypeAndTheAppThatMadeTheAccount(): void
    {
        // Arrange
        $data = new TestData();

        // Act
        $sub = $data->users->create(['username' => 'bot', 'password' => null, 'name' => 'Bot', 'email' => '', 'email_verified' => false, 'is_admin' => false, 'type' => AccountType::Agent, 'created_by_client' => 'provisioner']);

        // Assert
        $this->assertSame('agent', $data->users->find($sub)['type']);
        $this->assertSame('provisioner', $data->users->find($sub)['created_by_client']);
    }

    #[TestWith([AccountType::Agent, 'secret-pass', false, false])]
    #[TestWith([AccountType::Agent, null, true, false])]
    #[TestWith([AccountType::Agent, null, false, true])]
    #[TestWith([AccountType::Service, 'secret-pass', false, false])]
    #[TestWith([AccountType::Service, null, true, false])]
    #[TestWith([AccountType::Service, null, false, true])]
    public function testOnlyAPersonGetsAPasswordOrAdministratorRights(AccountType $type, ?string $password, bool $admin, bool $mustChange): void
    {
        // Arrange
        $data = new TestData();
        $this->expectException(DomainException::class);

        // Act
        $data->users->create(['username' => 'bot', 'password' => $password, 'name' => 'Bot', 'email' => '', 'email_verified' => false, 'is_admin' => $admin, 'must_change_password' => $mustChange, 'type' => $type]);

        // Assert (the exception above)
    }
}
