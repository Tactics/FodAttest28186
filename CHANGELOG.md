# Changelog

All notable changes to this package will be documented in this file.

Updates should follow the [Keep a CHANGELOG](http://keepachangelog.com/) principles.

## 4.0.1 - 2026-12-15

### Changed
- Fiche 281.86 schema version `urn:f:d:2026:86:9` (final 2026 schemas of 10 Dec 2026), was `urn:f:d:2026:86:2`.
- Fichesleutels (also written as field 2010) are limited to 100 characters, as in the v9 schema. A longer one skips the attest with `key_too_long`.

## 4.0.0 - 2026-11-30

New major line, branched from 3.x, so PHP 7.3 applications and newer ones can share one package. The XML generator (`XmlGenerator`) is kept unchanged for income years up to 2025: it produces the same output as 3.x (guarded by a golden-file test). Income year 2026 and later use the new JSON Lines export in `Tactics\FodAttest28186\JsonLines`.

Breaking: the PHP range, the removed `nesbot/carbon` and `setbased/rijksregisternummer` dependencies, the `withCertifier()` return type and the exceptions thrown by `NationalRegistryNumber` (see Changed and Removed).

### Added
- Belcotax-on-web 2.0 JSON Lines export for fiche 281.86 (income year 2026 and later): `JsonLines\JsonLinesExporter::export(Contact, FiscaalAttest[])` returns a `JsonLinesExport` with the file content and the fichesleutels it contains.
- App-agnostic model in `Tactics\FodAttest28186\JsonLines`: `Organisator` (written as `d`, organisation or person), `Schuldenaar` (`b`), `Child` (`childRef`), `Contact` (`c`), optional `Certifier` (`certRef`) with the Section I fields, `FiscaalAttest` and `Periode`. The caller supplies the keys.
- Periodes are sorted by start date and split into fiches of at most 4, keyed `{key base}-{n}`; field 2010 carries the same key.
- Half days are rounded up to whole days in the file; amounts are exact decimals (strings or integers, floats are refused) and are never changed.
- Every resource is written once, before the fiches. No header, totals records, totals fields or delete lines are written.
- Keys are unique across the whole file: a resource key may repeat only with identical data; any other repeat (resource with different data, two fiches, a fiche and a resource, the contact and another record) throws `JsonLines\DuplicateKeyException`, naming only the key. This is checked over all attests passed, also the ones that are not written.
- Periodes with the same start date are ordered on end date, days, day rate and amount, so the output does not depend on the caller's order. An attest without periodes is refused.
- `JsonLines\NisCountryCode`: ISO 3166-1 alpha-2 to NIS country code for the current ISO-2 codes in the Statbel list (codes without an end date, as consulted in 2026), e.g. BE = 150, DE = 103. An unknown code is a validation reason (`address_country_unknown`), not an exception.
- Pre-validation: the export always produces a file Belcotax accepts. Every fiscaal attest is checked against FOD's blocking rules (periode dates and days, amount and day rate, distinct and valid national/BIS numbers, minimum identification of child, schuldenaar and organisator, country on every address) and the schema limits (days at least 1, amount above 0, day rate at least 0.01, keys of 1 to 255 characters, names, address field lengths, KBO and legal form formats, certification code and dates, required contact fields). An invalid attest is left out with all its fiches.
- `JsonLinesExport::report()` returns a `JsonLines\ValidationReport`: `skippedAttests()` (`SkippedAttest` with the key base and every `Reason`), `invalidResources()` (an invalid contact, organisator or certifier, reported once with the key bases it skipped; an invalid contact is reported even without attests) and `warnings()` / `warningsFor()` (day rate missing above 17.30 per day, child or schuldenaar without national number). `isClean()` is true only without skipped attests, invalid resources and warnings. A `Reason` has a code (constants on `Reason`), parameters and an English message; it never contains a national number. Parameters that name things are machine tokens for translation (documented on `Reason`): `role` (e.g. `child`), `roles` (`child,schuldenaar`), `missing` (e.g. `last_name,street,postcode`), `field` (e.g. `first_names`, `street`, `mobile`).
- Only resources used by a written fiche are written; when no attest is valid the content is empty.
- A day rate of 0 means no day rate: it is not written and the missing-rate warning applies.
- An address without any field (no street, number, box, postcode, municipality or country) is treated as no address.
- `NationalRegistryNumber::hasValidChecksum()`: the modulo 97 check alone, as Belcotax applies it (FOD's own test numbers use counter 999, which `fromString()` refuses).
- The schema ids (`$s`) are constants in `JsonLines\SchemaVersion` (fiche `urn:f:d:2026:86:2`).

### Changed
- PHP requirement widened from `>=7.4` to `^7.3 || ^8.0`. Typed properties and array unpacking were replaced by PHP 7.3 compatible code.
- `InvoiceAgency::withCertifier()` (and the `Company`/`Person` implementations) now declare `InvoiceAgency` as native return type instead of `self`, because PHP 7.3 has no covariant return types. The returned object is still the same class (documented with `@return`).
- `DayOfBirth` is backed by `DateTimeImmutable` instead of Carbon. `toPhpDateTime()` still returns a `\DateTime`.
- `NationalRegistryNumber` validates numbers itself (same rules as `setbased/rijksregisternummer`). A number with a valid checksum but an impossible month (e.g. 13) now throws `Assert\AssertionFailedException` instead of `SetBased\Exception\FallenException`.
- `NationalRegistryNumber::dayOfBirth()` throws `Assert\AssertionFailedException` for a bis number without a known birthday, instead of a PHP type error.
- Dev dependency `phpunit/phpunit` raised from `^9.5` to `^9.6`.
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
