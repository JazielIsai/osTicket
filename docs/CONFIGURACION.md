# Configurar el Centro de soporte

El diseño del portal y del panel está en el código. Lo que sigue vive en la
base de datos, así que hay que hacerlo **una vez en cada servidor** desde
**Panel de administración**.

## 1. Idioma

**Configuración → Sistema → Idioma por defecto:** Español (México).

## 2. Correos en español con el diseño del portal

Las plantillas para el cliente (confirmación de solicitud, respuesta del
agente, confirmación de mensaje y respuesta automática) están en
`include/i18n/es_MX/templates/email/`. osTicket las usa cuando el conjunto de
plantillas es de idioma español y no tiene copia propia guardada.

1. **Correos → Plantillas → Agregar nuevo conjunto**
   - Nombre: `Plantillas en español`
   - Idioma: Español (México)
   - No copiar de otro conjunto.
2. **Configuración → Correos → Plantilla por defecto:** `Plantillas en español`.

> Si después editas una plantilla desde el panel, esa copia guardada reemplaza
> a la del código.

## 3. Confirmación al cliente

La página de contacto promete un correo con el número de seguimiento.

- **Configuración → Autorespondedor → Nuevo ticket:** activado.
- En cada área (**Agentes → Departamentos**), *Respuesta automática de
  nuevo ticket* activada.

## 4. Textos que vienen de la base de datos

| Dónde | Qué poner |
| --- | --- |
| **Agentes → Departamentos** | Nombres en español (p. ej. Soporte, Ventas, Mantenimiento). |
| **Gestionar → Temas de ayuda** | Nombres en español; son los que el cliente elige al escribir. |
| **Gestionar → Formularios → Detalles del ticket → Detalles del problema** | Ayuda: *Cuéntanos qué pasó, desde cuándo y qué intentaste. Así te ayudamos más rápido.* |
| **Gestionar → Páginas** | Enlace de acceso, recuperar contraseña y registro: copiar el texto en español. |

## 5. Horario y tiempo de respuesta

Se muestran en el inicio y en la página de contacto. Se editan en un solo
lugar: `include/client/support-info.inc.php`.

## 6. Estado al responder (opcional)

osTicket trae los estados Abierto, Resuelto y Cerrado. Para saber qué tickets
esperan al cliente:

1. **Gestionar → Listas → Estados de ticket → Agregar:** `Esperando al
   cliente`, tipo *Abierto*.
2. Al responder, el agente elige ese estado en *Estado del ticket*.

## 7. Correo en desarrollo

En local los correos salen a Mailpit (`http://localhost:8025`). Si ese puerto
está ocupado:

```bash
MAILPIT_PORT=8026 docker compose up -d
```
