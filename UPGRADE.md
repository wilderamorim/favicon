# Upgrading from 1.x to 2.0

2.0 is a rewrite for Laravel. 1.x runs on PHP 7 only. There is no plain PHP API in 2.0, so a plain PHP project
on PHP 8 has no version of this package to use.

| 1.x | 2.0 |
|---|---|
| `new Favicon($source, $folder, $url)` regenerated the images on every request | `php artisan favicon:generate` once |
| `->favicon()->render()` | `@favicon` |
| website URL, title, color, RSS as constructor arguments | `config/favicon.php`; addresses come from `asset()` |
| image cropped to fill | image fitted, never cropped |
| sizes from 16x16, a source of any size | source of 512px or more |

Removed: the `apple-touch-icon-precomposed` sizes, the Windows tile tags and images, and the RSS notification tag.

Delete the files 1.x generated (`apple-touch-icon-57x57.png`, `favicon-196x196.png`, `mstile-*.png` and so on),
then run the command.
