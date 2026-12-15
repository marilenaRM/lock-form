# Changelog

All notable changes to this project are documented in this file. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Concurrency token on every root form (except GET forms), checked on submit, with a per-field
  error showing the current value and a checkbox to save anyway.
- `ConcurrencyConflictEvent`, dispatched on every conflict when `conflict_event` is enabled.
- `ConcurrencyConflictError` and a per-form `concurrency_message` option for the global error.
- A stateless `ConflictDetector` service, decoratable to change what counts as a conflict.
- `test_bypass`, to accept every submission in functional tests.
- Optional presence indicator ("someone else is editing this record"), under `presence`.
- Support for the latest Symfony major, alongside the long-term-support one.
- `fieldName` argument of `FormConcurrencyExtension`, to rename the hidden field outside a Symfony application.
- The presence indicator keeps a bounded number of tabs per person and per record.
