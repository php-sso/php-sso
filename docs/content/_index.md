---
title: php-sso
lead: An OpenID Connect provider with SCIM provisioning, SAML sign-in and an admin panel, in one container.
actions:
  - name: Run with Docker
    url: /docker/
  - name: Install with Composer
    url: /composer/
  - name: Sign-in methods
    url: /sign-in/
---

An OpenID Connect provider (OAuth 2.0 and ID tokens) with SCIM provisioning and SAML sign-in, and an admin panel. It is built
on three libraries that you can also use on their own, and laminas-diactoros:

| Package | What it is |
| --- | --- |
| [`php-sso/oauth-server`](https://php-sso.github.io/oauth-server/) | The OAuth 2.0 and OpenID Connect authorization server |
| [`php-sso/scim-server`](https://php-sso.github.io/scim-server/) | SCIM 2.0 provisioning of users and groups |
| [`php-sso/saml`](https://php-sso.github.io/saml/) | SAML 2.0 sign-in through a company's identity provider |

php-sso is ready to run in production. The Docker image starts with safe defaults, the OpenID conformance suite passes, and the [threat model]({{< relref "security/threat-model.md" >}}) is public. Security researchers are invited to [review it continuously]({{< relref "security-review.md" >}}).
