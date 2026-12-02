<?php

declare(strict_types=1);

namespace Tests\unit\PhpSso\OAuth\DevicePage;

use Laminas\Diactoros\ServerRequest;
use PhpSso\OAuth\DevicePage;
use PhpSso\OAuthServer\Authorization\AccessPolicy;
use PhpSso\OAuthServer\Client\ClientRepository;
use PhpSso\OAuthServer\Device\DeviceVerifier;
use PhpSso\OAuthServer\InMemory\InMemoryDeviceAuthorizationStore;
use PhpSso\Pages;
use PhpSso\Store\DeviceFailures;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;

#[CoversMethod(DevicePage::class, 'handle')]
final class HandleTest extends TestCase
{
    /** @var array<string, int> wrong codes recorded per person */
    private array $failures = [];

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->failures = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testAWrongCodeIsRefusedAndCounted(): void
    {
        // Arrange
        $page = $this->page();

        // Act
        $response = $page->handle($this->typed('ABCD-EFGH'), $this->user('alice'));

        // Assert
        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['alice' => 1], $this->failures);
    }

    public function testAPersonWhoTriedTenWrongCodesIsStopped(): void
    {
        // Arrange
        $page = $this->page();
        for ($i = 0; $i < 10; $i++) {
            $page->handle($this->typed('ABCD-EFGH'), $this->user('alice'));
        }

        // Act
        $response = $page->handle($this->typed('WXYZ-2345'), $this->user('alice'));

        // Assert
        self::assertSame(429, $response->getStatusCode());
        self::assertSame(['alice' => 10], $this->failures);
    }

    public function testOnePersonsFailuresDoNotStopAnother(): void
    {
        // Arrange
        $page = $this->page();
        for ($i = 0; $i < 10; $i++) {
            $page->handle($this->typed('ABCD-EFGH'), $this->user('alice'));
        }

        // Act
        $response = $page->handle($this->typed('ABCD-EFGH'), $this->user('bob'));

        // Assert
        self::assertSame(422, $response->getStatusCode());
    }

    public function testAnEmptyCodeShowsTheFormWithoutCountingAFailure(): void
    {
        // Arrange
        $page = $this->page();

        // Act
        $response = $page->handle(new ServerRequest([], [], '/device', 'GET'), $this->user('alice'));

        // Assert
        self::assertSame(200, $response->getStatusCode());
        self::assertSame([], $this->failures);
    }

    private function typed(string $code): ServerRequest
    {
        return (new ServerRequest([], [], '/device', 'GET'))->withQueryParams(['user_code' => $code]);
    }

    /** @return array<string, mixed> */
    private function user(string $sub): array
    {
        return ['sub' => $sub, 'name' => ucfirst($sub), 'username' => $sub, 'email' => $sub . '@example.com', 'is_admin' => false];
    }

    private function page(): DevicePage
    {
        $clients = $this->createStub(ClientRepository::class);
        $clients->method('find')->willReturn(null);
        $verifier = new DeviceVerifier(new InMemoryDeviceAuthorizationStore(), $clients, $this->createStub(AccessPolicy::class), $this->createStub(ClockInterface::class));
        $pages = new Pages(dirname(__DIR__, 5) . '/templates/pages', sys_get_temp_dir() . '/no-theme-' . bin2hex(random_bytes(4)), sys_get_temp_dir() . '/sso-cache-' . bin2hex(random_bytes(4)), dirname(__DIR__, 5) . '/public', ['app_name' => 'Test'], false);
        $failures = new class ($this->failures) implements DeviceFailures {
            /** @param array<string, int> $counts */
            public function __construct(private array &$counts)
            {
            }

            public function count(string $userSub, int $since): int
            {
                return $this->counts[$userSub] ?? 0;
            }

            public function record(string $userSub, int $at): void
            {
                $this->counts[$userSub] = ($this->counts[$userSub] ?? 0) + 1;
            }
        };

        return new DevicePage($pages, $verifier, $failures);
    }
}
