# elephpant/favicon

Os favicons que uma aplicação Laravel precisa hoje: um comando gera os arquivos, uma diretiva Blade escreve as tags.
Só exige GD. Nenhuma imagem é processada durante a requisição.

[Read in English](README.md)

## Começo rápido

```bash
composer require elephpant/favicon
php artisan favicon:generate resources/images/logo.png
```

```blade
<head>
    @favicon
</head>
```

Rode o comando na sua máquina e versione os arquivos gravados em `public/`. O deploy não precisa fazer nada.

## O que é gerado

| Arquivo | Tamanho | Quem usa |
|---|---|---|
| `favicon.ico` | 32 | aba do navegador |
| `icon.svg` | vetor | navegadores com suporte a SVG, só quando você fornece um |
| `apple-touch-icon.png` | 180 | tela inicial do iOS |
| `icon-192.png`, `icon-512.png` | 192, 512 | Android e aplicativos instalados |
| `icon-mask.png` | 512 | ícone maskable do Android, com o logo dentro da zona segura |
| `manifest.webmanifest` | | nome, cores e ícones |

Todo endereço leva `?v=` com um hash do arquivo, para o navegador buscar o logo novo.

A imagem de origem é um PNG ou JPG com o lado maior entre 512 px e 8000 px. Se não for quadrada, entra inteira e
centralizada, sem corte. A rotação EXIF das fotos de celular é aplicada (as orientações espelhadas não). Uma imagem
muito grande precisa de mais memória que o `memory_limit` padrão, e o comando avisa.

## Comando

```bash
php artisan favicon:generate {source?} {--svg=} {--force}
```

- Sem `source`, usa `config('favicon.source')`. Caminho relativo começa na raiz do projeto.
- `--svg` copia um SVG pronto como `icon.svg`. O GD não desenha SVG, então o PNG ou JPG continua obrigatório.
- `--force` sobrescreve. Sem ele, se algum arquivo existir, nada é gravado (o `favicon.ico` vazio de um Laravel novo
  não conta).

## Configuração

```bash
php artisan vendor:publish --tag=favicon-config
```

| Chave | Padrão | |
|---|---|---|
| `source` | `resources/images/favicon.png` | imagem usada quando o comando não recebe nenhuma |
| `svg` | `null` | SVG copiado como `icon.svg` |
| `path` | `''` | subpasta de `public/` |
| `name`, `short_name` | `app.name` | manifest |
| `theme_color` | `#ffffff` | manifest e `<meta name="theme-color">` |
| `background_color` | `#ffffff` | manifest e fundo dos ícones da Apple e maskable |

## Quando nada foi gerado

Com `app.debug` ligado, `@favicon` lança uma exceção pedindo para rodar o comando. Desligado, não escreve nada.

## Requisitos

PHP 8.3 ou mais novo, Laravel 12 ou 13 e a extensão GD com suporte a PNG e JPEG.

Vindo da 1.x? Leia o [UPGRADE.md](UPGRADE.md).
