<?php

/**
 * Plugin Name: Database Backup
 * Author: Bill Minozzi
 * Copyright: 2025 // www.BillMinozzi.com
 * Description: Handles database backup via cron and compression on page load
 */
if (!defined('ABSPATH')) {
    die('We\'re sorry, but you can not directly access this file.');
}
// Include compression functions
require_once DATABASE_BACKUP_PATH . 'functions/zipfile.php';
// Hook compression check to page load
add_action('wp_loaded', 'database_backup_check_compression');
/**
 * Manages compression of backup files on page load
 * Checks transient for pending backups, verifies delay and file stability,
 * compresses the file, and deletes the original
 */
function database_backup_check_compression()
{
    global $database_backup_pending_backup;
    // Only run for logged-in users with manage_options capability
    if (!current_user_can('manage_options')) {
        //   return;
    }
    // Extract filename and creation time
    // $filename = isset($database_backup_pending_backup['filename']) ? $database_backup_pending_backup['filename'] : '';
    $raw_filename = isset($database_backup_pending_backup['filename']) ? $database_backup_pending_backup['filename'] : '';
    $isolated_filename = basename($raw_filename);
    $filename = sanitize_file_name($isolated_filename);
    $created_at = isset($database_backup_pending_backup['created_at']) ? (int) $database_backup_pending_backup['created_at'] : 0;
    $filepath = defined('DATABASE_BACKUP_PLACE') ? DATABASE_BACKUP_PLACE . '/' . $filename : '';
    // Validate filename and file existence
    if (empty($filename) || !file_exists($filepath) || !is_readable($filepath) || filesize($filepath) === 0) {
        error_log('Database Backup: Compression skipped - invalid or missing file: ' . $filepath);
        delete_transient('database_backup_cron_pending');
        return;
    }
    // Check if enough time has elapsed (5 minutes)
    $delay = 5 * MINUTE_IN_SECONDS; // 5 minutes
    $current_time = time();
    if (($current_time - $created_at) < $delay) {
        //error_log('Database Backup: Compression delayed - file created too recently: ' . $filename);
        return;
    }
    // Check file stability
    $initial_size = filesize($filepath);
    sleep(2);
    clearstatcache();
    if (filesize($filepath) !== $initial_size) {
        //  error_log('Database Backup: Compression skipped - file is still being written: ' . $filepath);
        return;
    }
    // Compress the file
    //error_log('Database Backup: Starting compression for: ' . $filepath);
    $gz_filepath = database_backup_gzcompressfile($filepath);
    if (false === $gz_filepath || !file_exists($gz_filepath) || filesize($gz_filepath) === 0) {
        error_log('Database Backup: Compression failed for: ' . $filepath);
        delete_transient('database_backup_cron_pending');
        return;
    }
    // Delete the original file
    if (file_exists($filepath)) {
        if (!unlink($filepath)) {
            error_log('Database Backup: Failed to delete original file: ' . $filepath);
            // Continue despite deletion failure
        } else {
        // error_log('Database Backup: Original file deleted: ' . $filepath);
        }
    }
    // Log success and delete transient
    //error_log('Database Backup: Compression successful: ' . $gz_filepath);
    delete_transient('database_backup_cron_pending');
}
