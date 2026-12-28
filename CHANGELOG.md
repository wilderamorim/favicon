# Changelog

## 2.0.0 - 2026-12-27

Rewrite for Laravel 12 and 13. See [UPGRADE.md](UPGRADE.md).

### Added
- `php artisan favicon:generate` and the `@favicon` Blade directive.
- `favicon.ico`, optional `icon.svg`, 180px Apple icon, 192px, 512px and maskable icons, web manifest.
- Versioned addresses, EXIF orientation, tests and CI.

### Fixed
- Images were generated on every request.
- Non-square sources were cropped off centre.
- Percent-encoded values passed to 1.x came out as live HTML.
- Errors were silently ignored.

### Removed
- The `Favicon` class API, PHP 7, Windows tiles, precomposed Apple sizes and the RSS notification tag.
