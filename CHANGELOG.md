# Changelog

All notable changes to `laravel-captcha` will be documented in this file.

## 2.0.0 - 2026-11-30

### Added
- Support Laravel 13 (requires PHP 8.3+).
- `action` verification for reCAPTCHA v3 and Turnstile: `Captcha::verify($token, $ip, $action)` and `new CaptchaRule(action: ...)`.
- `hostnames` config to restrict the hostnames a token may come from.
- `RECAPTCHA_SCORE` environment variable.
- Log a warning on connection errors, unexpected responses and configuration errors.

### Changed
- **Breaking:** package renamed from `haosheng0211/laravel-captcha` to `codepulse2020/laravel-captcha`, namespace from `MrJin\Captcha` to `CodePulse2020\Captcha`.
- **Breaking:** `CaptchaProviderInterface::verify()` takes a third `?string $action` argument.
- **Breaking:** `CaptchaRule` now also runs when the field is missing or empty. Previously such requests passed unless `required` was added.
- **Breaking:** an invalid reCAPTCHA `version` or `score` throws `InvalidArgumentException`.
- `CAPTCHA_ENABLED` that is empty or unrecognised means enabled. Previously an empty value disabled verification.
- `site_key` is no longer required.

### Fixed
- reCAPTCHA v3 score check was skipped unless `version` was exactly `v3`.
- `CaptchaRule` threw a `TypeError` (HTTP 500) on non-string values.
- `CAPTCHA_ENABLED=false` was ignored when a driver was specified.
- `CaptchaRule` rejected drivers registered with `extend()`.
- Declare the missing `guzzlehttp/guzzle` dependency (needed on Laravel 10).

## 1.0.1 - 2026-03-21

- Fix the config publish tag in the README

## 1.0.0 - 2026-03-21

- Initial release
- Support for Google reCAPTCHA (v2 & v3)
- Support for Cloudflare Turnstile
- Support for hCaptcha
- Validation rule (`CaptchaRule`)
- Facade support
- Global enable/disable configuration
