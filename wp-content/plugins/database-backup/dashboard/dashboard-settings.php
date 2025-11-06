<?php

/**
 * @ Author: Bill Minozzi
 * @ Copyright: 2020 www.BillMinozzi.com
 * @ Modified time: 2025-07-15 07:00:00
 */
if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
}

echo '<div class="wrap-database-backup">' . "\n";
echo '<h2 class="title">Plugin database-backup Settings</h2>' . "\n";
echo '<p class="database-description">';


if (isset($_GET['page']) && $_GET['page'] == 'database_backup_admin_page') {
    if (isset($_POST['process']) && $_POST['process'] == 'database_backup_admin_page_settings') {

        $database_backup_updated = false;
        $nonce = sanitize_text_field($_POST['_wpnonce'] ?? '');

        // Nonce verification for security
        if (!wp_verify_nonce($nonce, 'update_database')) {
            echo 'Nonce verification failed.';
            return;
        }

        if (!current_user_can('manage_options')) {
            die("notok");
        }

        // Handle the frequency setting
        if (isset($_POST['settings'])) {
            $database_backup_settings = sanitize_text_field($_POST['settings']);
            if (!empty($database_backup_settings)) {
                update_option('database_backup_settings', $database_backup_settings);
                $database_backup_updated = true;
            }
        }

        // Handle the backup age setting
        if (isset($_POST['database_backup_age'])) {
            $database_backup_age = sanitize_text_field($_POST['database_backup_age']);
            if (!empty($database_backup_age)) {
                if ($database_backup_age == 'N')
                    $database_backup_age = 0;
                update_option('database_backup_age', $database_backup_age);
                $database_backup_updated = true;
            }
        }

        // **MODIFIED**: Handle the compression setting
        if (isset($_POST['database_backup_compression'])) {
            // Sanitize the input, expecting 'yes' or 'no'
            $database_backup_compression = sanitize_text_field($_POST['database_backup_compression']);
            if (in_array($database_backup_compression, ['yes', 'no'])) {
                // Using the new option name
                update_option('database_backup_compression', $database_backup_compression);
                $database_backup_updated = true;
            }
        }

        // If any setting was updated, show the success message
        if ($database_backup_updated)
            database_backup_updated_message();
    }
}

// Get saved options from the database
$database_backup_settings = trim(sanitize_text_field(get_option('database_backup_settings', 'no')));
$database_backup_age = trim(sanitize_text_field(get_option('database_backup_age', '0')));
// **MODIFIED**: Get the compression setting, default to 'no' (uncompressed)
$database_backup_compression = trim(sanitize_text_field(get_option('database_backup_compression', 'no')));


echo '<div class="wrap-database-backup ">' . "\n";
echo esc_attr__("Activate Automatic database backup and your frequency:", "database-backup"); ?>

<br>

<form class="database_backup-form" method="post" action="admin.php?page=database_backup_admin_page&tab=settings">
    <input type="hidden" name="process" value="database_backup_admin_page_settings" />

    <!-- Security Nonce -->
    <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('update_database')); ?>" />

    <!-- Frequency Settings -->
    <input type="radio" id="radio_no" name="settings" value="no" <?php checked('no', $database_backup_settings); ?>>
    <label for="radio_no">
        <?php esc_attr_e("Deactivated", "database-backup"); ?>
    </label>
    <br>
    <input type="radio" id="radio_daily" name="settings" value="daily" <?php checked('daily', $database_backup_settings); ?>>
    <label for="radio_daily">
        <?php esc_attr_e("Activated, Daily", "database-backup"); ?>
    </label>
    <br>
    <input type="radio" id="radio_weekly" name="settings" value="weekly" <?php checked('weekly', $database_backup_settings); ?>>
    <label for="radio_weekly">
        <?php esc_attr_e("Activated, Weekly", "database-backup"); ?>
    </label>

    <br /><br />

    <!-- Backup Age (Deletion) Settings -->
    <label for="database-backup-limit">
        <?php
        esc_attr_e("Delete Backup files, also compressed, older than (days):", "database-backup");
        ?>
    </label>
    <select name="database_backup_age" id="database_backup_age">
        <option value="N" <?php selected($database_backup_age, '0'); ?>><?php esc_attr_e("Never", "database-backup"); ?></option>
        <option value="1" <?php selected($database_backup_age, '1'); ?>>1</option>
        <option value="2" <?php selected($database_backup_age, '2'); ?>>2</option>
        <option value="3" <?php selected($database_backup_age, '3'); ?>>3</option>
        <option value="4" <?php selected($database_backup_age, '4'); ?>>4</option>
        <option value="5" <?php selected($database_backup_age, '5'); ?>>5</option>
        <option value="6" <?php selected($database_backup_age, '6'); ?>>6</option>
        <option value="7" <?php selected($database_backup_age, '7'); ?>>7</option>
        <option value="15" <?php selected($database_backup_age, '15'); ?>>15</option>
        <option value="20" <?php selected($database_backup_age, '20'); ?>>20</option>
        <option value="30" <?php selected($database_backup_age, '30'); ?>>30</option>
    </select>

    <!-- **MODIFIED** Backup Compression Settings -->
    <br><br>
    <label><?php esc_attr_e("Backup File Format:", "database-backup"); ?></label>
    <br>

    <!-- Radio button for uncompressed (default) -->
    <input type="radio" id="radio_compression_no" name="database_backup_compression" value="no" <?php checked('no', $database_backup_compression); ?>>
    <label for="radio_compression_no">
        <?php esc_attr_e("Create uncompressed backup (.sql)", "database-backup"); ?>
    </label>

    <br>

    <!-- Radio button for compressed -->
    <input type="radio" id="radio_compression_yes" name="database_backup_compression" value="yes" <?php checked('yes', $database_backup_compression); ?>>
    <label for="radio_compression_yes">
        <?php esc_attr_e("Create compressed backup (.gz) to save space", "database-backup"); ?>
    </label>

    <br><br>

    <?php
    echo '<input class="database_backup-submit button-primary" type="submit" value="' . esc_attr__("Update", "database-backup") . '" />'; ?>

</form>

</div>
</div>

<?php
function database_backup_updated_message()
{
    echo '<div class="notice notice-success is-dismissible">';
    echo '<br /><b>';
    esc_attr_e('Settings Updated!', 'database-backup');
    echo '<br /><br /></div>';
}
