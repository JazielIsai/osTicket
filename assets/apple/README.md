# Tema Apple para osTicket

Capa visual inspirada en las guías de diseño de Apple para el portal de
clientes y el panel de agentes.

## Estructura

| Archivo | Uso |
|---|---|
| `css/base.css` | Tokens (colores, radios, sombras, tipografía) y controles comunes |
| `css/portal.css` | Portal de clientes |
| `css/scp.css` | Panel de agentes y login de agentes |
| `css/icons.css` | Iconos de la navegación del panel (Font Awesome 3.2 en lugar de GIF) |

Los carga `include/apple-theme.inc.php`, que se incluye desde:

- `include/client/header.inc.php` (además reestructura la cabecera: barra
  translúcida con logo, navegación y cuenta; logotipo de texto si no hay
  logo personalizado)
- `include/staff/header.inc.php`
- `include/staff/login.header.php`

Cada archivo se sirve con `?v=<mtime>` para que el navegador recargue los
cambios.

## Cómo funciona

El tema se aplica **encima** de los estilos originales (`assets/default`,
`css/`, `scp/css/`). No modifica esos archivos, así que una actualización de
osTicket no lo pisa. Por eso usa `!important` en muchos sitios: los estilos
originales usan IDs y selectores muy específicos.

Para cambiar colores o radios, edita las variables `--ap-*` de
`css/base.css`.

## Iconos

`css/icons.css` asocia cada clase `iconclass` de `include/class.nav.php` a un
glyph de Font Awesome. Si un plugin añade una entrada de menú con una clase
nueva, se mostrará sin icono hasta que se añada aquí.

## Pendiente

- Modo oscuro.
