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

global $wp;



require_once(ABSPATH . 'wp-admin/includes/file.php');

if (WP_Filesystem()) {

  global $wp_filesystem;

  $backup_dir = DATABASE_BACKUP_PLACE; // Usando uma variável para mais clareza

  if (!$wp_filesystem->is_dir($backup_dir)) {

    $wp_filesystem->mkdir($backup_dir);

    //$wp_filesystem->put_contents($backup_dir . '/index.html', '');
  }
} else {
  error_log('Database Backup Plugin: WP_Filesystem could not be initialized.');
}



//if (!is_dir(DATABASE_BACKUP_PLACE))
//  $wp_filesystem->mkdir(esc_attr(DATABASE_BACKUP_PLACE));





// mkdir(esc_attr(DATABASE_BACKUP_PLACE));

$wp->parse_request();
$database_backup_url = home_url($wp->request) . '?tab=table';





?>
<center>
  <div id="database-backup-spinner-container">
    <img id="database-backup-spinner" style="display:none;" src="<?php echo esc_attr(DATABASE_BACKUP_IMAGES); ?>/spinner.gif" width="48">
  </div>
</center>
<?php

echo '<p></p>';

?>
<form style="display:none;">
  <input id="database-backup-host" type="hidden" value="<?php echo esc_attr(DB_HOST); ?>">
  <input id="database-backup-name" type="hidden" value="<?php echo esc_attr(DB_NAME); ?>">
  <input id="database-backup-user" type="hidden" value="<?php echo esc_attr(DB_USER); ?>">
  <input id="database-backup-password" type="hidden" value="<?php echo esc_attr(DB_PASSWORD); ?>">
  <input id="database-backup-path" type="hidden" value="<?php echo esc_attr(DATABASE_BACKUP_PATH); ?>">
</form>
<?php


echo '<h2 class="title">Database Backup</h2>' . "\n";

echo esc_attr__('The Backup files location is: ', "database-backup") . esc_attr(DATABASE_BACKUP_PLACE) . '/';
echo '<br>';
echo '<br>';
echo esc_attr__('If you click Copy, file will be copied to: ', "database-backup") . ' ' . esc_attr(ABSPATH) . 'bigdump-restore/';
echo '<br>';
echo esc_attr__('To be used with our free plugin BigDump Restore', "database-backup");
echo '<br>';
echo '<br>';

$files = scandir(DATABASE_BACKUP_PLACE . '/');
$database_backup_ctd = 0;
foreach ($files as $file) {
  $file = trim($file);
  if ($file == '.' or $file == '..' or $file == 'index.php')
    continue;
  else
    $database_backup_ctd++;
}
if ($files and $database_backup_ctd > 0) {
  echo '<table id="database-backup-table" >';
  echo '<th id="database-backup-thead">' . esc_attr__('Date', "database-backup") . '</th>';
  echo '<th id="database-backup-thead">' . esc_attr__('Backup File', "database-backup") . '</th>';
  echo '<th id="database-backup-thead">' . esc_attr__('Size', "database-backup") . '</th>';
  echo '<th id="database-backup-thead">' . esc_attr__('Action', "database-backup") . '</th>';
  echo '</tr>';
  echo '</thead>';
  echo '<tbody id="database-backup-tbody">';
  //
  //

  $nonce =  wp_create_nonce('backupdatabase_manage');
  echo '<input type="hidden" id="_wpnonce" name="_wpnonce" value="' . esc_attr($nonce) . '">';



  foreach ($files as $file) {
    if ($file == '.' or $file == '..' or $file == 'index.php')
      continue;

    $filepath = DATABASE_BACKUP_PLACE . '/' . $file;
    echo '<tr id="database-backup-tr">';
    echo '<td id="database-backup-td">';
    echo  esc_attr(date("F d Y H:i:s", filemtime($filepath)));
    echo '</td>';
    echo '<td class="database-backup-namefile" id="database-backup-td">';
    echo esc_attr($file);
    echo '</td>';

    if (!function_exists('database_backup_getHumanReadableSize')) {
      function database_backup_getHumanReadableSize($bytes)
      {
        if ($bytes > 0) {
          $base = floor(log($bytes) / log(1024));
          $units = ["B", "KB", "MB", "GB", "TB", "PB", "EB", "ZB", "YB"]; //units of measurement
          return number_format($bytes / pow(1024, floor($base)), 3) .
            " $units[$base]";
        } else {
          return "0 bytes";
        }
      }
    }

    echo '<td id="database-backup-td">';
    echo esc_attr(database_backup_getHumanReadableSize(filesize($filepath)));
    // echo filesize($filepath);
    echo '</td>';

    echo '<td id="database-backup-td">';
    // <div id="database-backup-zip-spinner">
?>
    <img id="database_backup_zip_snake" style="display:none;" src="<?php echo esc_attr(DATABASE_BACKUP_IMAGES); ?>/snake.gif" width="16">
<?php
    // </div>

    $pos = strpos($file, '.gz');
    if ($pos === false) {
      echo '<a id="database_backup_zip" href="#">Zip File<a/>';
      echo '&nbsp;&nbsp;&nbsp';
    }



    echo '<a id="database_backup_download" href="#">Download<a/>';
    echo '&nbsp;&nbsp;&nbsp';

    /*
            if(filesize($filepath)  < 5500000) {
              if($pos === false){
                echo '&nbsp;&nbsp;&nbsp';
                echo '<a id="database_backup_restore_link" href="#">Restore</a>';
              }
            }

            echo '&nbsp;&nbsp;&nbsp';
            */

    echo '<a id="database_backup_copy" title="Copy Database Backup" href="#">';
    esc_attr_e('Copy', "database-backup");
    echo '<a/> ';
    echo '&nbsp;&nbsp;&nbsp';

    echo '<a id="database_backup_remove" title="Remove Database Backup" href="#">';
    esc_attr_e('Remove', "database-backup");
    echo '<a/> ';


    echo '</tr>';
  }
  echo '</tbody>';
  echo ' </table>';
} else {
  echo '<p>No Database Backups Created!</p>';
}
    /*
    echo '<br>';
    echo '<br>';
    echo esc_attr__('The Backup files location is: ',"database-backup"). esc_attr(DATABASE_BACKUP_PLACE).'/';
    echo '<br>';
    echo '<br>';
    echo esc_attr__('If you click Copy, file will be copied to: ',"database-backup") . ' '. esc_attr(ABSPATH) .'bigdump-restore/';
    echo '<br>';
    echo esc_attr__('To be used with our free plugin BigDump Restore',"database-backup");
    */
