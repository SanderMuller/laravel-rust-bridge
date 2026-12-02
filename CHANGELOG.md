# Changelog

All notable changes to `sandermuller/laravel-rust-bridge` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
