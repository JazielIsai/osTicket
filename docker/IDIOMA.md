# Idioma español en osTicket

Este proyecto utiliza `es_MX` (español de México) para las instalaciones nuevas. El paquete de traducción de osTicket no forma parte del código fuente.

1. Descarga el paquete **Spanish - Mexico** para la serie **1.18.x** desde [la página oficial de osTicket](https://osticket.com/download/) > **Language Packs**.
2. Coloca `es_MX.phar` en `include/i18n/es_MX.phar`, antes de iniciar una instalación nueva. El archivo `.phar` está excluido de Git.
3. Para una instalación existente, entra como administrador y abre **Panel de administración > Configuración > Sistema**. Selecciona **Español (México)** en **Idioma principal** y guarda.
4. En el perfil de cada agente, selecciona **Español (México)** como idioma preferido si tiene una preferencia individual configurada. Los usuarios pueden seleccionar su idioma preferido desde su perfil cuando esa opción esté habilitada.

Si falta el paquete al instalar desde Docker, el instalador usa inglés para evitar una instalación fallida y muestra un aviso en los logs. Copiar el paquete después no cambia automáticamente el idioma de una base de datos existente: aplica el paso 3.

Los nombres, asuntos, mensajes y plantillas que ya estaban guardados en inglés no se traducen automáticamente; hay que editarlos desde el panel de administración si se quieren mostrar en español.
