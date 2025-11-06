<?php

/**
 * @ Author: Bill Minozzi
 * @ Copyright: 2022 www.BillMinozzi.com
 * Created: 2023 - Jan 16 23
 * 
 */
if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
}
if (!current_user_can('administrator')) {
    wp_die('You do not have sufficient permissions to access this page.');
}
if (headers_sent($file, $line)) {
    error_log("Headers already sent in $file on line $line");
    die("Cannot send file, headers already sent.");
}
function database_backup_fix_sanitized_file_name2($original)
{
    $sanitized = sanitize_file_name($original);

    // error_log("Original: $original");
    // error_log("Sanitized: $sanitized");

    // Verifica se o sanitizado tem apenas um "_" antes da extensão
    $original_parts = pathinfo($original);
    $sanitized_parts = pathinfo($sanitized);

    $orig_name = $original_parts['filename'];
    $orig_ext = $original_parts['extension'];

    $san_name = $sanitized_parts['filename'];
    $san_ext = $sanitized_parts['extension'];

    // Se os nomes forem iguais e as extensões também, usamos o original
    if ($orig_name === $san_name && $orig_ext === $san_ext) {
        return $original;
    }

    // Caso especial: o WordPress às vezes transforma `.sql.gz` em `.sql_.gz`
    // Vamos detectar isso especificamente
    if ($sanitized === preg_replace('/\.gz$/', '_.gz', $original)) {
        return $original; // Confiança de que é só um sublinhado inofensivo
    }

    // Caso contrário, usa o sanitizado mesmo
    return $sanitized;
}

ini_set('max_execution_time', 300);
@ini_set('memory_limit', '128M');
if (function_exists('set_time_limit')) @set_time_limit(900);
if (ob_get_level()) @ob_end_clean(); // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged --Twice - see HS#6673 - someone at least needed it
$database_backup_file = '';
if (isset($_POST['database_backup_file'])) {


    //$database_backup_file =  sanitize_text_field($_POST['database_backup_file']);
    //$database_backup_file = sanitize_file_name($database_backup_file);

    $original_file = $_POST["database_backup_file"];
    $database_backup_file = database_backup_fix_sanitized_file_name2($original_file);


    if (strpos($database_backup_file, '..') !== false) {
        die("Invalid file name. Path traversal attempt detected.");
    }
}
$filepath = DATABASE_BACKUP_PLACE . "/" . $database_backup_file;
//error_log($filepath);

if (!file_exists($filepath))
    die("File doesn't exist");
try {
    if (headers_sent()) {
        ob_end_flush();
        die("File: " . __FILE__ . " Line: " . __LINE__ .  " Cannot dispatch file, headers already sent.");
    }
    $filename = $database_backup_file;
    $filesize = filesize($filepath);
    // Send header.
    if (headers_sent()) {
        //ob_end_flush();
        die("File: " . __FILE__ . " Line: " . __LINE__ .  " Cannot dispatch file, headers already sent.");
    }
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream'); // http://stackoverflow.com/a/20509354
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-length: ' . $filesize);
    if (ob_get_contents()) ob_end_clean();
    $handle = fopen($filepath, 'rb'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
    if (false === $handle) {
        wp_die('-1');
    }
    // Loop through the file and send it 1MB at a time.
    $buffer_size = 1024 * 1024;
    while (!feof($handle)) {
        $time_start_read = microtime(true);
        $buffer          = fread($handle, $buffer_size); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fread
        $duration_read   = microtime(true) - $time_start_read;
        $time_start_send = microtime(true);
        echo $buffer; // phpcs:ignore WordPress.XSS.EscapeOutput.OutputNotEscaped
        $duration_send = microtime(true) - $time_start_send;
    }
    if (fclose($handle)) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fclose
        //$log->add( 'File closed successfully.' );
    } else {
        //$log->add( 'Error closing file.' );
    }
    //$log->add( 'send_file() method complete. Ending with wp_die().' );
    exit;
    wp_die();
} catch (S3Exception $e) {
    echo esc_attr($e->getMessage()) . PHP_EOL;
    die('notok');
}
