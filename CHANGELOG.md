# Changelog

All notable changes to this package will be documented in this file.

Updates should follow the [Keep a CHANGELOG](http://keepachangelog.com/) principles.

## Unreleased / 4.0.0

New major line, branched from 3.x, so PHP 7.3 applications and newer ones can share one package. The XML generator produces the same output as 3.x (guarded by a golden-file test) and stays the format for income years up to 2025.

### Added
- Belcotax-on-web 2.0 JSON Lines export for fiche 281.86 (income year 2026 and later): `JsonLines\JsonLinesExporter::export(Contact, FiscaalAttest[])` returns a `JsonLinesExport` with the file content and the fichesleutels it contains.
- App-agnostic model in `Tactics\FodAttest28186\JsonLines`: `Organisator` (written as `d`, organisation or person), `Schuldenaar` (`b`), `Child` (`childRef`), `Contact` (`c`), optional `Certifier` (`certRef`) with the Section I fields, `FiscaalAttest` and `Periode`. The caller supplies the keys.
- Periodes are sorted by start date and split into fiches of at most 4, keyed `{key base}-{n}`; field 2010 carries the same key.
- Half days are rounded up to whole days in the file; amounts are exact decimals (strings or integers, floats are refused) and are never changed.
- Every resource is written once, before the fiches. No header, totals records, totals fields or delete lines are written.
- Keys are unique across the whole file: a resource key may repeat only with identical data; any other repeat (resource with different data, two fiches, a fiche and a resource, the contact and another record) throws `JsonLines\DuplicateKeyException`, naming only the key.
- Periodes with the same start date are ordered on end date, days, day rate and amount, so the output does not depend on the caller's order. An attest without periodes is refused.
- `JsonLines\NisCountryCode`: ISO 3166-1 alpha-2 to NIS country code for the current ISO-2 codes in the Statbel list (codes without an end date, as consulted in 2026), e.g. BE = 150, DE = 103; unknown codes are rejected.
- Schema-level value checks (days, amounts, key length, contact fields) are not done by the model constructors; they belong to a separate validation step.
- The schema ids (`$s`) are constants in `JsonLines\SchemaVersion` (fiche `urn:f:d:2026:86:2`).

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
