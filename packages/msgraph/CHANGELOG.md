# Changelog

## Unreleased

### Changed

- **Breaking:** drop `moox/core`; `MsgraphServiceProvider` extends Spatie `PackageServiceProvider` so hosts are not forced onto a Filament-bound Core major.
- `symfony/microsoft-graph-mailer` allows `^7.4 || ^8.0` (PHP 8.2/8.3 → 7.4; PHP ≥ 8.4 can keep 8.x).
- **Breaking:** PHP namespace corrected from `Moox\Msgraph` to `Moox\MsGraph` (ADR casing).
- `GraphDeltaFetcher::fetch()` returns a **single** Graph delta page; per-run page budget moved to `moox/mail-inbox` (`delta_max_pages_per_poll`). Removed `msgraph.mail.delta_max_pages_per_poll`.
- `CursorHostGuard` raises `InvalidSyncCursorException` with `$rejectedHost` so a tampered cursor is recoverable via the inbox reset path.
- `moox/mail-inbox` is now optional (moved from `require` to `suggest`): install it only for the Graph inbox driver; the outbound `microsoftgraph` transport works without it.

### Added


- Service provider auto-registers the `msgraph` inbox driver on `InboxDriverManager`
- `GraphMessageMapper` maps RFC822 `internetMessageId` onto `InboxMessageDto::$messageId`
- `GraphInboxDriver::fetch()` wraps expired sync state as `InvalidSyncCursorException`
- `GraphInboxDriver::listAttachments()` lists file attachment metadata (delta fetch does not)
- Outbound Microsoft Graph mail transport: `MsgraphServiceProvider` registers a Symfony mailer transport under the `microsoftgraph` driver via `Mail::extend` (bridge: `symfony/microsoft-graph-mailer`), with the DSN built from the connection registry so tenant credentials stay in `config/msgraph.php`
- Default `msgraph` Laravel mailer registered into `mail.mailers.msgraph` (transport `microsoftgraph`, connection from `msgraph.default`) unless the host app already defines it

### Fixed

- Outbound Graph sends: `GraphHeaderSanitizingTransport` strips `Message-ID` and other disallowed RFC headers before they reach Graph `internetMessageHeaders` (Graph only accepts custom `x-` headers)

### Changed

- `GraphPipelineMover::settle(Processed)` marks the message as read before the folder move (parity with the former consumer finalizer).
- Terminal-folder skip detection in `logUnexpectedParentForMove()` also treats the ignored folder as terminal.

- `GraphPipelineMover` logs folder-move diagnostics on the `mail-inbox` log channel
- `GraphPipelineMover::claim()` returns `ClaimResult` and distinguishes already-held from move-failed

## 1.0.0 — 2026-08-19

### Added

- `GraphConnection` readonly value object — validates and carries Azure AD credentials
- Connection registry (`Auth\ConnectionRegistry`) — named multi-tenant credential resolution returning `GraphConnection` instances
- Graph client factory (`Auth\GraphClientFactory`) — builds authenticated `GraphServiceClient` instances; immutable-ID middleware is applied unconditionally (even on injected handler stacks)
- Immutable-ID Guzzle middleware — every outgoing request carries `Prefer: IdType="ImmutableId"`
- Typed exception hierarchy for API errors: `GraphException`, `GraphAuthenticationException`, `GraphRateLimitException`, `GraphNotFoundException`, `GraphItemNotFoundException`, `GraphMailboxNotFoundException`, `GraphConnectionException`
- `InvalidConnectionException` (extends `InvalidArgumentException`) for configuration/credential errors — distinct from API errors
- Exception mapper (`Exceptions\ExceptionMapper`) — maps HTTP/transport errors to typed exceptions
- `GraphInboxDriver` (`Mail\GraphInboxDriver`) implementing `Moox\MailInbox\Contracts\InboxDriver`: resumable Graph delta fetch with per-run `delta_max_pages_per_poll`, exclusive claim into the processing folder, best-effort settle-by-outcome folder moves, attachment content download
- Mail configuration (`msgraph.mail.folders.*`, `msgraph.mail.page_size`, `msgraph.mail.delta_max_pages_per_poll`) — this package owns folder names; consumers pass outcomes only
- `GraphSyncStateNotFoundException` for expired Graph delta tokens (`syncStateNotFound`)
- `GraphRateLimitException::$retryAfterSeconds` and Retry-After-aware 429 retries (exponential backoff when the header is absent)
- Delta cursor host allowlist before `withUrl()` so a tampered cursor cannot exfiltrate the Graph token
- Configuration file with named connections, default connection setting, and mail folder/page-size settings

### Changed

- `microsoft/microsoft-graph` constraint stays `^2.0`. The driver uses delta/`withUrl`, mail folders and attachments — all present in 2.0 — so narrowing to `^2.26` would exclude consumers without a compatibility reason.


