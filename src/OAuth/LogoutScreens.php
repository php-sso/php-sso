<?php

declare(strict_types=1);

namespace PhpSso\OAuth;

use PhpSso\Pages;
use PhpSso\Store\Users;
use Laminas\Diactoros\Response\RedirectResponse;
use PhpSso\OAuthServer\Client\Client;
use PhpSso\Http\SecurityHeaders;
use PhpSso\OAuthServer\Logout\FrontchannelLogoutUi;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/** The screens of the end-session endpoint, and the clearing of this browser's session once it is over. */
final class LogoutScreens implements FrontchannelLogoutUi
{
    /** How long the page waits for the frames before it sends the person on. */
    private const FRAME_SECONDS = 2;

    /** @param string|null $csp the Content-Security-Policy the server is configured with (null: the default), which the frames are added to */
    public function __construct(private Pages $pages, private Users $users, private ?string $csp = null)
    {
    }

    public function confirm(ServerRequestInterface $request, ?Client $client, array $fields): ResponseInterface
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
        $user = is_string($_SESSION['user'] ?? null) ? $this->users->find($_SESSION['user']) : null;

        return $this->pages->render('logout_confirm', [
            'csrf' => $_SESSION['csrf'],
            'user' => $user === null ? null : ['name' => $user['name'], 'username' => $user['username'], 'email' => $user['email'], 'is_admin' => (bool) $user['is_admin']],
            'client_name' => $client instanceof SsoClient ? $client->name : $client?->id(),
            'fields' => $fields,
        ]);
    }

    public function signedOut(ServerRequestInterface $request, ?string $redirectUri, ?string $endedSessionId): ResponseInterface
    {
        $this->endBrowserSession($endedSessionId);

        if ($redirectUri !== null) {
            return new RedirectResponse($redirectUri);
        }
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));

        return $this->pages->render('signed_out', ['csrf' => $_SESSION['csrf'], 'user' => null]);
    }

    /**
     * Front-channel logout: a page that loads each app's logout URL in a hidden frame, so the apps end their own sessions with
     * their own cookies, and then sends the person on. The frames are allowed in this page's policy only, for these origins only.
     */
    public function signedOutWithFrames(ServerRequestInterface $request, ?string $redirectUri, ?string $endedSessionId, array $frameUrls): ResponseInterface
    {
        $this->endBrowserSession($endedSessionId);
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));

        $origins = [];
        foreach ($frameUrls as $url) {
            $parts = parse_url($url);
            if (isset($parts['scheme'], $parts['host'])) {
                $origins[$parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '')] = true;
            }
        }
        $policy = $this->csp ?? SecurityHeaders::DEFAULT_CSP;

        return $this->pages->render('signed_out', [
            'csrf' => $_SESSION['csrf'],
            'user' => null,
            'frames' => $frameUrls,
            'continue_url' => $redirectUri,
            'continue_seconds' => self::FRAME_SECONDS,
        ])->withHeader('Content-Security-Policy', str_contains($policy, 'frame-src') ? $policy : $policy . '; frame-src ' . implode(' ', array_keys($origins)));
    }

    /** Signs this browser out only if it belongs to the session that ended; a client may name another one. */
    private function endBrowserSession(?string $endedSessionId): void
    {
        if ($endedSessionId !== null && ($_SESSION['sid'] ?? null) === $endedSessionId) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
    }
}
