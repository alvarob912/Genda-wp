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
echo '<div class="wrap-database-backup">' . "\n";
echo '<h2 class="title"' . esc_attr__('Plugin database-backup Instructions', "database-backup") . '</h2>' . "\n";
echo '<p class="database-backup-description">';

echo esc_attr__("This plugin can make a backup of your database and Check Tables.", "database-backup") . '</p>' . "\n";

echo  esc_attr__('Server Requirements:', "database-backup");
echo '<br> ';
echo '<br> ';
echo '<div style="font-weight: normal;font-size: 14px;">';
//


echo  '1) &nbsp;' . esc_attr__('shell_exec or exec or popen php function available.', "database-backup");

echo '<br> ';
echo  '2) &nbsp;' . esc_attr__('gzcompress php function available (if you want compress).', "database-backup");
echo '<br>';

echo  '3) &nbsp;' . esc_attr__('mySQLdump available.', "database-backup") . '*';
echo '<br>';
echo '<br>';
echo  esc_attr__('Talk with your hosting company if you have questions about 3 points above.', "database-backup");
echo '<br>';
echo '<br>(*)&nbsp;';
echo  esc_attr__('Backing up MySQL files is a delicate and crucial task.', "database-backup");
echo '<br>';
echo esc_attr__('The safest way to do it is by using the mysqldump utility.', "database-backup");
echo '<br>';
echo esc_attr__('Developed and maintained by the MySQL development team, it’s both fast and secure.', "database-backup");
echo '<br>';
echo esc_attr__('However, to execute this command, your PHP’s shell_exec must be enabled.', "database-backup");
echo '<br>';
echo esc_attr__('Without it, you can’t utilize mysqldump.', "database-backup");
//


echo '<br>';

echo '<br> ';
echo '</div>';
//echo '<p style="font-weight: normal;font-size: 22px;>';
echo  esc_attr__('How To Use:', "database-backup");
echo '<br> ';
echo '<br> ';
//echo '</p><br> ';
echo '<div style="font-weight: normal;font-size: 14px;">';

echo  esc_attr__('Click Settings Tab if you want set cron automatic backup and how many days you want keep the files. Run the first one by hand, just in case.', "database-backup");
echo '<br> ';
echo '<br> ';
echo  esc_attr__('To run a manual backup, go to Tab Run Backup and click Create Now button.', "database-backup");
echo '<br> ';
echo '<br> ';
echo  esc_attr__("You can see and manage your backups at tab Backups Made.", "database-backup");
echo '<br> ';
$nonce = wp_create_nonce('database_backup_action');
?>

<a href="tools.php?page=database_backup_admin_page&tab=more&nonce=<?php echo esc_attr($nonce); ?>">

    <p><big><?php esc_attr_e('To restore your backup, also if is very large, visit the tab More Tools and Install Database Restore Bigdump Plugin. Or Click This Link.', 'database-backup'); ?></p>

</a></big></p>



<?php
echo  esc_attr__("You can find your backup Files Path at tab Backups Made.", "database-backup");




echo '<br>';
echo '<br> ';
esc_attr_e('Visit the plugin site for more details, documentation, demo video, Support and other great Free Plugins...', 'database-backup');
echo '<br>';
echo '<br>';
echo '<a href="https://database-backup.com/" class="button button-primary">Plugin Site</a>';
echo '&nbsp;&nbsp;';
echo '</div>';
echo '</div>';
