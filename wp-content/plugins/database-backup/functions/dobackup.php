<?php

/**
 * @ Author: Bill Minozzi
 * @ Copyright: 2022 www.BillMinozzi.com
 * Created: 2023 - Jan 16 23 updated 15 jul 2025
 */
if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
}

if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
    wp_die('failed nonce! (1)');
}

if (!current_user_can('manage_options')) {
    die("notok");
}

if (function_exists('set_time_limit')) {
    @set_time_limit(15 * 60);
}
if (function_exists('ini_set')) {
    @ini_set('memory_limit', '128M');
}

$start_time = microtime(true);
$sql_filename = 'db_bup-' . strval(time()) . strval(rand(11111, 99999)) . '.sql';
$filepath = DATABASE_BACKUP_PLACE . '/' . $sql_filename;

/*
if (!database_backup_mysqldump($filepath)) {
    die("notok");
} else {
    die("ok");
}
*/

if (!database_backup_mysqldump($filepath)) {
    die("notok");
} else {
    // Return JSON with status and filename
    wp_send_json(['status' => 'ok', 'filename' => $sql_filename]);
}

function database_backup_mysqldump($sql_filename)
{
    $mysqldump_method = 'mysqldump';
    $host = explode(':', DB_HOST);
    $host = reset($host);

    // Path to the mysqldump executable
    $cmd = database_backup_get_mysqldump_command_path();
    if (!$cmd) {
        error_log('mysqldump command not found');
        return false;
    } else {
        $cmd = escapeshellarg($cmd);
    }

    // Simple insert
    $cmd .= ' --skip-extended-insert';
    // Don't create a new DB
    $cmd .= ' --no-create-db';
    // Allow lock-tables to be overridden
    if (!defined('WPDB_MYSQLDUMP_SINGLE_TRANSACTION') || WPDB_MYSQLDUMP_SINGLE_TRANSACTION !== false) {
        $cmd .= ' --single-transaction';
    }
    // Binary data is exported properly
    $cmd .= ' --hex-blob';
    // Username
    $cmd .= ' -u ' . escapeshellarg(DB_USER);
    // Password (don't pass if blank)
    $cmd .= ' -p' . escapeshellarg(DB_PASSWORD);
    // Host
    $cmd .= ' -h ' . escapeshellarg($host);
    // Output file
    $cmd .= ' -r ' . escapeshellarg($sql_filename);
    // Database
    $cmd .= ' ' . escapeshellarg(DB_NAME);

    // Verificar funções disponíveis
    $shell_functions = database_backup_check_shell_functions();
    $preferred_order = ['exec', 'popen', 'shell_exec'];

    foreach ($preferred_order as $func) {
        if ($shell_functions[$func]['can_use_mysqldump']) {
            if ($func === 'exec') {
                // Assíncrono com exec
                exec($cmd . ' > /dev/null 2>&1 &');
                return true;
            } elseif ($func === 'popen') {
                // Assíncrono com popen
                $handle = popen($cmd . ' > /dev/null 2>&1 &', 'w');
                if ($handle !== false) {
                    pclose($handle);
                    return true;
                } else {
                    error_log('popen failed to open process');
                    continue;
                }
            } elseif ($func === 'shell_exec') {
                // Síncrono com shell_exec
                try {
                    $stderr = shell_exec($cmd . ' 2>&1');
                    // Skip password warning
                    if (trim($stderr) === 'Warning: Using a password on the command line interface can be insecure.') {
                        $stderr = '';
                    }
                    if ($stderr) {
                        error_log('shell_exec error: ' . $stderr);
                        return false;
                    }
                    return true;
                } catch (Exception $e) {
                    error_log('shell_exec error: ' . $e->getMessage());
                    return false;
                }
            }
        }
    }

    // Nenhuma função viável
    error_log('No shell functions can execute mysqldump');
    return false;
}

function database_backup_get_mysqldump_command_path()
{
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
    foreach ($mysqldump_locations as $location) {
        if (is_executable($location)) {
            $mysqldump_command_path = $location;
        }
    }
    return $mysqldump_command_path;
}



/**
 * Verifica se as funções shell_exec, exec e popen estão habilitadas e podem executar mysqldump.
 *
 * @return array Array associativo com o status de cada função:
 *               [
 *                   'shell_exec' => ['available' => bool, 'can_use_mysqldump' => bool],
 *                   'exec' => ['available' => bool, 'can_use_mysqldump' => bool],
 *                   'popen' => ['available' => bool, 'can_use_mysqldump' => bool]
 *               ]
 */
function database_backup_check_shell_functions()
{
    $result = [
        'shell_exec' => ['available' => false, 'can_use_mysqldump' => false],
        'exec' => ['available' => false, 'can_use_mysqldump' => false],
        'popen' => ['available' => false, 'can_use_mysqldump' => false]
    ];

    // Verificar funções desabilitadas
    $disabled_functions = ini_get('disable_functions');
    $disabled_functions = $disabled_functions ? explode(',', $disabled_functions) : [];
    $disabled_functions = array_map('trim', $disabled_functions);

    // Verificar shell_exec
    if (function_exists('shell_exec') && !in_array('shell_exec', $disabled_functions)) {
        $result['shell_exec']['available'] = true;
    }

    // Verificar exec
    if (function_exists('exec') && !in_array('exec', $disabled_functions)) {
        $result['exec']['available'] = true;
    }

    // Verificar popen
    if (function_exists('popen') && !in_array('popen', $disabled_functions)) {
        $result['popen']['available'] = true;
    }

    // Localizar o caminho do mysqldump
    $mysqldump_path = database_backup_get_mysqldump_command_path();
    if (!$mysqldump_path) {
        error_log('mysqldump command not found on server');
        return $result;
    }

    // Testar cada função habilitada com mysqldump --version
    $test_command = escapeshellarg($mysqldump_path) . ' --version 2>&1';

    // Testar shell_exec
    if ($result['shell_exec']['available']) {
        try {
            $output = @shell_exec($test_command);
            if ($output && strpos($output, 'mysqldump') !== false) {
                $result['shell_exec']['can_use_mysqldump'] = true;
            } else {
                error_log('shell_exec failed to execute mysqldump --version: ' . $output);
            }
        } catch (Exception $e) {
            error_log('shell_exec test error: ' . $e->getMessage());
        }
    }

    // Testar exec
    if ($result['exec']['available']) {
        try {
            $output = [];
            $return_var = 0;
            @exec($test_command, $output, $return_var);
            if ($return_var === 0 && !empty($output) && strpos(implode('', $output), 'mysqldump') !== false) {
                $result['exec']['can_use_mysqldump'] = true;
            } else {
                error_log('exec failed to execute mysqldump --version: ' . implode(', ', $output));
            }
        } catch (Exception $e) {
            error_log('exec test error: ' . $e->getMessage());
        }
    }

    // Testar popen
    if ($result['popen']['available']) {
        try {
            $handle = @popen($test_command, 'r');
            if ($handle !== false) {
                $output = fread($handle, 512);
                pclose($handle);
                if ($output && strpos($output, 'mysqldump') !== false) {
                    $result['popen']['can_use_mysqldump'] = true;
                } else {
                    error_log('popen failed to execute mysqldump --version: ' . $output);
                }
            } else {
                error_log('popen failed to open process for mysqldump --version');
            }
        } catch (Exception $e) {
            error_log('popen test error: ' . $e->getMessage());
        }
    }

    return $result;
}
