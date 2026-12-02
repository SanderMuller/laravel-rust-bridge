# Changelog

All notable changes to `sandermuller/laravel-rust-bridge` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## v0.1.0 - 2026-12-02

<!-- verified-sha: 6b32e335eb82d9bd91c40295ec9629777d01495d -->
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

## [Unreleased]

### Added

- `RustBridge::dispatch()` queues a job for a Laravel Rust worker, in Laravel Rust's payload format version 1 (`laravel-rust` 0.1.x).
- Redis transport, compatible with phpredis and Predis, and an SQS transport.
- `RustCallback`, the job that fires a `RustCallbackReceived` event for each callback from a Rust app.
- The `rust-callbacks` queue driver (database or SQS) and a `rust_callbacks` table migration. Every message on it runs as a `RustCallback`: a message can't name another class, and nothing in it is unserialized, including on failure and on `queue:retry`. Invalid callbacks fail with the problem, never their values. SQS overflow is refused on this driver.
- The Redis transport refuses a connection whose client prefixes keys, wherever the prefix is configured, and any Redis client it can't read the prefix of.
