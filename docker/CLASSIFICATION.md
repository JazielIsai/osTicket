# Clasificación inicial de tickets

El entorno local incluye reglas editables para los temas que ya existen en
osTicket. Se crean con:

```bash
docker compose exec app php docker/seed-classification.php
docker compose exec app php docker/seed-classification.php --apply
```

El primer comando muestra una vista previa. El segundo crea solo los SLA y
filtros que falten, sin reemplazar las modificaciones posteriores hechas en
el panel de administración.

| Entrada | Departamento | Prioridad | SLA |
|---|---|---|---|
| Tema “Access Issue” | Support | Alta | 4 horas, 24/7 |
| Tema “Report a Problem” | Maintenance | Alta | 8 horas, 24/7 |
| Tema “General Inquiry” | Support | Normal | 24 horas, 24/7 |
| Tema “Feedback” | Support | Normal | 24 horas, 24/7 |
| Correo entrante `support@example.com`, si no coincide un tema anterior | Support | Normal | 24 horas, 24/7 |

Las reglas por tema se aplican a web, API y correo. La última regla solo se
aplica a la bandeja de prueba `support@example.com`. Cambia esa dirección y
la regla correspondiente cuando conectes el correo real. No se asigna un
agente automáticamente porque el único usuario actual es el administrador.

Admin Panel > Manage > Ticket Filters permite cambiar condiciones, orden y
acciones; Admin Panel > Manage > SLA Plans permite ajustar plazos y horarios.
Prueba cada ruta con un ticket de ejemplo antes de usarla con clientes.
