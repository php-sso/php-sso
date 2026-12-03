<?php

declare(strict_types=1);

namespace Tests\unit\PhpSso\OAuth\LogoutScreens;

use Laminas\Diactoros\ServerRequest;
use PhpSso\OAuth\LogoutScreens;
use PhpSso\Pages;
use PhpSso\Store\Users;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(LogoutScreens::class, 'confirm')]
final class ConfirmTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = ['csrf' => 'token-1', 'user' => 'user-1'];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testItPostsTheConfirmationTheEndSessionEndpointAsksFor(): void
    {
        // Arrange
        $screens = new LogoutScreens($this->pages(), $this->users());

        // Act
        $response = $screens->confirm(new ServerRequest(), null, []);

        // Assert
        $body = (string) $response->getBody();
        self::assertStringContainsString('<form method="post" action="/end-session"', $body);
        self::assertStringContainsString('<input type="hidden" name="confirmed" value="1">', $body);
    }

    public function testItPassesOnTheFieldsOfTheRequest(): void
    {
        // Arrange
        $screens = new LogoutScreens($this->pages(), $this->users());

        // Act
        $response = $screens->confirm(new ServerRequest(), null, [
            'client_id' => 'app',
            'post_logout_redirect_uri' => 'https://app.example/bye',
        ]);

        // Assert
        $body = (string) $response->getBody();
        self::assertStringContainsString('<input type="hidden" name="_csrf" value="token-1">', $body);
        self::assertStringContainsString('<input type="hidden" name="client_id" value="app">', $body);
        self::assertStringContainsString('<input type="hidden" name="post_logout_redirect_uri" value="https://app.example/bye">', $body);
    }

    /** The person who is signed in: the page is only shown to them. */
    private function users(): Users
    {
        $users = $this->createStub(Users::class);
        $users->method('find')->willReturn(['name' => 'Ada Lovelace', 'username' => 'ada', 'email' => 'ada@example.com', 'is_admin' => false]);

        return $users;
    }

    private function pages(): Pages
    {
        return new Pages(dirname(__DIR__, 5) . '/templates/pages', sys_get_temp_dir() . '/no-theme-' . bin2hex(random_bytes(4)), sys_get_temp_dir() . '/sso-cache-' . bin2hex(random_bytes(4)), dirname(__DIR__, 5) . '/public', ['app_name' => 'Test'], false);
    }
}
