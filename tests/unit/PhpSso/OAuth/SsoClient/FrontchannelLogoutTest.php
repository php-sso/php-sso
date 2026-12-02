<?php

declare(strict_types=1);

namespace Tests\unit\PhpSso\OAuth\SsoClient;

use PhpSso\OAuth\SsoClient;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(SsoClient::class, 'fromRow')]
#[CoversMethod(SsoClient::class, 'frontchannelLogoutUri')]
#[CoversMethod(SsoClient::class, 'frontchannelLogoutSessionRequired')]
final class FrontchannelLogoutTest extends TestCase
{
    public function testItTakesTheFrontchannelSettingsFromTheRow(): void
    {
        // Arrange
        $row = ['client_id' => 'web', 'name' => 'Web', 'redirect_uris' => [], 'confidential' => true, 'grants' => [], 'secret_hash' => null, 'scopes' => null,
            'backchannel_logout_uri' => null, 'post_logout_redirect_uris' => [], 'frontchannel_logout_uri' => 'https://web.example/fc', 'frontchannel_logout_session_required' => true];

        // Act
        $client = SsoClient::fromRow($row);

        // Assert
        self::assertSame('https://web.example/fc', $client->frontchannelLogoutUri());
        self::assertTrue($client->frontchannelLogoutSessionRequired());
    }

    public function testARowWithoutThemMeansNoFrontchannelLogout(): void
    {
        // Arrange
        $row = ['client_id' => 'web', 'name' => 'Web', 'redirect_uris' => [], 'confidential' => true, 'grants' => [], 'secret_hash' => null, 'scopes' => null,
            'backchannel_logout_uri' => null, 'post_logout_redirect_uris' => []];

        // Act
        $client = SsoClient::fromRow($row);

        // Assert
        self::assertNull($client->frontchannelLogoutUri());
        self::assertFalse($client->frontchannelLogoutSessionRequired());
    }
}
