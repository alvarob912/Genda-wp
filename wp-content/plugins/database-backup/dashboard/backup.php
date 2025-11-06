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

if (!current_user_can('manage_options'))
    die("Sorry, you do not have permission to manage this.");

echo '<h2 class="title">Database Backup</h2>' . "\n";

if (!database_backup_is_shell_exec_available()) {

    echo '<div class="notice notice-error is-dismissible">';
    echo '<br /><b>';
    echo esc_attr_e('Please, ask to your hosting to enable PHP shell_exec.', 'database-backup');
    echo '<br /><br /></div>';
    echo '<br /><br />';
    return;
}

// die(DATABASE_BACKUP_PLACE);

if (!is_dir(DATABASE_BACKUP_PLACE))
    mkdir(esc_attr(DATABASE_BACKUP_PLACE));

if (!is_dir(DATABASE_BACKUP_PLACE)) {

    echo '<div class="notice notice-error is-dismissible">';
    echo '<br /><b>';
    echo esc_attr_e('Unable to create directory to save backups', 'database-backup');
    echo '<br /><br /></div>';
    echo '<br /><br />';
    return;
}

if (!is_file(DATABASE_BACKUP_PLACE . '/' . "index.php")) {

    fopen(esc_attr(DATABASE_BACKUP_PLACE) . '/' . "index.php", 'w');
}


echo '<big>';
echo '<div id="database-backup-help-run">';
esc_attr_e('Just click the button to create a new database backup now.', 'database-backup');
echo '</div>';
echo '</big>';
echo "<br><big>";
esc_attr_e("After click, please, wait a few seconds... and don't reload page neither click back or stop in your browser.", 'database-backup');

echo '</big><br>';
echo '<br>';
?>
<form style="display:none;">


    <?php

    $nonce = wp_create_nonce('backupdatabase_manage');
    ?>

    <input type="hidden" id="_wpnonce" name="_wpnonce" value="<?php echo esc_attr($nonce); ?>">

</form>

<div id="database-backup-spinner">
    <img id="database_backup_snake" src="<?php echo esc_attr(DATABASE_BACKUP_IMAGES); ?>/snake.gif" width="32">
</div>
<?php

echo '<input id="database-backup-run-backup" class="database-backup -submit button-primary"  type="submit" value="Create Now"> ';
// echo '<a id="database-backup-run-backup" href="#"> Download<a/>';

function database_backup_is_shell_exec_available()
{
    try {
        if (function_exists("shell_exec")) {
            $loadresult = @shell_exec('uptime');
            if (trim($loadresult) == NULL)
                return false;
            else
                return true;
        }
    } catch (Exception $e) {
        error_log('shell exec: ' . $e->getMessage());
        //echo 'Error Message: ' .$e->getMessage();
    }
    return false;
}
