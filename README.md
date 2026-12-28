# elephpant/favicon

[![Latest Version](https://img.shields.io/packagist/v/elephpant/favicon.svg?style=flat-square)](https://packagist.org/packages/elephpant/favicon)
[![PHP](https://img.shields.io/packagist/dependency-v/elephpant/favicon/php.svg?style=flat-square)](composer.json)
[![CI](https://img.shields.io/github/actions/workflow/status/wilderamorim/favicon/ci.yml?branch=master&style=flat-square&label=CI)](https://github.com/wilderamorim/favicon/actions)
[![Downloads](https://img.shields.io/packagist/dt/elephpant/favicon.svg?style=flat-square)](https://packagist.org/packages/elephpant/favicon)
[![License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)

The favicons a Laravel app needs today: one command generates them, one Blade directive prints the tags.
Only GD is required. No image is processed during a request.

[Leia em português](README.pt-BR.md)

## Quick start

```bash
composer require elephpant/favicon
php artisan favicon:generate resources/images/logo.png
```

```blade
<head>
    @favicon
</head>
```

Run the command on your machine and commit the files it writes to `public/`. Your deploy has nothing to do.

## What you get

| File | Size | Used by |
|---|---|---|
| `favicon.ico` | 32 | browser tabs |
| `icon.svg` | vector | browsers that support SVG, only when you provide one |
| `apple-touch-icon.png` | 180 | iOS home screen |
| `icon-192.png`, `icon-512.png` | 192, 512 | Android and installed apps |
| `icon-mask.png` | 512 | Android maskable icon, with the logo inside the safe zone |
| `manifest.webmanifest` | | name, colors and icons |

Every address carries `?v=` with a hash of the file, so browsers fetch a new logo.

The source is a PNG or JPG with its larger side between 512px and 8000px. An image that is not square is
fitted and centred, never cropped. The EXIF rotation of phone photos is applied (mirrored orientations are not).
A very large source needs more memory than the default `memory_limit`; the command says so.

## Command

```bash
php artisan favicon:generate {source?} {--svg=} {--force}
```

- `source` defaults to `config('favicon.source')`. Relative paths start at the project root.
- `--svg` copies a ready-made SVG as `icon.svg`. GD cannot draw SVG, so the PNG or JPG is still required.
- `--force` overwrites existing files. Without it the command writes nothing if any of them exists
  (the empty `favicon.ico` of a new Laravel app does not count).

## Configuration

```bash
php artisan vendor:publish --tag=favicon-config
```

| Key | Default | |
|---|---|---|
| `source` | `resources/images/favicon.png` | image used when the command gets none |
| `svg` | `null` | SVG to copy as `icon.svg` |
| `path` | `''` | subfolder of `public/` |
| `name`, `short_name` | `app.name` | web manifest |
| `theme_color` | `#ffffff` | manifest and `<meta name="theme-color">` |
| `background_color` | `#ffffff` | manifest, and the background of the Apple and maskable icons |

## When nothing was generated

With `app.debug` on, `@favicon` throws and tells you to run the command. With it off, it prints nothing.

## Requirements

PHP 8.3 or newer, Laravel 12 or 13, and the GD extension with PNG and JPEG support.

Upgrading from 1.x? Read [UPGRADE.md](UPGRADE.md).

## Development

```bash
docker compose run --rm php composer install
docker compose run --rm php composer test
```

See [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md). Released under the [MIT license](LICENSE).
