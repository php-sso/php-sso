---
title: "Signing out"
weight: 31
lead: "Logout, and how it reaches the apps."
group: "Users and access"
---

- **Signing out of the server** is a link to `/logout`. It asks "Sign out?" and signs out only when the person presses the button (a `POST` with the form token), so a link on another website cannot sign someone out. The page is [themable]({{< relref "theming.md" >}}) (`logout`). Apps that want to sign a person out use `/end-session`.
- **Ending a session** (by the person, by an administrator, on password change, or when the user is
  deleted) revokes the auth codes, access tokens and refresh tokens issued during it. Refreshing and
  `/userinfo` stop working at once. Idle expiry alone does not revoke anything.
- **Back-channel logout:** give a client a *Back-channel logout URL* and it gets a signed logout token
  (`sid` and `sub` claims) by POST whenever a session it took part in ends. ID tokens carry the matching
  `sid`. The first attempt has a 3 second timeout. If the app cannot be reached or does not answer 2xx, the notification is kept and sent again after
  1 minute, 5 minutes, 30 minutes, 2 hours and 12 hours (six attempts in all), each time with a fresh token, because a logout token is valid for two minutes only.
  The retries are made by [`bin/maintenance`]({{< relref "production.md#monitoring" >}}) and by the server itself on some requests, so they happen even if nobody runs the
  command, only later and less exactly. An app that has not answered after the last attempt is given up on: that is written to the error log and to the
  [audit log]({{< relref "security/audit-log.md" >}}) as `logout.undelivered`. An app may receive the same notification twice (it answered with an error after it had acted on it),
  so it should treat a repeated `jti` or `sid` as already handled.
- **Front-channel logout:** for an app that cannot receive a server-to-server request, give the client a *Front-channel logout URL*
  (optionally with *Add the issuer and session*, which appends `iss` and `sid`). When the person signs out through `/end-session`, the
  "You're signed out" page loads that URL in a hidden frame in their browser, so the app ends its own session with its own cookies, and then sends the person on to the
  post-logout redirect URI after two seconds. It only runs when a browser is there: a session an administrator ends, or one that ends on a password change,
  reaches only apps with a back-channel URL. The page allows frames for those origins only (its `frame-src`); a theme that overrides `signed_out` must render the `frames`
  it is given, see [theming]({{< relref "theming.md" >}}). Apps that register themselves can send `frontchannel_logout_uri` and `frontchannel_logout_session_required`.
- **Single logout from an app:** the app sends the browser to `/end-session` with `id_token_hint`. Register
  its *Post-logout redirect URIs* in the client to let it come back. Without a hint, the person is asked
  to confirm first.
- A refresh also checks that the person still exists and is still allowed to use the client (group access).
- What cannot be undone: an access token or ID token that is already out is a signed JWT and stays valid
  until it expires (1 hour by default), and apps that support neither back-channel nor front-channel logout keep their own session.
