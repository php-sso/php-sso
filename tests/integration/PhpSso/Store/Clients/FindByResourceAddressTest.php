<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Clients;

use PhpSso\Store\Clients;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestData;

#[CoversMethod(Clients::class, 'findByResourceAddress')]
final class FindByResourceAddressTest extends TestCase
{
    public function testItFindsTheClientThatServesTheAddress(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('web');
        $data->client('other');
        $data->clients->setResourceAddress('web', 'https://api.example/');

        // Act
        $client = $data->clients->findByResourceAddress('https://api.example/');

        // Assert
        $this->assertSame('web', $client['client_id'] ?? null);
    }

    public function testTheAddressMustMatchExactly(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('web');
        $data->clients->setResourceAddress('web', 'https://api.example/');

        // Act
        $client = $data->clients->findByResourceAddress('https://API.example/');

        // Assert
        $this->assertNull($client);
    }
}
