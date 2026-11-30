# Changelog

All notable changes to this package will be documented in this file.

Updates should follow the [Keep a CHANGELOG](http://keepachangelog.com/) principles.

## Unreleased / 4.0.0

New major line, branched from 3.x, so PHP 7.3 applications and newer ones can share one package. No new features: the XML generator produces the same output as 3.x (guarded by a golden-file test).

### Changed
- PHP requirement widened from `>=7.4` to `^7.3 || ^8.0`. Typed properties and array unpacking were replaced by PHP 7.3 compatible code.
- `InvoiceAgency::withCertifier()` (and the `Company`/`Person` implementations) now declare `InvoiceAgency` as native return type instead of `self`, because PHP 7.3 has no covariant return types. The returned object is still the same class (documented with `@return`).
- `DayOfBirth` is backed by `DateTimeImmutable` instead of Carbon. `toPhpDateTime()` still returns a `\DateTime`.
- `NationalRegistryNumber` validates numbers itself (same rules as `setbased/rijksregisternummer`). A number with a valid checksum but an impossible month (e.g. 13) now throws `Assert\AssertionFailedException` instead of `SetBased\Exception\FallenException`.
- `NationalRegistryNumber::dayOfBirth()` throws `Assert\AssertionFailedException` for a bis number without a known birthday, instead of a PHP type error.
- CI runs on PHP 7.3, 7.4 and 8.0 to 8.4.

### Removed
- Dependency `nesbot/carbon`. Applications that relied on it through this package must require it themselves.
- Dependency `setbased/rijksregisternummer` (and with it `setbased/exception`). Same remark as above.
- Dev dependency `symplify/easy-ci` (no longer installable, not used).
- Dev dependency `roave/security-advisories`: its current release conflicts with every PHP version below 8.2, so it blocks the 7.3/7.4/8.0/8.1 CI jobs. Use `composer audit` instead.

## 1.0.0 - 2023-01-05

### Added
- Initial release of the package

### Deprecated
- Nothing

### Fixed
- Nothing

### Removed
- Nothing

### Security
- Nothing
