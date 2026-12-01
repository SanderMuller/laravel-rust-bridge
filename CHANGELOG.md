# Changelog

All notable changes to `sandermuller/laravel-rust-bridge` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `RustBridge::dispatch()` queues a job for a Laravel Rust worker, in Laravel Rust's payload format version 1 (`laravel-rust` 0.1.x).
- Redis transport, compatible with phpredis and Predis, and an SQS transport.
- `RustCallback`, a plain queue job a Rust app can push onto a PHP queue. It fires a `RustCallbackReceived` event.
