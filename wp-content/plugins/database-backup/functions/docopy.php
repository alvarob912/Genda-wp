<?php

/**
 * @ Author: Bill Minozzi
 * @ Copyright: 2022 www.BillMinozzi.com
 * Created: 2023 - Jan 16 23
 * 
 */
// echo "Peak MB: ",memory_get_peak_usage(true)/1024/1024;
if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
}
if (function_exists('set_time_limit')) {
    @set_time_limit(15 * 60);
}
if (function_exists('ini_set')) {
    @ini_set('memory_limit', '256M');
}

$database_backup_file = '';

if (isset($_POST['database_backup_file'])) {
    $database_backup_file =  sanitize_text_field($_POST['database_backup_file']);
}

$filepath = DATABASE_BACKUP_PLACE . "/" . $database_backup_file;

// /home/database/public_html/wp-content/plugins/database-backup/backups/db_bup-167707283597064.sql.gz
if (!file_exists($filepath))
    // die("File doesn't exist: ". esc_attr($filepath));

    wp_send_json_error(array(
        'message' => "File doesn't exist: " . esc_attr($filepath)
    ));

//die($filepath);

//global $wpdb;
$dir = ABSPATH . '/bigdump-restore/';
try {
    if (!is_dir($dir))
        mkdir($dir);
} catch (Exception $e) {
    error_log($e->getMessage());
    // wp_die($e->getMessage());

    wp_send_json_error(array(
        'message' => "Fail: " . $e->getMessage()
    ));
}
if (!is_dir($dir)) {
    // add_action( 'admin_notices', 'bigdump_restore_admin_error' );
    die('Fail to Create Directory');
    wp_send_json_error(array(
        'message' => 'Fail to Create Directory'
    ));
}

try {
    fopen($dir . 'index.php', 'w');
} catch (Exception $e) {
    error_log($e->getMessage());
    wp_send_json_error(array(
        'message' => "Fail (2): " . $e->getMessage()
    ));
}

$source = $filepath;
$target = ABSPATH . '/bigdump-restore/' . $database_backup_file;
try {
    copy($source, $target);
} catch (Exception $e) {
    error_log($e->getMessage());
    //die('Error Copying file');
    // wp_die($e->getMessage());

    wp_send_json_error(array(
        'message' => "Fail (3): " . $e->getMessage()
    ));
}

if (file_exists($target)) {  // die('ok');
    wp_send_json_success(array(
        'message'  => 'File copied successfully!'
    ));
} else {
    wp_send_json_error(array(
        'message' => "Fail to Copy!"
    ));
}
