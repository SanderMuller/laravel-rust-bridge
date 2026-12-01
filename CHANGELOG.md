# Changelog

All notable changes to `sandermuller/laravel-rust-bridge` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `RustBridge::dispatch()` queues a job for a Laravel Rust worker, in Laravel Rust's payload format version 1 (`laravel-rust` 0.1.x).
- Redis transport, compatible with phpredis and Predis, and an SQS transport.
- `RustCallback`, the job that fires a `RustCallbackReceived` event for each callback from a Rust app.
- The `rust-callbacks` queue driver (database or SQS) and a `rust_callbacks` table migration. Every message on it runs as a `RustCallback`: a message can't name another class, and nothing in it is unserialized, including on failure and on `queue:retry`. Invalid callbacks fail with the problem, never their values. SQS overflow is refused on this driver.
- The Redis transport refuses a connection whose client prefixes keys, wherever the prefix is configured, and any Redis client it can't read the prefix of.
