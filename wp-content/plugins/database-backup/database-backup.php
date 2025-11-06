<?php
/*
Plugin Name: Database Backup
Description: Smart Database Backup and check tables Made Simple. 
Version: 2.55
Text Domain: database-backup
Author: Bill Minozzi
Author URI: http://billminozzi.com
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
*/
// Make sure the file is not directly accessible.
if (!defined('ABSPATH'))
    exit; // Exit if accessed directly
/*
error_reporting(E_ALL);
ini_set('display_errors', 1);
*/



/*
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p><strong>Database-Backup</strong> require PHP 8.0 or bigger.</p></div>';
    });
    return;
}
*/
$database_backup_plugin_data = get_file_data(
    __FILE__,
    ["Version" => "Version"],
    false
);
$database_backup_plugin_version = $database_backup_plugin_data["Version"];
define("DATABASE_BACKUP_VERSION", $database_backup_plugin_version);
define("DATABASE_BACKUP_URL", plugin_dir_url(__FILE__));
define("DATABASE_BACKUP_PATH", plugin_dir_path(__FILE__));
define("DATABASE_BACKUP_IMAGES", plugin_dir_url(__FILE__) . "assets/images");
$database_backup_today = date("Y/m/d");
$database_backup_is_admin = database_backup_check_wordpress_logged_in_cookie();
$database_backup_auto_updates = trim(
    sanitize_text_field(get_option("database_backup_update", ""))
);
$database_backup_settings = trim(
    sanitize_text_field(get_option("database_backup_settings", "no"))
);
$database_backup_last_cron = trim(
    sanitize_text_field(get_option("database_backup_last_cron", ""))
);
$database_backup_age = trim(
    sanitize_text_field(get_option("database_backup_age", "0"))
);
$database_backup_compression = trim(sanitize_text_field(get_option('database_backup_compression', 'no')));
$database_backup_place = wp_upload_dir();
if (gettype($database_backup_place) == "array") {
    //$database_backup_place['basedir'];
    define(
        "DATABASE_BACKUP_PLACE",
        trailingslashit($database_backup_place["basedir"]) .
            "database-backups-place"
    );
} else {
    $pos = strpos(DATABASE_BACKUP_PATH, "/plugins/database-backup/");
    $tmp = substr(DATABASE_BACKUP_PATH, 0, $pos);
    define("DATABASE_BACKUP_PLACE", $tmp . "/uploads/database-backups-place");
}
add_action("admin_menu", "database_backup_init", 1000);
add_action("admin_enqueue_scripts", "database_backup_enqueue", 1000);
function database_backup_init()
{
    global $database_backup_is_admin;
    if ($database_backup_is_admin) {
        add_management_page(
            "Data Base Backup",
            "Database Backup",
            "manage_options",
            "database_backup_admin_page", // slug
            "database_backup_admin_page"
        );
    }
}
function database_backup_enqueue()
{
    wp_enqueue_script("jquery");
    wp_enqueue_script("jquery-ui-core");
    wp_enqueue_style(
        "database-backup",
        DATABASE_BACKUP_URL . "assets/css/database_backup_styles.css"
    );
    wp_enqueue_style(
        "database-backup-toast",
        DATABASE_BACKUP_URL . "assets/css/jquery.toast.css"
    );
    wp_enqueue_style(
        "database-backup-pointer",
        DATABASE_BACKUP_URL . "assets/css/bill-wp-pointer.css"
    );
    wp_register_script(
        "database-backup-js",
        DATABASE_BACKUP_URL . "assets/js/database-backup.js",
        false
    );
    wp_enqueue_script("database-backup-js");
    wp_register_script(
        "database-backup-js-toast",
        DATABASE_BACKUP_URL . "assets/js/jquery.toast.js",
        false
    );
    wp_enqueue_script("database-backup-js-toast");
    $database_backup_jqueryurl = DATABASE_BACKUP_URL . 'assets/css/jquery-ui.css';
    wp_register_style('bill-jquery-ui', $database_backup_jqueryurl, array(), '1.12.1', 'all');
    wp_enqueue_style('bill-jquery-ui');
    wp_enqueue_script('jquery-ui-accordion');
    wp_enqueue_style('jquery-ui-theme', 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');
}
function database_backup_admin_page()
{
    require_once DATABASE_BACKUP_PATH . "/dashboard/dashboard_container.php";
}
function database_backup_settings_link($links)
{
    $settings_link =
        '<a href="admin.php?page=database_backup_admin_page">Settings</a>';
    array_unshift($links, $settings_link);
    return $links;
}
$plugin = plugin_basename(__FILE__);
add_filter("plugin_action_links_$plugin", "database_backup_settings_link");
if (!function_exists("wp_get_current_user")) {
    require_once ABSPATH . "wp-includes/pluggable.php";
}
if ($database_backup_is_admin) {
    $path = DATABASE_BACKUP_PATH . "/functions/zipfile.php";
    require_once $path;
    // add_action("wp_head", "database_backup_ajaxurl");

    /*
    function database_backup_ajaxurl()
    {
        echo '<script type="text/javascript">
           var ajaxurl = "' .
            esc_url(admin_url("admin-ajax.php")) .
            '";
         </script>';
    }
    */


    function database_backup_enqueue_scripts()
    {
        wp_enqueue_script('database-backup', DATABASE_BACKUP_URL . 'assets/js/database-backup.js', ['jquery'], '6.8.2', true);
        wp_localize_script('database-backup', 'backupSettings', [
            'nonce' => wp_create_nonce('backupdatabase_manage'),
            'ajaxurl' => admin_url('admin-ajax.php')
        ]);
    }

    add_action('admin_enqueue_scripts', 'database_backup_enqueue_scripts');
    /*
    add_action(
        "wp_ajax_database_backup_ajax_zipfile",
        "database_backup_ajax_zipfile"
    );
    */
    add_action(
        "wp_ajax_database_backup_ajax_download",
        "database_backup_ajax_download"
    );
    add_action(
        "wp_ajax_database_backup_ajax_delete",
        "database_backup_ajax_delete"
    );
    /*
    add_action(
        "wp_ajax_database_backup_ajax_create",
        "database_backup_ajax_create"
    );
    */
    add_action(
        "wp_ajax_database_backup_ajax_copy",
        "database_backup_ajax_copy"
    );
    add_action(
        "wp_ajax_database_backup_ajax_check_file",
        "database_backup_ajax_check_file"
    );
    // Register the AJAX handler
    add_action(
        'wp_ajax_database_backup_ajax_compress',
        'database_backup_ajax_compress'
    );
}

function database_backup_register_ajax_hooks()
{
    add_action(
        "wp_ajax_nopriv_database_backup_ajax_check_file", // Hook para não logados
        "database_backup_ajax_check_file"
    );
    add_action(
        'wp_ajax_nopriv_database_backup_ajax_compress', // Hook para não logados
        'database_backup_ajax_compress'
    );
}
add_action('init', 'database_backup_register_ajax_hooks');


/**
 * AJAX HANDLER #1: COMPRESSÃO MANUAL (INCONDICIONAL).
 * Responde ao clique do usuário na tabela de backups.
 */
/**
 * AJAX HANDLER #1: Manual (Unconditional) Compression.
 * Triggered by user click. Does NOT delete the original file.
 */
function database_backup_ajax_zipfile()
{
    // Perform security checks
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        wp_send_json_error(['message' => 'Invalid nonce']);
    }
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized']);
    }

    $file_to_compress = isset($_POST['database_backup_file']) ? sanitize_file_name($_POST['database_backup_file']) : '';

    // Call the engine, passing 'false' to keep the original file.
    $result = database_backup_core_compress_backup_file($file_to_compress, false);

    if ($result['success']) {
        wp_send_json_success([
            'compressed' => true,
            'message'    => 'File compressed successfully! The original was kept as requested.'
        ]);
    } else {
        wp_send_json_error(['message' => $result['message'] ?? 'Manual compression failed.']);
    }
}
add_action('wp_ajax_database_backup_ajax_zipfile', 'database_backup_ajax_zipfile');

/**
 * O MOTOR DA COMPRESSÃO.
 * Recebe um nome de arquivo, comprime-o e deleta o original.
 * Retorna true em sucesso, false em falha. Não lida com AJAX.
 *
 * @param string $filename O nome do arquivo a ser comprimido.
 * @return bool
 */
function database_backup_core_compress_backup_file(string $filename, bool $delete_original = true): array
{
    // Set execution time and memory limits
    ini_set('max_execution_time', 600);
    ini_set('memory_limit', '256M');

    if (empty($filename)) {
        return ['success' => false, 'message' => 'Core Compress Failed: Filename cannot be empty.'];
    }

    $filepath = DATABASE_BACKUP_PLACE . '/' . $filename;

    // Validate source file
    if (!file_exists($filepath) || !is_readable($filepath) || filesize($filepath) === 0) {
        return ['success' => false, 'message' => 'Core Compress Failed: Source file is invalid - ' . $filepath];
    }

    // Call the compression function
    $gz_filepath = database_backup_gzcompressfile($filepath, 6);
    if ($gz_filepath === false) {
        return ['success' => false, 'message' => 'Core Compress Failed: gzcompressfile function returned false for - ' . $filepath];
    }

    // Verify the compressed file
    if (!file_exists($gz_filepath) || filesize($gz_filepath) === 0) {
        return ['success' => false, 'message' => 'Core Compress Failed: Compressed file is invalid or empty - ' . $gz_filepath];
    }

    // --- CRITICAL CHANGE IS HERE ---
    // The deletion status is now tracked and reported.
    $original_deleted = null; // null = not attempted
    if ($delete_original) {
        if (unlink($filepath)) {
            $original_deleted = true; // Deletion was successful
        } else {
            $original_deleted = false; // Deletion was attempted but FAILED
            error_log('Core Compress Warning: Failed to delete original .sql file. Check permissions for: ' . $filepath);
        }
    }

    return [
        'success'            => true, // The main goal (compression) succeeded.
        'deleted_original'   => $original_deleted
    ];
}

function database_backup_ajax_download()
{
    // Verificar permissões (somente administradores)
    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to access this page.');
    }
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        wp_send_json_error(array('message' => 'Invalid nonce'));
        wp_die();
    }
    $path = DATABASE_BACKUP_PATH . "/functions/download.php";
    require_once $path;
}
function database_backup_ajax_copy()
{
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        wp_send_json_error(array(
            'message' => 'Failed nonce! (2).'
        ));
    }
    if (!current_user_can('manage_options')) {
        error_log('Permission denied for user ID: ' . get_current_user_id());
        // wp_die('You do not have permission to access this page.');
        wp_send_json_error(array(
            'message' => 'You do not have permission to access this page.'
        ));
    }
    $path = DATABASE_BACKUP_PATH . "/functions/docopy.php";
    require_once $path;
}
function database_backup_ajax_delete()
{
    if (!isset($_POST["_wpnonce"]) || !wp_verify_nonce(sanitize_text_field($_POST["_wpnonce"]), 'backupdatabase_manage')) {
        error_log('Nonce verification failed: ' . ($_POST["_wpnonce"] ?? 'not set'));
        //wp_die($_POST["_wpnonce"]);
        // wp_die('failed nonce! (2)');
        wp_send_json_error(array(
            'message' => 'Failed nonce! (2).'
        ));
    }
    if (!current_user_can('manage_options')) {
        error_log('Permission denied for user ID: ' . get_current_user_id());
        // wp_die('You do not have permission to access this page.');
        wp_send_json_error(array(
            'message' => 'You do not have permission to access this page.'
        ));
    }
    $original_file = $_POST["database_backup_file"];
    $file = database_backup_fix_sanitized_file_name($original_file);
    $filepath = DATABASE_BACKUP_PLACE . '/' . $file;
    $filepath = DATABASE_BACKUP_PLACE . "/" . $file;
    //error_log('Requested file: ' . $file);
    // error_log('Full path: ' . $filepath);
    if (strpos($filepath, '/database-backups-place/') === false) {
        error_log('Invalid path detected.');
        // wp_die('Wrong Place!');
        wp_send_json_error(array(
            'message' => 'Wrong Place!'
        ));
    }
    $extensao = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $extensoes_permitidas = ['sql', 'gz'];
    //error_log('Extension: ' . $extensao);
    if (!in_array($extensao, $extensoes_permitidas)) {
        error_log('Extension not permitted.');
        //wp_die('Wrong File!');
        wp_send_json_error(array(
            'message' => 'Wrong File!'
        ));
    }
    if (!file_exists($filepath)) {
        error_log('File does not exist: ' . $filepath);
        // wp_die();
        wp_send_json_error(array(
            'message' => 'File does not exist.'
        ));
    }
    if (!is_writable($filepath)) {
        error_log('File is not writable: ' . $filepath);
    }
    if (unlink($filepath)) {
        //error_log('File successfully deleted: ' . $filepath);
        //wp_die('ok');

        wp_send_json_success(array(
            'message'  => 'File removed!'
        ));
    } else {
        error_log('Failed to delete file: ' . $filepath);
        // wp_die('Fail to delete');
        wp_send_json_error(array(
            'message' => 'Fail to delete'
        ));
    }
    wp_send_json_error(array(
        'message' => 'Unknow Error (9)'
    ));
}
function database_backup_fix_sanitized_file_name($original)
{
    $sanitized = sanitize_file_name($original);
    //error_log("Original: $original");
    //error_log("Sanitized: $sanitized");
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
/////////// Pointers ////////////////
register_activation_hook(__FILE__, "database_backup_activated");
function database_backup_activated()
{
    $r = update_option("database_backup_was_activated", "1");
    if (!$r) {
        add_option("database_backup_was_activated", "1");
    }
    $pointers = get_user_meta(
        get_current_user_id(),
        "dismissed_wp_pointers",
        true
    );
    $pointers = ""; // str_replace( 'plugins', '', $pointers );
    update_user_meta(get_current_user_id(), "dismissed_wp_pointers", $pointers);
}
function database_backup_dismissible_notice()
{
    $r = update_option("database_backup_dismiss", false);
    if (!$r) {
        $r = add_option("database_backup_dismiss", false);
        wp_die(false);
    }
    wp_die(true);
}
add_action(
    "wp_ajax_database_backup_dismissible_notice",
    "database_backup_dismissible_notice"
);
if ($database_backup_is_admin) {
    require_once(DATABASE_BACKUP_PATH . 'functions/function_sysinfo.php');
    if (get_option("database_backup_was_activated", "0") == "1") {
        add_action(
            "admin_enqueue_scripts",
            "database_backup_adm_enqueue_scripts2"
        );
    }
}
function database_backup_adm_enqueue_scripts2()
{
    global $database_backup_bill_current_screen;
    // wp_enqueue_style( 'wp-pointer' );
    wp_enqueue_script("wp-pointer");
    require_once ABSPATH . "wp-admin/includes/screen.php";
    $myscreen = get_current_screen();
    $database_backup_bill_current_screen = $myscreen->id;
    $dismissed_string = get_user_meta(
        get_current_user_id(),
        "dismissed_wp_pointers",
        true
    );
    if (!empty($dismissed_string)) {
        $r = update_option("database_backup_was_activated", "0");
        if (!$r) {
            add_option("database_backup_was_activated", "0");
        }
        return;
    }
    add_action(
        "admin_print_footer_scripts",
        "database_backup_admin_print_footer_scripts"
    );
}
function database_backup_admin_print_footer_scripts()
{
    global $database_backup_bill_current_screen;
    $pointer_content = esc_attr__(
        "Open Database Backup Plugin Here!",
        "database-backup"
    );
    $pointer_content2 = esc_attr__(
        "Just Click Over Tools => Database Backup.",
        "database-backup"
    );
?>
    <script type="text/javascript">
        //<![CDATA[
        // setTimeout( function() { this_pointer.pointer( 'close' ); }, 400 );
        jQuery(document).ready(function($) {
            console.log('entrou');
            jQuery('.dashicons-admin-tools').pointer({
                content: '<?php echo "<h3>" .
                                esc_attr($pointer_content) .
                                "</h3>" .
                                '<div id="bill-pointer-body">' .
                                esc_attr($pointer_content2) .
                                "</div>"; ?>',
                position: {
                    edge: 'left',
                    align: 'right'
                },
                close: function() {
                    // Once the close button is hit
                    jQuery.post(ajaxurl, {
                        pointer: '<?php echo esc_attr(
                                        $database_backup_bill_current_screen
                                    ); ?>',
                        action: 'dismiss-wp-pointer'
                    });
                }
            }).pointer('open');
            jQuery('.wp-pointer').css("margin-left", "100px");
            jQuery('#wp-pointer-0').css("padding", "10px");
        });
        //]]>
    </script>
<?php
}
//
if ($database_backup_is_admin) {
    if (get_option("database_backup_was_activated", "0") == "1") {
        add_action(
            "admin_enqueue_scripts",
            "database_backup_adm_enqueue_scripts2"
        );
    }
}
/*
function database_backup_load_upsell()
{
    wp_enqueue_style(
        "database-restore2",
        DATABASE_BACKUP_URL . "includes/more/more2.css"
    );
    wp_register_script(
        "database-restore2-js",
        DATABASE_BACKUP_URL . "includes/more/more2.js",
        ["jquery"]
    );
    wp_enqueue_script("database-restore2-js");
    wp_localize_script("database-restore2-js", "database", [
        "url" => admin_url("admin-ajax.php"),
    ]);
}
add_action("admin_enqueue_scripts", "database_backup_load_upsell", 1000);
*/
function database_backup_do_ajax()
{
    global $database_backup_is_admin;
    if (!function_exists("wp_get_current_user")) {
        require_once ABSPATH . "wp-includes/pluggable.php";
    }
    if ($database_backup_is_admin) {
        // add_action('admin_enqueue_scripts', 'database_backup_classic_load_upsell');
        add_action(
            "wp_ajax_database_backup_install_plugin2",
            "database_backup_install_plugin2"
        );
        add_action(
            "wp_ajax_nopriv_database_backup_install_plugin2",
            "database_backup_install_plugin2"
        );
    }
}
add_action("init", "database_backup_do_ajax", 1000);
function database_backup_install_plugin2()
{
    if (isset($_POST["slug"])) {
        $slug = sanitize_text_field($_POST["slug"]);
    } else {
        echo "Fail error (-5)";
        wp_die();
    }
    if (isset($_POST["nonce"])) {
        $nonce = sanitize_text_field($_POST["nonce"]);
        if (!wp_verify_nonce($nonce, "database_backup_install_plugin2")) {
        }
    } else {
        wp_die("nonce not set");
    }
    if (
        $slug != "database-backup" &&
        $slug != "bigdump-restore" &&
        $slug != "easy-update-urls" &&
        $slug != "s3cloud" &&
        $slug != "toolsfors3" &&
        $slug != "antihacker" &&
        $slug != "toolstruthsocial" &&
        $slug != "stopbadbots" &&
        $slug != "wptools" &&
        $slug != "recaptcha-for-all" &&
        $slug != "wp-memory"
    ) {
        wp_die("wrong slug");
    }
    $plugin["source"] = "repo"; // $_GET['plugin_source']; // Plugin source.
    require_once ABSPATH . "wp-admin/includes/plugin-install.php"; // Need for plugins_api.
    require_once ABSPATH . "wp-admin/includes/class-wp-upgrader.php"; // Need for upgrade classes.
    // get plugin information
    $api = plugins_api("plugin_information", [
        "slug" => $slug,
        "fields" => ["sections" => false],
    ]);
    if (is_wp_error($api)) {
        echo "Fail error (-1)";
        wp_die();
        // proceed
    } else {
        // Set plugin source to WordPress API link if available.
        if (isset($api->download_link)) {
            $plugin["source"] = $api->download_link;
            $source = $api->download_link;
        } else {
            echo "Fail error (-2)";
            wp_die();
        }
        $nonce = "install-plugin_" . $api->slug;
        $plugin = $slug;
        // verbose...
        //    $upgrader = new Plugin_Upgrader($skin = new Plugin_Installer_Skin(compact('type', 'title', 'url', 'nonce', 'plugin', 'api')));
        class database_backup_QuietSkin extends \WP_Upgrader_Skin
        {
            public function feedback($string, ...$args)
            {
                /* no output */
            }
            public function header()
            {
                /* no output */
            }
            public function footer()
            {
                /* no output */
            }
        }
        $skin = new database_backup_QuietSkin(["api" => $api]);
        $upgrader = new Plugin_Upgrader($skin);
        // var_dump($upgrader);
        try {
            $upgrader->install($source);
            //	get all plugins
            $all_plugins = get_plugins();
            // scan existing plugins
            foreach ($all_plugins as $key => $value) {
                // get full path to plugin MAIN file
                // folder and filename
                $plugin_file = $key;
                $slash_position = strpos($plugin_file, "/");
                $folder = substr($plugin_file, 0, $slash_position);
                // match FOLDER against SLUG
                // if matched then ACTIVATE it
                //if ($slug == $folder) {
                // } // if matched
            }
        } catch (Exception $e) {
            echo "Fail error (-4)";
            wp_die();
        }
    } // activation
    wp_die("OK");
}
///////////////// cron //////////////////
function database_backup_daily_task()
{
    global $database_backup_last_cron;
    global $database_backup_settings;
    global $database_backup_age;
    $today = date("Y-m-d");
    if ($database_backup_age > 0) {
        $database_backup_last_cron_del = trim(
            sanitize_text_field(get_option("database_backup_last_cron_del", ""))
        );
        if (strtotime($database_backup_last_cron_del) != $today) {
            $files = scandir(DATABASE_BACKUP_PLACE . "/");
            foreach ($files as $file) {
                $file = trim($file);
                if ($file == "." or $file == ".." or $file == "index.php") {
                    continue;
                }
                $filename = DATABASE_BACKUP_PLACE . "/" . $file;
                $filedata = filemtime($filename);
                $datediff = time() - $filedata;
                $daysdiff = round($datediff / (60 * 60 * 24));
                if ($daysdiff >= $database_backup_age) {
                    wp_delete_file($filename);
                }
                if (!update_option("database_backup_last_cron_del", $today)) {
                    add_option("database_backup_last_cron_del", $today);
                }
            }
        }
    }
    if (
        $database_backup_settings == "daily" and
        strtotime($database_backup_last_cron) + 1 * 3600 * 24 >
        strtotime(date("Y/m/d"))
    ) {
        return;
    }
    if (
        $database_backup_settings == "weekly" and
        strtotime($database_backup_last_cron) + 7 * 3600 * 24 >
        strtotime(date("Y/m/d"))
    ) {
        return;
    }
    // Backup Made today?
    $files = scandir(DATABASE_BACKUP_PLACE . "/");
    foreach ($files as $file) {
        $file = trim($file);
        if ($file == "." or $file == ".." or $file == "index.php") {
            continue;
        }
        $filename = DATABASE_BACKUP_PLACE . "/" . $file;
        $filetime = date("Y-m-d", filemtime($filename)); // get the file's modification time in the same format
        if ($today == $filetime) {
            // echo 'The file was created today';
            return;
        }
    }
    if (!update_option("database_backup_last_cron", $today)) {
        add_option("database_backup_last_cron", $today);
    }
    require_once DATABASE_BACKUP_PATH . "functions/dobackup_cron.php";
}
if ($database_backup_settings != "no") {
    add_action("wp", "database_backup_daily_task", 99);
}
//This will make sure your function runs once every day, every time WordPress is loaded.
function database_backup_schedule_daily_task()
{
    if (!wp_next_scheduled("database_backup_daily_task")) {
        wp_schedule_event(time(), "daily", "database_backup_daily_task");
    }
}
// This code will check if the database_backup_daily_task function is scheduled, and if it's not, it will schedule it to run daily using the wp_schedule_event function.
if ($database_backup_settings != "no") {
    add_action("wp", "database_backup_schedule_daily_task");
}
//////////////////   end cron /////////////////////
function database_backup_check_wordpress_logged_in_cookie()
{
    // Percorre todos os cookies definidos
    foreach ($_COOKIE as $key => $value) {
        // Verifica se algum cookie começa com 'wordpress_logged_in_'
        if (strpos($key, 'wordpress_logged_in_') === 0) {
            // Cookie encontrado
            return true;
        }
    }
    // Cookie não encontrado
    return false;
}
function database_backup_localization_init()
{
    $path = DATABASE_BACKUP_PATH . 'language/';
    $locale = apply_filters('plugin_locale', determine_locale(), 'database-backup');
    // Full path of the specific translation file (e.g., es_AR.mo)
    $specific_translation_path = $path . "database-backup-$locale.mo";
    $specific_translation_loaded = false;
    // Check if the specific translation file exists and try to load it
    if (file_exists($specific_translation_path)) {
        $specific_translation_loaded = load_textdomain('database-backup', $specific_translation_path);
    }
    // List of languages that should have a fallback to a specific locale
    $fallback_locales = [
        'de' => 'de_DE',  // German
        'fr' => 'fr_FR',  // French
        'it' => 'it_IT',  // Italian
        'es' => 'es_ES',  // Spanish
        'pt' => 'pt_BR',  // Portuguese (fallback to Brazil)
        'nl' => 'nl_NL'   // Dutch (fallback to Netherlands)
    ];
    // If the specific translation was not loaded, try to fallback to the generic version
    if (!$specific_translation_loaded) {
        $language = explode('_', $locale)[0];  // Get only the language code, ignoring the country (e.g., es from es_AR)
        if (array_key_exists($language, $fallback_locales)) {
            // Full path of the generic fallback translation file (e.g., es_ES.mo)
            $fallback_translation_path = $path . "database-backup-{$fallback_locales[$language]}.mo";
            // Check if the fallback generic file exists and try to load it
            if (file_exists($fallback_translation_path)) {
                load_textdomain('database-backup', $fallback_translation_path);
            }
        }
    }
    // Load the plugin
    load_plugin_textdomain('database-backup', false, plugin_basename(DATABASE_BACKUP_PATH) . '/language/');
}
if ($database_backup_is_admin) {
    add_action('plugins_loaded', 'database_backup_localization_init');
}
// ------------------
function database_backup_new_more_plugins()
{
    $plugin = new database_backup_Bill_show_more_plugins();
    $plugin->bill_show_plugins();
}
function database_backup_bill_more()
{
    global $database_backup_is_admin;
    //if (function_exists('is_admin') && function_exists('current_user_can')) {
    if ($database_backup_is_admin and current_user_can("manage_options")) {
        $declared_classes = get_declared_classes();
        foreach ($declared_classes as $class_name) {
            if (strpos($class_name, "Bill_show_more_plugins") !== false) {
                //return;
            }
        }
        require_once dirname(__FILE__) . "/includes/more-tools/class_bill_more.php";
    }
    // }
}
add_action("init", "database_backup_bill_more", 5);
// -------------------------------------
function database_backup_load_chat()
{
    if (function_exists('is_admin') && function_exists('current_user_can')) {
        if (is_admin() and current_user_can("manage_options")) {
            if (!class_exists('wpmemory_BillChat\ChatPlugin')) {
                require_once dirname(__FILE__) . "/includes/chat/class_bill_chat.php";
            }
        }
    }
}
add_action('wp_loaded', 'database_backup_load_chat');
function database_backup_bill_hooking_diagnose()
{
    global $database_backup_is_admin;
    // if (function_exists('is_admin') && function_exists('current_user_can')) {
    if ($database_backup_is_admin and current_user_can("manage_options")) {
        $declared_classes = get_declared_classes();
        foreach ($declared_classes as $class_name) {
            if (strpos($class_name, "Bill_Diagnose") !== false) {
                return;
            }
        }
        $plugin_slug = 'real-estate-right-now';
        $plugin_text_domain = $plugin_slug;
        $notification_url = "https://wpmemory.com/fix-low-memory-limit/";
        $notification_url2 =
            "https://wptoolsplugin.com/site-language-error-can-crash-your-site/";
        require_once dirname(__FILE__) . "/includes/diagnose/class_bill_diagnose.php";
    }
    // } 
}
add_action("init", "database_backup_bill_hooking_diagnose", 10);
//
//
function database_backup_bill_hooking_catch_errors()
{
    global $database_backup_plugin_slug;
    global $database_backup_is_admin;
    if (!function_exists("bill_check_install_mu_plugin")) {
        require_once dirname(__FILE__) . "/includes/catch-errors/bill_install_catch_errors.php";
    }
    $declared_classes = get_declared_classes();
    foreach ($declared_classes as $class_name) {
        if (strpos($class_name, "bill_catch_errors") !== false) {
            return;
        }
    }
    $wpmemory_plugin_slug = 'wp-memory';
    require_once dirname(__FILE__) . "/includes/catch-errors/class_bill_catch_errors.php";
}
add_action("init", "database_backup_bill_hooking_catch_errors", 15);
function database_backups_bill_hooking_catch_bots()
{
    global $database_backup_plugin_slug;
    global $database_backup_is_admin;
    $declared_classes = get_declared_classes();
    foreach ($declared_classes as $class_name) {
        if (strpos($class_name, "Bill_Catch_Bots") !== false) {
            return;
        }
    }
    require_once dirname(__FILE__) . "/includes/catch-bots/class_bill_catch_bots.php";
}
add_action("init", "database_backups_bill_hooking_catch_bots", 15);
// ------------------------
// DEBUG...
function check_and_run_database_backup_task()
{
    $transient_name = 'database_backup_daily_task_lock3'; // Nome único para o seu transiente
    $transient_value = 'running'; // Valor que o transiente terá
    $expiration_time = 5 * MINUTE_IN_SECONDS; // 5 minutos de expiração
    if (false === get_transient($transient_name)) {
        set_transient($transient_name, $transient_value, $expiration_time);
        require_once DATABASE_BACKUP_PATH . "functions/dobackup_cron.php";
    }
}
//add_action('init', 'check_and_run_database_backup_task');
$database_backup_pending_backup = get_transient('database_backup_cron_pending');
if ($database_backup_pending_backup) {
    /*
                // Set transient with filename and creation time (2-day expiration)
                set_transient('database_backup_cron_pending', [
                    'filename' => $sql_filename,
                    'created_at' => time()
                ], 2 * DAY_IN_SECONDS);
    */
    if ($database_backup_compression !== 'yes') {
        // die(var_dump(__LINE__));
        return;
    }
    require_once DATABASE_BACKUP_PATH . "functions/docompress_cron.php";
}
