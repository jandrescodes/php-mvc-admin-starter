# Gridge — kit de marca

**Idea:** cuatro piezas en cuadrícula: tres sólidas y una hueca (permisos concedidos y uno por conceder). Sin candados ni escudos.

## Dónde está cada cosa

- **`public/img/brand/`** (se despliega): lo que usa la aplicación y su maestro. `symbol.svg`, `symbol-dark.svg`, `logo-horizontal.svg`, `logo-horizontal-dark.svg`, `symbol-512.png` (PDF), `favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, iconos 192/512/maskable y `site.webmanifest`. Si cambias el símbolo, edita ahí.
- **`docs/brand/`** (no se despliega): lo que no usa la aplicación.
    - `stacked.svg` — lockup apilado. `symbol-small.svg` — corte para ≤ 24 px (fuente del favicon).
    - `variants/` — negro, blanco y mono `#3f6791` de símbolo, horizontal y apilado, más cuadrado y app-icon (SVG). Los PNG se regeneran a partir de estos SVG.
    - `social-preview.png` — imagen de 1280×640 para el social preview de GitHub (Settings → General → Social preview).
    - `board.html` — presentación con mockups. `preview.html` — pruebas de tamaño, fondos y un solo color.

El nombre de los lockups está convertido a trazos (Inter SemiBold, licencia OFL).

## Color

| Uso                        | HEX       | RGB           |
| -------------------------- | --------- | ------------- |
| Símbolo                    | `#3f6791` | 63, 103, 145  |
| Símbolo sobre fondo oscuro | `#7ea6d3` | 126, 166, 211 |
| Nombre                     | `#1d2b3a` | 29, 43, 58    |
| Nombre sobre fondo oscuro  | `#e9eef4` | 233, 238, 244 |

`#3f6791` sobre blanco da ≈ 6:1; `#7ea6d3` sobre `#212529` da ≈ 6:1. CMYK y Pantone sin definir: pídelos a la imprenta si se imprime.

## Tamaños mínimos

- Símbolo: 24 px con `symbol.svg`; por debajo, `symbol-small.svg` (favicon de 16 px).
- Lockup horizontal: 120 px de ancho. Apilado: 96 px.

## Espacio libre

Al menos la altura de una pieza (≈ 1/3 del alto del símbolo) alrededor del logo.

## Fondos

Claro: color o negro. Oscuro: `-dark` o `-white`. Sobre foto o color saturado: `-white` o `-black`, según contraste.

## No hacer

Reordenar o girar las piezas, rellenar la hueca, añadir sombras o degradados, usar otro azul, escribir el nombre con otra fuente.

## Uso en la aplicación

`views/layouts/brand-mark.php` (símbolo o lockup según tema), `views/layouts/favicons.php` (favicons y manifest), `ReportDocument::Header()` (PDF) y `MailService` (correos).

## Pendiente

Búsqueda de marca registrada y de dominio del nombre: no realizada.
