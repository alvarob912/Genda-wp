<?php

/**
 * @ Author: Bill Minozzi
 * @ Copyright: 2023// www.BillMinozzi.com
 * Created: 2023 - Apr 3
 * 
 */
if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
}
ob_start();
if (function_exists('set_time_limit')) {
    @set_time_limit(15 * 60);
}
if (function_exists('ini_set')) {
    @ini_set('memory_limit', '128M');
}
$sql_filename = 'db_bup-' . strval(time()) . strval(rand(11111, 99999)) . '.sql';
$filepath = DATABASE_BACKUP_PLACE . '/' . $sql_filename;
database_backup_mysqldump($filepath);
// debug...
/*
if ( ! database_backup_mysqldump( $filepath) ) 
   die("Fail to make cron backup");
else
   die("ok");
*/
// Set transient with filename and creation time (2-day expiration)
set_transient('database_backup_cron_pending', [
    'filename' => $sql_filename,
    'created_at' => time()
], 2 * DAY_IN_SECONDS);
$pending_backup = get_transient('database_backup_cron_pending');
//die(var_export($pending_backup));
//
ob_clean();
return;
////////////////// end ////////////////////
function database_backup_mysqldump($sql_filename)
{
    $database_backup_host = esc_attr(DB_HOST);
    $database_backup_name = esc_attr(DB_NAME);
    $database_backup_user = esc_attr(DB_USER);
    $database_backup_password = esc_attr(DB_PASSWORD);
    $database_backup_path = esc_attr(DATABASE_BACKUP_PLACE);
    // var_dump($database_backup_name);
    $mysqldump_method = 'mysqldump';
    $host = explode(':', $database_backup_host);
    $host = reset($host);
    $port = strpos($database_backup_host, ':') ? end(explode(':', $database_backup_host)) : '';
    // Path to the mysqldump executable.
    $cmd =  database_backup_get_mysqldump_command_path();
    if (!$cmd) {
        echo '<h3>Fail to get mysqldump command path on your server!</h3>';
        return;
    } else
        $cmd = escapeshellarg($cmd);
    // Simple insert - Bill 2023 
    $cmd .= ' --skip-extended-insert';
    // don't want to create a new DB.
    $cmd .= ' --no-create-db';
    // Allow lock-tables to be overridden.
    if (!defined('WPDB_MYSQLDUMP_SINGLE_TRANSACTION') || WPDB_MYSQLDUMP_SINGLE_TRANSACTION !== false) {
        $cmd .= ' --single-transaction';
    }
    // binary data is exported properly.
    $cmd .= ' --hex-blob';
    // Username.
    $cmd .= ' -u ' . escapeshellarg($database_backup_user);
    // Don't pass the password if it's blank.
    if ($database_backup_password) {
        $cmd .= ' -p' . escapeshellarg($database_backup_password);
    }
    // Set up the host.
    $cmd .= ' -h ' . escapeshellarg($host);
    // The file we're saving.
    $cmd .= ' -r ' . escapeshellarg($sql_filename);
    // The database.
    $cmd .= ' ' . escapeshellarg($database_backup_name);
    // Pipe STDERR to STDOUT.
    $cmd .= ' 2>&1';
    // Store any returned data if error.
    try {
        $stderr = shell_exec($cmd); // phpcs:ignore
    } catch (Exception $e) {
        error_log($e->getMessage());
        // wp_die($e->getMessage());
    }
    // Skip the new password warning that is output in mysql > 5.6.
    // if (trim($stderr) === 'Warning: Using a password on the command line interface can be insecure.') {
    //    $stderr = '';
    // }
    if (trim($stderr ?? '') === 'Warning: Using a password on the command line interface can be insecure.') {
        $stderr = '';
    }
    if ($stderr) {
        error_log($stderr);
        //echo '<h3>'.esc_attr($stderr).'<h3>';
        //echo 'For details, look your error log file.';
        //echo '<br>';
        return false;
    }
    return true;
}
function database_backup_get_mysqldump_command_path()
{
    // Array with possible mysqldump locations.
    $mysqldump_locations = array(
        '/usr/local/bin/mysqldump',
        '/usr/local/mysql/bin/mysqldump',
        '/usr/mysql/bin/mysqldump',
        '/usr/bin/mysqldump',
        '/opt/local/lib/mysql6/bin/mysqldump',
        '/opt/local/lib/mysql5/bin/mysqldump',
        '/opt/local/lib/mysql4/bin/mysqldump',
        '/xampp/mysql/bin/mysqldump',
        '/Program Files/xampp/mysql/bin/mysqldump',
        '/Program Files/MySQL/MySQL Server 6.0/bin/mysqldump',
        '/Program Files/MySQL/MySQL Server 5.5/bin/mysqldump',
        '/Program Files/MySQL/MySQL Server 5.4/bin/mysqldump',
        '/Program Files/MySQL/MySQL Server 5.1/bin/mysqldump',
        '/Program Files/MySQL/MySQL Server 5.0/bin/mysqldump',
        '/Program Files/MySQL/MySQL Server 4.1/bin/mysqldump',
    );
    $mysqldump_command_path = false;
    // Find the one which works.
    foreach ($mysqldump_locations as $location) {
        if (is_executable($location)) {
            $mysqldump_command_path =  $location;
        }
    }
    return $mysqldump_command_path;
}
