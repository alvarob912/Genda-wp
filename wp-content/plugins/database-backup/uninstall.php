<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    die;
}
$options_to_delete = [
    'database_backup_age',
    'database_backup_bill_show_warnings',
    'database_backup_last_cron',
    'database_backup_last_cron_del',
    'database_backup_settings',
    'database_backup_was_activated',
];
foreach ( $options_to_delete as $option_name ) {
    delete_option( $option_name );
}
global $wpdb;
$tables_to_delete = [
    'bill_catch_some_bots',
    'bill_catch_bots',
];
foreach ( $tables_to_delete as $table_name ) {
    $full_table_name = $wpdb->prefix . $table_name;
    $wpdb->query( "DROP TABLE IF EXISTS {$full_table_name}" );
}
?>