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
?>
<div id="database-backup-logo">
  <img src="<?php echo esc_attr(DATABASE_BACKUP_IMAGES); ?>/logo.png" width="250">
</div>
<?php

if (isset($_GET['tab'])) {
  $nonce = isset($_GET['nonce']) ? sanitize_text_field($_GET['nonce']) : '';
  if (!wp_verify_nonce($nonce, 'database_backup_action')) {

    $nonce = sanitize_text_field($_POST['_wpnonce'] ?? '');
    echo $nonce;


    if (!wp_verify_nonce($nonce, 'update_database')) {
      echo '<div class="error"><p>Invalid Nonce!!</p></div>';
      return;
    }



    //echo '<div class="error"><p>Invalid Nonce!</p></div>';
    //die();
  }
  $active_tab = sanitize_text_field($_GET['tab']);
} else
  $active_tab = 'dashboard';


$nonce = wp_create_nonce('database_backup_action');

?>
<h2 class="nav-tab-wrapper">
  <a href="tools.php?page=database_backup_admin_page&tab=dashboard&nonce=<?php echo esc_attr($nonce); ?>" class="nav-tab">Dashboard</a>
  <a href="tools.php?page=database_backup_admin_page&tab=settings&nonce=<?php echo esc_attr($nonce); ?>" class="nav-tab">Settings</a>

  <a href="tools.php?page=database_backup_admin_page&tab=backup&nonce=<?php echo esc_attr($nonce); ?>" class="nav-tab">Run Backup</a>
  <a href="tools.php?page=database_backup_admin_page&tab=table&nonce=<?php echo esc_attr($nonce); ?>" class="nav-tab">Backups Made</a>

  <a href="tools.php?page=database_backup_admin_page&tab=check&nonce=<?php echo esc_attr($nonce); ?>" class="nav-tab">Check Tables</a>
  <a href="tools.php?page=database_backup_admin_page&tab=more&nonce=<?php echo esc_attr($nonce); ?>" class="nav-tab">More Tools</a>

</h2>

<?php



echo '<div id="database-backup-dashboard-wrap">';
echo '<div id="database-backup-dashboard-left">';



if ($active_tab == 'backup') {
  require_once(DATABASE_BACKUP_PATH . 'dashboard/backup.php');
} elseif ($active_tab == 'settings') {
  require_once(DATABASE_BACKUP_PATH . 'dashboard/dashboard-settings.php');
} elseif ($active_tab == 'table') {
  require_once(DATABASE_BACKUP_PATH . 'dashboard/table.php');
} elseif ($active_tab == 'more') {
  //require_once(DATABASE_BACKUP_PATH . 'dashboard/dashboard_more.php');
  $plugin = new database_backup_Bill_show_more_plugins();
  $plugin->bill_show_plugins();
} elseif ($active_tab == 'check') {
  require_once(DATABASE_BACKUP_PATH . 'functions/check_tables.php');
  database_backup_check_table();
} else {
  require_once(DATABASE_BACKUP_PATH . 'dashboard/dashboard.php');
}

echo '</div> <!-- "database-backup-dashboard-left"> -->';
echo '<div id="database-backup-dashboard-right">';
echo '<div id="database-backup-containerright-dashboard">';
require_once(DATABASE_BACKUP_PATH . 'dashboard/mybanners.php');
echo '</div>';
echo '</div> <!-- "database-backup-dashboard-right"> -->';
echo '</div> <!-- "database-backup-dashboard-wrap"> -->';
