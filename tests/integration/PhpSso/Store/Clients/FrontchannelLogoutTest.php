<?php

declare(strict_types=1);

namespace Tests\integration\PhpSso\Store\Clients;

use PhpSso\Store\Sql\SqlClients;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tests\integration\PhpSso\Support\TestData;

#[CoversClass(SqlClients::class)]
final class FrontchannelLogoutTest extends TestCase
{
    public function testAClientHasNoFrontchannelLogoutUntilOneIsSet(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('app');

        // Act
        $client = $data->clients->find('app');

        // Assert
        self::assertNull($client['frontchannel_logout_uri']);
        self::assertFalse($client['frontchannel_logout_session_required']);
    }

    public function testUpdateStoresTheFrontchannelLogoutSettings(): void
    {
        // Arrange
        $data = new TestData();
        $data->client('app');

        // Act
        $data->clients->update('app', 'App', ['http://localhost/cb'], ['authorization_code'], null, [], ['openid'], 'https://app.example/frontchannel', true);

        // Assert
        $client = $data->clients->find('app');
        self::assertSame('https://app.example/frontchannel', $client['frontchannel_logout_uri']);
        self::assertTrue($client['frontchannel_logout_session_required']);
    }

    public function testInsertStoresTheFrontchannelLogoutSettings(): void
    {
        // Arrange
        $data = new TestData();

        // Act
        $data->clients->insert(['client_id' => 'app', 'name' => 'App', 'secret_hash' => null, 'confidential' => false, 'redirect_uris' => [], 'grants' => ['authorization_code'],
            'frontchannel_logout_uri' => 'https://app.example/fc', 'frontchannel_logout_session_required' => true]);

        // Assert
        $client = $data->clients->find('app');
        self::assertSame('https://app.example/fc', $client['frontchannel_logout_uri']);
        self::assertTrue($client['frontchannel_logout_session_required']);
    }
}
