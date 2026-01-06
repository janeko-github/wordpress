# Ejemplo de uso del Plugin WordPress Backup and Restore

## Escenario de uso

Imagina que tienes un sitio WordPress en desarrollo en `midominio-local.com` y quieres migrarlo a producción en `midominio.com`.

## Pasos para crear un backup

1. Instala el plugin en tu sitio WordPress de origen (`midominio-local.com`)
2. Activa el plugin desde el panel de administración
3. Ve a `Herramientas > Backup & Restore`
4. Selecciona la pestaña "Crear Backup"
5. Configura las opciones:
   - Nombre del backup: `migracion-sitio-2023`
   - Incluir carpeta uploads: ✓
   - Incluir plugins: ✓
   - Incluir temas: ✓
   - Incluir otros contenidos de wp-content: ✓
6. Haz clic en "Crear Backup"
7. El sistema generará un archivo ZIP llamado `migracion-sitio-2023.zip`
8. Descarga el archivo

## Pasos para restaurar en el nuevo sitio

1. Instala WordPress en el nuevo servidor (`midominio.com`)
2. Instala y activa el plugin WordPress Backup and Restore
3. Ve a `Herramientas > Backup & Restore`
4. Selecciona la pestaña "Restaurar Backup"
5. Sube el archivo `migracion-sitio-2023.zip` que descargaste antes
6. Haz clic en "Restaurar Backup"
7. El sistema descomprimirá el archivo y restaurará:
   - Todos los archivos del sitio
   - La base de datos completa
   - Las configuraciones del sitio

## Consideraciones importantes

- Asegúrate de tener suficiente espacio en disco para el proceso de backup/restauración
- Verifica que el servidor destino tenga las mismas o similares versiones de PHP y MySQL
- Puede ser necesario ajustar manualmente la configuración de `wp-config.php` después de la restauración
- Realiza pruebas en un entorno de desarrollo antes de usar en producción
- El plugin no modifica URLs en la base de datos, por lo que puede ser necesario usar un plugin de búsqueda y reemplazo de URLs si cambian los dominios

## Archivos generados

El backup completo incluirá:

- `database.sql` - Contiene todas las tablas y datos de la base de datos
- `wp-content/` - Directorio con todos los contenidos personalizados
- `wp-config.php` - Archivo de configuración (si se incluye)
- `metadata.json` - Información sobre el sitio original