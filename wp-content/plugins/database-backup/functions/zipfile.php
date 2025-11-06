<?php

/**
 * AJAX handler for compressing a backup file and deleting the original
 */

if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
}

function database_backup_enqueue_scripts9()
{
    wp_enqueue_script(
        'database-backup',
        plugins_url('/js/database-backup.js', __FILE__), // Ajuste o caminho conforme necessário
        ['jquery'],
        '6.8.2',
        true
    );

    wp_localize_script('database-backup', 'backupSettings', [
        'nonce' => wp_create_nonce('backupdatabase_manage'),
        'ajaxurl' => admin_url('admin-ajax.php')
    ]);
}
//add_action('admin_enqueue_scripts', 'database_backup_enqueue_scripts9');

function database_backup_gzcompressfile(string $inFilename, int $level = 1)
{
    //error_log('Starting compression for: ' . $inFilename);

    $extension = pathinfo($inFilename, PATHINFO_EXTENSION);
    if ($extension === 'gz') {
        error_log('File is already gzipped: ' . $inFilename);
        return $inFilename;
    }

    try {
        $inFile = fopen($inFilename, 'rb');
        if ($inFile === false) {
            error_log('Unable to open input file: ' . $inFilename);
            return false;
        }
    } catch (Exception $e) {
        error_log('Exception opening input file: ' . $e->getMessage());
        return false;
    }

    $gzFilename = $inFilename . '.gz';
    $mode = 'wb' . $level;
    try {
        $gzFile = gzopen($gzFilename, $mode);
        if ($gzFile === false) {
            fclose($inFile);
            error_log('Unable to open output file: ' . $gzFilename);
            return false;
        }
    } catch (Exception $e) {
        fclose($inFile);
        error_log('Exception opening output file: ' . $e->getMessage());
        return false;
    }

    $length = 512 * 1024; // 512 kB
    try {
        while (!feof($inFile)) {
            $data = fread($inFile, $length);
            if ($data === false) {
                error_log('Failed to read from input file: ' . $inFilename);
                fclose($inFile);
                gzclose($gzFile);
                return false;
            }
            if (gzwrite($gzFile, $data) === false) {
                error_log('Failed to write to output file: ' . $gzFilename);
                fclose($inFile);
                gzclose($gzFile);
                return false;
            }
        }
        fclose($inFile);
        gzclose($gzFile);
        //error_log('Compression completed: ' . $gzFilename);
        return $gzFilename;
    } catch (Exception $e) {
        error_log('Exception during compression: ' . $e->getMessage());
        fclose($inFile);
        gzclose($gzFile);
        return false;
    }
}

function database_backup_ajax_create()
{
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        error_log('Create backup failed: Invalid nonce');
        wp_send_json(['status' => 'error', 'message' => 'Invalid nonce']);
    }
    if (!current_user_can('manage_options')) {
        error_log('Create backup failed: User lacks manage_options permission');
        wp_send_json(['status' => 'error', 'message' => 'Unauthorized']);
    }

    $filename = 'db_bup-' . time() . '.sql';

    $path = DATABASE_BACKUP_PATH . "/functions/dobackup.php";
    require_once $path;

    // error_log('Backup created: ' . $filename);
    // wp_send_json(['status' => 'ok', 'filename' => $filename]);
}
add_action('wp_ajax_database_backup_ajax_create', 'database_backup_ajax_create');

function database_backup_ajax_check_file()
{
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        error_log('Check file failed: Invalid nonce');
        wp_send_json(['status' => 'error', 'message' => 'Invalid nonce']);
    }
    if (!current_user_can('manage_options')) {
        error_log('Check file failed: User lacks manage_options permission');
        wp_send_json(['status' => 'error', 'message' => 'Unauthorized']);
    }

    $database_backup_file = isset($_POST['database_backup_file']) ? sanitize_file_name($_POST['database_backup_file']) : '';
    $filepath = DATABASE_BACKUP_PLACE . '/' . $database_backup_file;

    if (!file_exists($filepath)) {
        error_log('Check file failed: File does not exist - ' . $filepath);
        wp_send_json(['status' => 'error', 'message' => 'Backup file does not exist']);
    }
    if (!is_readable($filepath)) {
        error_log('Check file failed: File is not readable - ' . $filepath);
        wp_send_json(['status' => 'error', 'message' => 'Backup file is not readable']);
    }
    if (filesize($filepath) === 0) {
        error_log('Check file failed: File is empty - ' . $filepath);
        wp_send_json(['status' => 'error', 'message' => 'Backup file is empty']);
    }

    //error_log('Backup file is ready: ' . $filepath);
    wp_send_json(['status' => 'ok', 'message' => 'Backup file is ready']);
}
add_action('wp_ajax_database_backup_ajax_check_file', 'database_backup_ajax_check_file');

/**
 * AJAX Handler para a compressão automática (condicional) de backups.
 * Esta função é chamada pelo JavaScript após a criação de um novo backup.
 * 
 * ELA RETORNA UMA RESPOSTA JSON NO PADRÃO WORDPRESS:
 * - Em sucesso: { "success": true, "data": { "compressed": true/false, "message": "..." } }
 * - Em erro:   { "success": false, "data": { "message": "..." } }
 */
/**
 * AJAX HANDLER #2: Automatic (Conditional) Compression.
 * Triggered after backup creation. DELETES the original file.
 */
function database_backup_ajax_compress()
{
    // Perform security checks
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        wp_send_json_error(['message' => 'Invalid nonce']);
    }
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized']);
    }

    // Check business rule: is compression enabled?
    if (get_option('database_backup_compression', 'no') !== 'yes') {
        wp_send_json_success(['compressed' => false, 'message' => 'Compression is disabled in settings.']);
        return; // Important to exit here
    }

    $file_to_compress = isset($_POST['database_backup_file']) ? sanitize_file_name($_POST['database_backup_file']) : '';

    // --- CRITICAL CHANGE IS HERE ---
    // Call the engine and analyze its detailed response.
    $result = database_backup_core_compress_backup_file($file_to_compress, true);

    if ($result['success']) {
        // Compression was successful. Now, let's craft the right message.
        if ($result['deleted_original'] === false) {
            // This is the key improvement: we detected a failed deletion.
            wp_send_json_success([
                'compressed' => true,
                'message'    => 'Backup compressed, but failed to delete the original .sql file. Please check server file permissions.'
            ]);
        } else {
            // Deletion was successful or not applicable.
            wp_send_json_success([
                'compressed' => true,
                'message'    => 'File compressed and original removed successfully.'
            ]);
        }
    } else {
        // The core_compress_backup_file function failed.
        wp_send_json_error(['message' => $result['message'] ?? 'Automatic compression failed.']);
    }
}
add_action('wp_ajax_database_backup_ajax_compress', 'database_backup_ajax_compress');
add_action('wp_ajax_database_backup_ajax_compress', 'database_backup_ajax_compress');

function database_backup_ajax_check_compressed_file()
{
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        error_log('Check compressed file failed: Invalid nonce');
        wp_send_json(['status' => 'error', 'message' => 'Invalid nonce']);
    }
    if (!current_user_can('manage_options')) {
        error_log('Check compressed file failed: User lacks manage_options permission');
        wp_send_json(['status' => 'error', 'message' => 'Unauthorized']);
    }

    $database_backup_file = isset($_POST['database_backup_file']) ? sanitize_file_name($_POST['database_backup_file']) : '';
    $gz_filepath = DATABASE_BACKUP_PLACE . '/' . $database_backup_file . '.gz';

    if (!file_exists($gz_filepath)) {
        error_log('Check compressed file failed: File does not exist - ' . $gz_filepath);
        wp_send_json(['status' => 'error', 'message' => 'Compressed file does not exist']);
    }
    if (!is_readable($gz_filepath)) {
        error_log('Check compressed file failed: File is not readable - ' . $gz_filepath);
        wp_send_json(['status' => 'error', 'message' => 'Compressed file is not readable']);
    }
    if (filesize($gz_filepath) === 0) {
        error_log('Check compressed file failed: File is empty - ' . $gz_filepath);
        wp_send_json(['status' => 'error', 'message' => 'Compressed file is empty']);
    }

    $max_stability_checks = 5; // 15 segundos no total
    $stability_delay = 3; // 3 segundos por tentativa
    $initial_size = filesize($gz_filepath);
    $attempt = 0;
    while ($attempt < $max_stability_checks) {
        sleep($stability_delay);
        clearstatcache();
        $current_size = filesize($gz_filepath);
        if ($current_size === $initial_size && $current_size > 0) {
            //error_log('Compressed file is stable: ' . $gz_filepath . ' (size: ' . $current_size . ' bytes, attempts: ' . ($attempt + 1) . ')');
            wp_send_json(['status' => 'ok', 'message' => 'Backup Compressed file is ready']);
        }
        error_log('Compressed file still being written: ' . $gz_filepath . ' (attempt: ' . ($attempt + 1) . ', initial size: ' . $initial_size . ', current size: ' . $current_size . ')');
        $initial_size = $current_size;
        $attempt++;
    }

    error_log('Check compressed file failed: File not stable after ' . $max_stability_checks . ' attempts - ' . $gz_filepath);
    wp_send_json(['status' => 'error', 'message' => 'Compressed file is still being written']);
}
add_action('wp_ajax_database_backup_ajax_check_compressed_file', 'database_backup_ajax_check_compressed_file');
