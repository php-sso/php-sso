<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Clients;

use PhpSso\Store\DuplicateValue;
use PhpSso\Store\Clients;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestData;

#[CoversMethod(Clients::class, 'setResourceAddress')]
final class SetResourceAddressTest extends TestCase
{
    public function testItStoresTheAddress(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('web');

        // Act
        $data->clients->setResourceAddress('web', 'https://api.example/');

        // Assert
        $this->assertSame('https://api.example/', $data->clients->find('web')['resource_address']);
    }

    public function testNullTakesTheAddressAway(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('web');
        $data->clients->setResourceAddress('web', 'https://api.example/');

        // Act
        $data->clients->setResourceAddress('web', null);

        // Assert
        $this->assertNull($data->clients->find('web')['resource_address']);
    }

    public function testAnAddressBelongsToOneClient(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('web');
        $data->client('other');
        $data->clients->setResourceAddress('web', 'https://api.example/');
        $this->expectException(DuplicateValue::class);

        // Act
        $data->clients->setResourceAddress('other', 'https://api.example/');

        // Assert
    }

    public function testSeveralClientsMayHaveNoAddress(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('web');
        $data->client('other');
        $data->clients->setResourceAddress('web', null);

        // Act
        $data->clients->setResourceAddress('other', null);

        // Assert
        $this->assertNull($data->clients->find('other')['resource_address']);
    }
}
