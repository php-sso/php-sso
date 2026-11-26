<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Users;

use DomainException;
use PhpSso\Store\Users;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestData;

#[CoversMethod(Users::class, 'update')]
final class UpdateTest extends TestCase
{
    private const AGENT = ['username' => 'bot', 'name' => 'Bot', 'email' => '', 'email_verified' => false, 'is_admin' => false, 'password' => ''];

    public function testAnAgentCanBeRenamedAndStaysAnAgent(): void
    {
        // Arrange
        $data = new TestData();
        $sub = $data->machine('bot');

        // Act
        $data->users->update($sub, ['name' => 'Build Bot'] + self::AGENT);

        // Assert
        $this->assertSame('Build Bot', $data->users->find($sub)['name']);
        $this->assertSame('agent', $data->users->find($sub)['type']);
    }

    #[TestWith([['password' => 'secret-pass']])]
    #[TestWith([['is_admin' => true]])]
    #[TestWith([['must_change_password' => true]])]
    public function testAnAgentCannotBeGivenAWayInAsAPerson(array $change): void
    {
        // Arrange
        $data = new TestData();
        $sub = $data->machine('bot');
        $this->expectException(DomainException::class);

        // Act
        $data->users->update($sub, $change + self::AGENT);

        // Assert (the exception above)
    }
}
