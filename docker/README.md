# osTicket en Docker (desarrollo)

```bash
docker compose up -d --build
```

| Servicio | URL |
|---|---|
| Portal de clientes | http://localhost:8080/ |
| Panel de agentes | http://localhost:8080/scp/ (usuario `ostadmin`, contraseña `Admin1234!`) |
| Mailpit (correos salientes) | http://localhost:8025/ |

- El código del repo se monta en `/var/www/html`, así que los cambios en PHP/CSS se ven al recargar.
- En el primer arranque el contenedor `app` crea `include/ost-config.php` (ignorado por git) y ejecuta el instalador automáticamente. Desactívalo con `OSTICKET_AUTO_INSTALL=0`.
- El servicio `cron` ejecuta `api/cron.php` cada 5 minutos (recolección de correo, SLA, etc.).
- PHP envía el correo con `msmtp` a Mailpit.

Reinstalar desde cero:

```bash
docker compose down -v && rm include/ost-config.php && docker compose up -d
```

Las credenciales y URLs se cambian en `docker-compose.yml`. Es una configuración de desarrollo: no la uses tal cual en producción (credenciales fijas, carpeta `setup/` presente).
