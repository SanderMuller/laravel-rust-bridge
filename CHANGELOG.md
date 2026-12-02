# Changelog

All notable changes to `sandermuller/laravel-rust-bridge` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## v0.2.0 - 2026-12-02

<!-- verified-sha: 21007779a2e66fe1ded3e6f223cf4e9a90457553 -->
### Breaking

- The SQS transport now throws `MisconfiguredBridge` when a job goes to the SQS connection's default queue, which PHP workers read. With a stock config both are `default`, so set a separate Rust queue:
  ```dotenv
  RUST_BRIDGE_QUEUE=rust   # in the PHP app
  SQS_QUEUE=rust           # in the Laravel Rust app
  
  ```

### Changed

- Callback messages can ask for at most 10 tries; a higher `maxTries` is capped at 10.
- Invalid callbacks now fail on their first try, whatever `maxTries` they ask for.

### Fixed

- Fixed a callback larger than 1 MiB crashing database queue workers and blocking every later callback; it now fails as too large.

**Full changelog:** https://github.com/SanderMuller/laravel-rust-bridge/compare/v0.1.0...v0.2.0

## v0.1.0 - 2026-12-02

### Added

- Added `RustBridge::dispatch()`, which queues a job for a Laravel Rust worker in payload format 1 (`laravel-rust` 0.1.x).
- Added a Redis transport for phpredis and Predis, and an SQS transport.
- The Redis transport refuses a connection that prefixes keys, or whose prefix it cannot read.
- Added the `RustCallbackReceived` event, fired for each callback a Rust app sends.
- Added the `rust-callbacks` queue driver on the database or SQS, with a `rust_callbacks` table migration.
- Callback messages always run as `RustCallback`: they cannot name another class, and nothing is unserialized.
- Invalid callbacks fail with an exception that names the problem, never the message's values.
- SQS overflow is refused on the `rust-callbacks` driver.

**Full Changelog**: https://github.com/SanderMuller/laravel-rust-bridge/commits/v0.1.0
