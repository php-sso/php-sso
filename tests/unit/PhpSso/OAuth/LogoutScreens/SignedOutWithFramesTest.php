<?php

declare(strict_types=1);

namespace Tests\unit\PhpSso\OAuth\LogoutScreens;

use Laminas\Diactoros\ServerRequest;
use PhpSso\OAuth\LogoutScreens;
use PhpSso\Pages;
use PhpSso\Store\Users;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;

#[CoversMethod(LogoutScreens::class, 'signedOutWithFrames')]
final class SignedOutWithFramesTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = ['sid' => 'another-session'];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testItLoadsEveryAppInAHiddenFrameAndContinuesAfterAMoment(): void
    {
        // Arrange
        $screens = new LogoutScreens($this->pages(), $this->createStub(Users::class));

        // Act
        $response = $screens->signedOutWithFrames(new ServerRequest(), 'https://app.example/bye', 'session-1', ['https://a.example/fc?iss=x&sid=s', 'https://b.example:8443/fc']);

        // Assert
        $body = (string) $response->getBody();
        self::assertStringContainsString('<iframe src="https://a.example/fc?iss=x&amp;sid=s"', $body);
        self::assertStringContainsString('<iframe src="https://b.example:8443/fc"', $body);
        self::assertStringContainsString('<meta http-equiv="refresh" content="2;url=https://app.example/bye">', $body);
    }

    public function testItAllowsFramesFromThoseOriginsOnly(): void
    {
        // Arrange
        $screens = new LogoutScreens($this->pages(), $this->createStub(Users::class));

        // Act
        $response = $screens->signedOutWithFrames(new ServerRequest(), null, 'session-1', ['https://a.example/fc?x=1', 'https://b.example:8443/fc']);

        // Assert
        $csp = $response->getHeaderLine('Content-Security-Policy');
        self::assertStringContainsString("default-src 'self'", $csp);
        self::assertStringContainsString('frame-src https://a.example https://b.example:8443', $csp);
        self::assertStringNotContainsString('<meta http-equiv="refresh"', (string) $response->getBody());
    }

    public function testItKeepsTheBrowserSignedInWhenAnotherSessionEnded(): void
    {
        // Arrange
        $screens = new LogoutScreens($this->pages(), $this->createStub(Users::class));

        // Act
        $screens->signedOutWithFrames(new ServerRequest(), null, 'session-1', ['https://a.example/fc']);

        // Assert
        self::assertSame('another-session', $_SESSION['sid']);
    }

    private function pages(): Pages
    {
        return new Pages(dirname(__DIR__, 5) . '/templates/pages', sys_get_temp_dir() . '/no-theme-' . bin2hex(random_bytes(4)), sys_get_temp_dir() . '/sso-cache-' . bin2hex(random_bytes(4)), dirname(__DIR__, 5) . '/public', ['app_name' => 'Test'], false);
    }
}
