---
title: "Security review"
weight: 3
lead: "php-sso is production ready, and we invite security researchers to keep reviewing it."
group: "Get started"
aliases:
  - /not-production-ready/
---

php-sso is ready to run in production. The [Docker image]({{< relref "docker.md" >}}) refuses weak first passwords and public HTTP
addresses, and the [production guide]({{< relref "production.md" >}}) covers the rest.

Security is an ongoing process, so the code is open to continuous review. If you are a security researcher, you are welcome to
take it apart.

## What has been checked

- The OpenID conformance suite (Basic OP plan) passes with no failures.
- The [threat model and checks]({{< relref "security/threat-model.md" >}}) are published, with the known gaps.
- Redirect URI matching, code replay, refresh rotation and client authentication have been reviewed, and the JWT and key handling
  code has had a dedicated security pass.

## What is not supported

- No consent screen (first-party apps only; `prompt=consent` is refused), no front-channel logout.
- The development setup (`docker compose`, see [Development]({{< relref "development.md" >}})) has demo passwords, PHP's built-in
  web server and HTTP. It is for working on php-sso. Run the Docker image instead.

## Reviewing the code

The signing code is small and readable: the RS256 JWT implementation is about 550 lines in `oauth-server/src/Jwt`. Good places to
start:

- `oauth-server/src/Jwt` (encoding, decoding, claims validation, key handling, JWKS).
- The token endpoint: code and refresh handling, PKCE, client authentication.
- Redirect URI matching and logout (`id_token_hint`, `post_logout_redirect_uri`).

Report findings privately, as described in the [security policy](https://github.com/php-sso/php-sso/blob/master/SECURITY.md).
We acknowledge reports within 3 working days and credit researchers in the release notes.
