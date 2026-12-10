# Correo real y acceso único con Google y Microsoft 365

El contenedor actual usa Mailpit para correo saliente de prueba. El correo real
y el inicio de sesión único se configuran desde el panel de administración de
osTicket con el plugin oficial **Authentication :: OAuth2**. No guardes Client
Secrets, tokens ni contraseñas en este repositorio.

Arquitectura propuesta: `https://soporte.tudominio.com` para osTicket,
`soporte@tudominio.com` como bandeja principal de Microsoft 365 y
`ayuda@tudominio.com` como segunda bandeja de Google Workspace. Ambas
identidades pueden ofrecer SSO a los agentes. Sustituye los ejemplos por un
dominio y cuentas que controles; no se requiere tener dos bandejas si solo
usarás un proveedor para el correo.

## Preparación

1. Usa una URL estable y accesible para osTicket. Establece `HELPDESK_URL` en
   `docker-compose.yml` antes de instalar una instancia nueva; para una ya
   instalada, cambia la URL en Admin Panel > Settings > System. El callback
   OAuth2 debe coincidir exactamente con la URL pública y usar HTTPS fuera
   del desarrollo local.
2. Descarga el plugin OAuth2 oficial que corresponda a la versión instalada
   desde <https://osticket.com/download/>. Coloca el archivo PHAR en
   `include/plugins/` y actívalo en Admin Panel > Manage > Plugins. Este
   repositorio ignora los archivos `.phar`, por lo que tendrás que conservar
   el plugin por separado al desplegar.
3. Crea aplicaciones OAuth independientes para **correo** y **SSO**, en cada
   proveedor que usarás. Copia el callback que muestra cada instancia de
   osTicket: el callback de correo y el de inicio de sesión pueden diferir.

## Bandejas de entrada y salida

Para cada dirección de soporte, entra a Admin Panel > Emails > Emails y crea
o edita el correo del sistema:

- En **Remote Mailbox**, selecciona `OAuth2 - Google` o `OAuth2 - Microsoft`,
  abre **Config**, registra en Google Cloud o Microsoft Entra la URL de retorno
  que muestra osTicket, introduce Client ID y Client Secret en osTicket y
  autoriza con la cuenta de esa misma bandeja. Activa Email Fetching.
- En **Outgoing (SMTP)**, configura el SMTP y OAuth2 del proveedor. Después
  selecciona ese correo como emisor y envía un mensaje de prueba desde
  osTicket. Mientras no se configure SMTP real, `sendmail` seguirá llegando
  a Mailpit.
- El servicio `cron` ya consulta el correo cada cinco minutos. Verifica que
  un mensaje entrante cree un ticket y que la respuesta del agente llegue al
  remitente.

Guías oficiales: [Google correo](https://docs.osticket.com/en/latest/OAuth2/Google%20Authorization%20Guide.html),
[Microsoft correo](https://docs.osticket.com/en/latest/OAuth2/Microsoft%20Authorization%20Guide.html).
Para Microsoft, usa la versión más reciente del plugin compatible con este
osTicket; el proveedor ha cambiado sus endpoints de correo.

## Inicio de sesión único para agentes

En Admin Panel > Manage > Plugins, crea una instancia **Google** y otra
**Microsoft** del plugin OAuth2. Selecciona **Agents** como Authentication
Target, registra el callback de cada instancia en Google Cloud y Microsoft
Entra, e introduce sus credenciales en osTicket. El correo del agente en
osTicket debe coincidir con el de su identidad Google o Microsoft. Mantén
habilitada la opción **Use any available backend** en la cuenta administradora
hasta comprobar ambos accesos.

Guías oficiales: [Google SSO](https://docs.osticket.com/en/latest/OAuth2/Google%20Authentication%20%28SSO%29%20Guide.html),
[Microsoft SSO](https://docs.osticket.com/en/latest/OAuth2/Microsoft%20Authentication%20%28SSO%29%20Guide.html).
