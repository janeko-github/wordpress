# WordPress Backup and Restore Plugin

Plugin para WordPress que permite crear backups completos del sitio (archivos y base de datos) y restaurarlos en otra instalación de WordPress.

## Características

- Crear backups completos de WordPress (archivos y base de datos)
- Personalizar qué componentes incluir en el backup
- Restaurar backups en otra instalación de WordPress
- Interfaz administrativa sencilla
- Archivos comprimidos en formato ZIP

## Instalación

1. Copia el archivo `wordpress-backup-restore-plugin.php` en el directorio de plugins de WordPress: `/wp-content/plugins/`
2. Activa el plugin desde el panel de administración de WordPress
3. Accede a la funcionalidad desde `Herramientas > Backup & Restore`

## Uso

### Crear un Backup

1. Ve a `Herramientas > Backup & Restore`
2. Selecciona la pestaña "Crear Backup"
3. Configura las opciones:
   - Nombre del backup (se generará automáticamente si se deja vacío)
   - Selecciona qué componentes incluir (uploads, plugins, temas, otros archivos de wp-content)
4. Haz clic en "Crear Backup"
5. El archivo ZIP se generará y estará disponible para descargar

### Restaurar un Backup

1. Ve a `Herramientas > Backup & Restore`
2. Selecciona la pestaña "Restaurar Backup"
3. Sube el archivo ZIP del backup o selecciona uno existente
4. Haz clic en "Restaurar Backup"

## Notas Importantes

- Este plugin es una versión funcional básica y debe usarse con precaución en entornos de producción
- Siempre haz una copia de seguridad manual antes de realizar operaciones de restauración
- Asegúrate de tener suficiente espacio en disco y memoria para procesos de backup/restauración
- La restauración sobrescribirá los archivos y datos existentes

## Seguridad

- El plugin implementa nonces para prevenir solicitudes falsas
- Requiere permisos de administrador para operar
- Valida tipos de archivo en operaciones de subida

## Componentes del Backup

Cada backup incluye:

- Base de datos exportada en formato SQL
- Archivos del directorio wp-content (según selección)
- Archivo de metadatos con información del sitio
- Opcionalmente wp-config.php (si está presente)

## Estructura del Plugin

El plugin está implementado como una clase PHP que:

- Agrega una página en el panel de administración
- Maneja operaciones de backup y restauración
- Procesa formularios con seguridad adecuada
- Utiliza ZipArchive para comprimir y descomprimir archivos
- Implementa funciones recursivas para manejar directorios