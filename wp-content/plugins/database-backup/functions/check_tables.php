<?php 
/**
 * @ Author: Bill Minozzi
 * @ Copyright: 2022 www.BillMinozzi.com
 * Created: 2023 - Nov 09 23
 * 
 */
if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
  }
function database_backup_check_table()
{
    global $wpdb;
    $prefix = $wpdb->prefix;
    $list_of_table = $wpdb->get_results("SHOW TABLE STATUS");

    echo "<h1>" . esc_attr(__("Tables Information", "database-backup")) . "</h1>";
    // get mysql uptime
    global $wpdb;
    $wptools_url = admin_url() . "admin.php?page=wptools_options32";
    echo "<br><big>";
    echo esc_attr__(
        "If you find any errors in your tables, please visit our WPtools plugin page for assistance. (Status not OK)",
        "database-backup"
    ) . "&nbsp;&raquo;&nbsp;";
    //echo '</big>';
    echo '<a target="_blank" class="button-primary"rel="noopener noreferrer" href="https://wptoolsplugin.com/optimize-and-repair-innodb-and-myisam-database-tables/"
        >wpTools Plugin</a>';
    echo "<br></big>";
    ?>
	<br>
	<table class="wptools_admin_table">
		<tr>
			<th style="width:50px;"><strong><?php esc_attr_e(
       "Status",
       "database-backup"
   ); ?></strong></th>
			<th><strong><?php esc_attr_e("Table Name", "database-backup"); ?></strong></th>
			<th><strong><?php esc_attr_e("Engine", "database-backup"); ?></strong></th>
			<th><strong><?php esc_attr_e("Last Update", "database-backup"); ?></strong></th>
			<th><strong><?php esc_attr_e(
       "Data Length (Aproximate)",
       "database-backup"
   ); ?></strong></th>
		</tr>
		<?php foreach ($list_of_table as $check) { ?>
			<tr>
				<td>
					<?php
     $table_name = preg_replace(
         "/[&<>=#\(\)\[\]\{\}\?\"\' ]/",
         "",
         $check->Name
     );
     $table_name = sanitize_text_field(trim($table_name));
     $query_result = $wpdb->get_results("CHECK TABLE `" . $table_name . "`");
     // fail $query_result = $wpdb->get_results($wpdb->prepare("CHECK TABLE `%s`", $table_name));

     foreach ($query_result as $row) {
         if ($row->Msg_text) {
             echo esc_attr($row->Msg_text);
         }
     }
     ?>
				</td>
				<td><?php echo esc_attr($check->Name); ?></td>
				<td><?php echo esc_attr($check->Engine); ?></td>
				<td><?php if (!empty($check->Update_time)) {
        echo esc_attr($check->Update_time);
    } else {
        echo esc_attr($check->Create_time);
    } ?></td>
				<td><?php echo esc_attr($check->Data_length); ?></td>
			</tr>
		<?php } ?>
	</table>
	<?php
}