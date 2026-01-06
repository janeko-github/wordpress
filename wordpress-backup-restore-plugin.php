<?php
/**
 * Plugin Name: WordPress Backup and Restore
 * Description: Plugin para hacer backups completos de WordPress y restaurarlos en otra instalación.
 * Version: 1.0
 * Author: Your Name
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class WordPressBackupRestore {
    
    private $plugin_url;
    private $plugin_path;
    
    public function __construct() {
        $this->plugin_url = plugin_dir_url(__FILE__);
        $this->plugin_path = plugin_dir_path(__FILE__);
        
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_post_create_backup', array($this, 'handle_backup_request'));
        add_action('admin_post_restore_backup', array($this, 'handle_restore_request'));
        add_action('admin_post_restore_backup_file', array($this, 'handle_restore_from_file'));
        add_action('admin_post_download_backup', array($this, 'handle_download_backup'));
        add_action('admin_post_delete_backup', array($this, 'handle_delete_backup'));
        add_action('wp_ajax_upload_backup_file', array($this, 'handle_ajax_upload'));
    }
    
    public function add_admin_menu() {
        add_management_page(
            'Backup & Restore',
            'Backup & Restore',
            'manage_options',
            'backup-restore',
            array($this, 'admin_page')
        );
    }
    
    public function admin_page() {
        $action = isset($_GET['action']) ? $_GET['action'] : 'backup';
        
        echo '<div class="wrap">';
        echo '<h1>WordPress Backup & Restore</h1>';
        
        if ($action === 'restore') {
            $this->restore_page();
        } else {
            $this->backup_page();
        }
        
        echo '</div>';
    }
    
    private function backup_page() {
        ?>
        <div class="card">
            <h2>Crear Backup</h2>
            <p>Este plugin crea un backup completo de tu sitio WordPress (archivos y base de datos).</p>
            
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                <input type="hidden" name="action" value="create_backup">
                <?php wp_nonce_field('create_backup_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Nombre del backup</th>
                        <td>
                            <input type="text" name="backup_name" value="backup_<?php echo date('Y-m-d_H-i-s'); ?>" class="regular-text" />
                            <p class="description">Nombre para el archivo de backup (sin extensión)</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Incluir archivos</th>
                        <td>
                            <fieldset>
                                <legend class="screen-reader-text"><span>Incluir archivos</span></legend>
                                <label>
                                    <input type="checkbox" name="include_uploads" checked value="1" /> Incluir carpeta uploads
                                </label><br>
                                <label>
                                    <input type="checkbox" name="include_plugins" value="1" /> Incluir plugins
                                </label><br>
                                <label>
                                    <input type="checkbox" name="include_themes" value="1" /> Incluir temas
                                </label><br>
                                <label>
                                    <input type="checkbox" name="include_wp_content" value="1" /> Incluir otros contenidos de wp-content
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" id="submit" class="button button-primary" value="Crear Backup">
                </p>
            </form>
        </div>
        
        <div class="card">
            <h2>Backups Existentes</h2>
            <?php $this->list_existing_backups(); ?>
        </div>
        <?php
    }
    
    private function restore_page() {
        ?>
        <div class="card">
            <h2>Restaurar Backup</h2>
            <p>Selecciona un archivo de backup para restaurar tu sitio WordPress.</p>
            
            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="restore_backup">
                <?php wp_nonce_field('restore_backup_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">Archivo de backup</th>
                        <td>
                            <input type="file" name="backup_file" accept=".zip" required />
                            <p class="description">Selecciona el archivo .zip del backup</p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" name="submit" id="submit" class="button button-primary" value="Restaurar Backup">
                </p>
            </form>
        </div>
        
        <div class="card">
            <h2>Backups Existentes</h2>
            <?php $this->list_existing_backups('restore'); ?>
        </div>
        <?php
    }
    
    private function list_existing_backups($mode = 'backup') {
        $backup_dir = WP_CONTENT_DIR . '/backup-restore/';
        
        if (!is_dir($backup_dir)) {
            echo '<p>No hay backups disponibles.</p>';
            return;
        }
        
        $files = glob($backup_dir . '*.zip');
        
        if (empty($files)) {
            echo '<p>No hay backups disponibles.</p>';
            return;
        }
        
        echo '<ul>';
        foreach ($files as $file) {
            $filename = basename($file);
            $filesize = size_format(filesize($file));
            $modified = date('Y-m-d H:i:s', filemtime($file));
            
            echo '<li>';
            echo '<strong>' . esc_html($filename) . '</strong> ';
            echo '(' . $filesize . ') - ' . $modified;
            
            if ($mode === 'backup') {
                // Opciones para descargar o eliminar
                echo ' | <a href="' . admin_url('admin-post.php?action=download_backup&file=' . urlencode($filename) . '&nonce=' . wp_create_nonce('download_backup')) . '">Descargar</a>';
                echo ' | <a href="' . admin_url('admin-post.php?action=delete_backup&file=' . urlencode($filename) . '&nonce=' . wp_create_nonce('delete_backup')) . '">Eliminar</a>';
            } else {
                // Opción para restaurar
                echo ' | <a href="#" onclick="restoreFromFile(\'' . esc_js($filename) . '\')">Restaurar desde este archivo</a>';
            }
            
            echo '</li>';
        }
        echo '</ul>';
        
        if ($mode === 'restore') {
            ?>
            <script>
            function restoreFromFile(filename) {
                // Crear un formulario temporal para enviar el nombre del archivo
                var form = document.createElement('form');
                form.method = 'post';
                form.action = '<?php echo admin_url('admin-post.php'); ?>';
                
                var actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'restore_backup_file';
                
                var fileInput = document.createElement('input');
                fileInput.type = 'hidden';
                fileInput.name = 'backup_filename';
                fileInput.value = filename;
                
                var nonceInput = document.createElement('input');
                nonceInput.type = 'hidden';
                nonceInput.name = 'nonce';
                nonceInput.value = '<?php echo wp_create_nonce('restore_backup_file'); ?>';
                
                form.appendChild(actionInput);
                form.appendChild(fileInput);
                form.appendChild(nonceInput);
                
                document.body.appendChild(form);
                form.submit();
            }
            </script>
            <?php
        }
    }
    
    public function handle_backup_request() {
        // Verificar nonce
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'create_backup_nonce')) {
            wp_die('No autorizado');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos para hacer esto');
        }
        
        $backup_name = isset($_POST['backup_name']) ? sanitize_text_field($_POST['backup_name']) : '';
        if (empty($backup_name)) {
            $backup_name = 'backup_' . date('Y-m-d_H-i-s');
        }
        
        $include_uploads = isset($_POST['include_uploads']) ? true : false;
        $include_plugins = isset($_POST['include_plugins']) ? true : false;
        $include_themes = isset($_POST['include_themes']) ? true : false;
        $include_wp_content = isset($_POST['include_wp_content']) ? true : false;
        
        $result = $this->create_backup($backup_name, $include_uploads, $include_plugins, $include_themes, $include_wp_content);
        
        if ($result['success']) {
            wp_redirect(admin_url('tools.php?page=backup-restore&message=backup_success&filename=' . urlencode($result['filename'])));
        } else {
            wp_redirect(admin_url('tools.php?page=backup-restore&error=' . urlencode($result['error'])));
        }
        exit;
    }
    
    private function create_backup($backup_name, $include_uploads, $include_plugins, $include_themes, $include_wp_content) {
        // Directorio de backups
        $backup_dir = WP_CONTENT_DIR . '/backup-restore/';
        if (!is_dir($backup_dir)) {
            wp_mkdir_p($backup_dir);
        }
        
        // Nombre del archivo de backup
        $filename = sanitize_file_name($backup_name . '.zip');
        $backup_path = $backup_dir . $filename;
        
        // Incluir librería de ZipArchive si no está disponible
        if (!class_exists('ZipArchive')) {
            return array('success' => false, 'error' => 'ZipArchive no está disponible en este servidor');
        }
        
        $zip = new ZipArchive();
        if ($zip->open($backup_path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            return array('success' => false, 'error' => 'No se puede crear el archivo ZIP');
        }
        
        // Agregar wp-config.php
        if (file_exists(ABSPATH . 'wp-config.php')) {
            $zip->addFile(ABSPATH . 'wp-config.php', 'wp-config.php');
        }
        
        // Agregar directorio wp-content
        $this->add_directory_to_zip($zip, ABSPATH . 'wp-content/', 'wp-content/', array(
            'uploads' => $include_uploads,
            'plugins' => $include_plugins,
            'themes' => $include_themes,
            'other' => $include_wp_content
        ));
        
        // Exportar base de datos
        $db_backup = $this->export_database();
        if ($db_backup['success']) {
            $zip->addFromString('database.sql', $db_backup['sql']);
        } else {
            $zip->close();
            unlink($backup_path);
            return array('success' => false, 'error' => 'Error al exportar la base de datos: ' . $db_backup['error']);
        }
        
        // Agregar archivo de metadatos
        $metadata = array(
            'created_at' => date('Y-m-d H:i:s'),
            'wordpress_version' => get_bloginfo('version'),
            'site_url' => site_url(),
            'home_url' => home_url(),
            'includes' => array(
                'uploads' => $include_uploads,
                'plugins' => $include_plugins,
                'themes' => $include_themes,
                'wp_content' => $include_wp_content
            )
        );
        $zip->addFromString('metadata.json', json_encode($metadata, JSON_PRETTY_PRINT));
        
        $zip->close();
        
        return array('success' => true, 'filename' => $filename);
    }
    
    private function add_directory_to_zip($zip, $source_dir, $zip_dir, $options) {
        if (!is_dir($source_dir)) {
            return;
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source_dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            $relative_path = substr($file->getPathname(), strlen($source_dir));
            $path_parts = explode('/', $relative_path);
            $first_dir = isset($path_parts[0]) ? $path_parts[0] : '';
            
            // Determinar si este archivo debe incluirse según las opciones
            $include_file = true;
            
            if ($first_dir === 'uploads' && !$options['uploads']) {
                $include_file = false;
            } elseif ($first_dir === 'plugins' && !$options['plugins']) {
                $include_file = false;
            } elseif ($first_dir === 'themes' && !$options['themes']) {
                $include_file = false;
            } elseif (($first_dir === 'mu-plugins' || $first_dir === 'languages') && !$options['other']) {
                $include_file = false;
            }
            
            if ($include_file) {
                $zip->addFile($file->getPathname(), $zip_dir . $relative_path);
            }
        }
    }
    
    private function export_database() {
        global $wpdb;
        
        try {
            // Obtener todas las tablas
            $tables = $wpdb->get_results('SHOW TABLES', ARRAY_N);
            $sql = "-- WordPress Database Export\n";
            $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            
            foreach ($tables as $table_row) {
                $table_name = $table_row[0];
                
                // Obtener estructura de la tabla
                $create_table = $wpdb->get_row("SHOW CREATE TABLE `$table_name`", ARRAY_N);
                $sql .= $create_table[1] . ";\n\n";
                
                // Obtener datos de la tabla
                $rows = $wpdb->get_results("SELECT * FROM `$table_name`", ARRAY_A);
                
                if (!empty($rows)) {
                    $sql .= "INSERT INTO `$table_name` VALUES\n";
                    
                    $row_count = count($rows);
                    $current_row = 0;
                    
                    foreach ($rows as $row) {
                        $values = array();
                        foreach ($row as $value) {
                            if ($value === null) {
                                $values[] = 'NULL';
                            } else {
                                $values[] = "'" . esc_sql($value) . "'";
                            }
                        }
                        
                        $sql .= "(" . implode(', ', $values) . ")";
                        $current_row++;
                        if ($current_row < $row_count) {
                            $sql .= ",\n";
                        } else {
                            $sql .= ";\n\n";
                        }
                    }
                }
            }
            
            return array('success' => true, 'sql' => $sql);
        } catch (Exception $e) {
            return array('success' => false, 'error' => $e->getMessage());
        }
    }
    
    public function handle_restore_request() {
        // Verificar nonce
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'restore_backup_nonce')) {
            wp_die('No autorizado');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos para hacer esto');
        }
        
        if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&error=upload_error'));
            exit;
        }
        
        $file = $_FILES['backup_file'];
        
        // Verificar que sea un archivo ZIP
        if ($file['type'] !== 'application/zip' && $file['type'] !== 'application/x-zip-compressed') {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&error=invalid_file_type'));
            exit;
        }
        
        // Mover archivo temporal al directorio de backups
        $backup_dir = WP_CONTENT_DIR . '/backup-restore/';
        if (!is_dir($backup_dir)) {
            wp_mkdir_p($backup_dir);
        }
        
        $temp_path = $backup_dir . basename($file['name']);
        if (!move_uploaded_file($file['tmp_name'], $temp_path)) {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&error=move_error'));
            exit;
        }
        
        $result = $this->restore_backup($temp_path);
        
        // Eliminar archivo temporal después de la restauración
        unlink($temp_path);
        
        if ($result['success']) {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&message=restore_success'));
        } else {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&error=' . urlencode($result['error'])));
        }
        exit;
    }
    
    private function restore_backup($backup_path) {
        if (!class_exists('ZipArchive')) {
            return array('success' => false, 'error' => 'ZipArchive no está disponible en este servidor');
        }
        
        $zip = new ZipArchive();
        if ($zip->open($backup_path) !== TRUE) {
            return array('success' => false, 'error' => 'No se puede abrir el archivo ZIP');
        }
        
        // Directorio temporal para extracción
        $temp_dir = WP_CONTENT_DIR . '/backup-restore-temp/';
        if (is_dir($temp_dir)) {
            $this->delete_directory($temp_dir);
        }
        wp_mkdir_p($temp_dir);
        
        // Extraer todo el contenido
        $zip->extractTo($temp_dir);
        $zip->close();
        
        // Restaurar base de datos si existe
        $db_file = $temp_dir . 'database.sql';
        if (file_exists($db_file)) {
            $result = $this->import_database($db_file);
            if (!$result['success']) {
                $this->delete_directory($temp_dir);
                return array('success' => false, 'error' => 'Error al importar la base de datos: ' . $result['error']);
            }
        }
        
        // Restaurar archivos
        $this->restore_files($temp_dir);
        
        // Eliminar directorio temporal
        $this->delete_directory($temp_dir);
        
        return array('success' => true);
    }
    
    private function import_database($sql_file) {
        global $wpdb;
        
        try {
            $sql_content = file_get_contents($sql_file);
            if ($sql_content === false) {
                return array('success' => false, 'error' => 'No se puede leer el archivo SQL');
            }
            
            // Dividir el archivo SQL en sentencias individuales
            $statements = explode(';', $sql_content);
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    $result = $wpdb->query($statement);
                    if ($result === false) {
                        return array('success' => false, 'error' => 'Error en la consulta SQL: ' . $wpdb->last_error);
                    }
                }
            }
            
            return array('success' => true);
        } catch (Exception $e) {
            return array('success' => false, 'error' => $e->getMessage());
        }
    }
    
    private function restore_files($temp_dir) {
        // Restaurar wp-config.php si existe (cuidado con este paso en producción)
        if (file_exists($temp_dir . 'wp-config.php')) {
            // Opcionalmente, copiar wp-config.php si se desea
            // copy($temp_dir . 'wp-config.php', ABSPATH . 'wp-config.php');
        }
        
        // Restaurar directorio wp-content
        if (is_dir($temp_dir . 'wp-content/')) {
            $this->copy_directory($temp_dir . 'wp-content/', ABSPATH . 'wp-content/');
        }
    }
    
    private function copy_directory($src, $dst) {
        if (!is_dir($src)) {
            return;
        }
        
        if (!is_dir($dst)) {
            wp_mkdir_p($dst);
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            $dest_path = $dst . substr($file->getPathname(), strlen($src));
            
            if ($file->isDir()) {
                if (!is_dir($dest_path)) {
                    wp_mkdir_p($dest_path);
                }
            } else {
                copy($file->getPathname(), $dest_path);
            }
        }
    }
    
    private function delete_directory($dir) {
        if (!is_dir($dir)) {
            return;
        }
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        
        rmdir($dir);
    }
    
    public function handle_ajax_upload() {
        // Verificar nonce
        if (!isset($_POST['upload_backup_nonce']) || !wp_verify_nonce($_POST['upload_backup_nonce'], 'upload_backup_nonce')) {
            wp_die('No autorizado');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos para hacer esto');
        }
        
        // Manejar la subida del archivo
        if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error('Error al subir el archivo');
        }
        
        $file = $_FILES['backup_file'];
        
        // Verificar que sea un archivo ZIP
        if ($file['type'] !== 'application/zip' && $file['type'] !== 'application/x-zip-compressed') {
            wp_send_json_error('Tipo de archivo no válido. Se requiere un archivo ZIP.');
        }
        
        // Mover archivo al directorio de backups
        $backup_dir = WP_CONTENT_DIR . '/backup-restore/';
        if (!is_dir($backup_dir)) {
            wp_mkdir_p($backup_dir);
        }
        
        $temp_path = $backup_dir . basename($file['name']);
        if (move_uploaded_file($file['tmp_name'], $temp_path)) {
            wp_send_json_success(array(
                'message' => 'Archivo subido correctamente',
                'file_path' => $temp_path
            ));
        } else {
            wp_send_json_error('No se pudo guardar el archivo');
        }
    }
    
    public function handle_restore_from_file() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'restore_backup_file')) {
            wp_die('No autorizado');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos para hacer esto');
        }
        
        if (!isset($_POST['backup_filename'])) {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&error=missing_filename'));
            exit;
        }
        
        $filename = sanitize_file_name($_POST['backup_filename']);
        $backup_path = WP_CONTENT_DIR . '/backup-restore/' . $filename;
        
        if (!file_exists($backup_path)) {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&error=file_not_found'));
            exit;
        }
        
        $result = $this->restore_backup($backup_path);
        
        if ($result['success']) {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&message=restore_success'));
        } else {
            wp_redirect(admin_url('tools.php?page=backup-restore&action=restore&error=' . urlencode($result['error'])));
        }
        exit;
    }
    
    public function handle_download_backup() {
        if (!isset($_GET['file']) || !isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'download_backup')) {
            wp_die('No autorizado');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos para hacer esto');
        }
        
        $filename = sanitize_file_name($_GET['file']);
        $backup_path = WP_CONTENT_DIR . '/backup-restore/' . $filename;
        
        if (!file_exists($backup_path)) {
            wp_die('Archivo no encontrado');
        }
        
        // Enviar archivo para descarga
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($backup_path));
        
        readfile($backup_path);
        exit;
    }
    
    public function handle_delete_backup() {
        if (!isset($_GET['file']) || !isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'delete_backup')) {
            wp_die('No autorizado');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos para hacer esto');
        }
        
        $filename = sanitize_file_name($_GET['file']);
        $backup_path = WP_CONTENT_DIR . '/backup-restore/' . $filename;
        
        if (file_exists($backup_path)) {
            unlink($backup_path);
        }
        
        wp_redirect(admin_url('tools.php?page=backup-restore'));
        exit;
    }
}

// Inicializar el plugin
new WordPressBackupRestore();