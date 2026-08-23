# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/).

## [1.0.0] — 2026-08-23

First public release.

### Added

- **Core, framework-free.** `TestCards::generate()`, `many()`, `oneOfEach()`,
  `invalid()`, `validate()`, `detectBrand()`, `isLuhnValid()`,
  `luhnCheckDigit()`, and the `Networks` rule table, plus the injectable
  `CardService`, `Generator`, `CardValidator` and `BrandDetector`.
- **Nine networks:** Visa, Mastercard (including the 2-series), American
  Express, Discover, JCB, Diners Club (14-digit), Maestro (16/19), UnionPay
  (16/19), Troy.
- **Deterministic mode.** `Generator::seeded($seed)` and
  `CardService::seeded($seed)` — the same seed produces the same cards on every
  run, via a self-contained xorshift32 that does not touch `mt_srand()`.
- **Laravel bridge.** Auto-discovered service provider, `TestCards` facade, the
  `test_card` string rule and the `TestCardNumber` rule object with a message
  per failure reason, a Faker provider for model factories
  (`$this->faker->testCardNumber()`), `test-cards:generate` and
  `test-cards:validate` Artisan commands, publishable config and language files.
  Laravel 11 through 13.
- **Symfony bridge.** `CCGeneratorTestCardsBundle` with autowired services, the
  `#[TestCardNumber]` validator constraint with per-failure violation codes, and
  `test-cards:generate` / `test-cards:validate` console commands. Symfony 6.4
  and 7.
- **Standalone CLI.** `vendor/bin/test-cards` for projects with no framework
  console.
- PHP 8.1+, zero runtime dependencies, no lifecycle scripts, no network calls.

[1.0.0]: https://github.com/ccgeneratororg/ccgenerator-php/releases/tag/v1.0.0
