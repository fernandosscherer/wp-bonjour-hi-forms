<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}mif_logs");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}mif_forms");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}mif_leads");
delete_option('mif_settings'); delete_option('mif_db_version'); delete_option('mif_digest_last_sent');
delete_transient('mif_openrouter_free_models');
$ts = wp_next_scheduled('mif_cleanup_logs'); if($ts) wp_unschedule_event($ts,'mif_cleanup_logs');
$ts = wp_next_scheduled('mif_send_digest');  if($ts) wp_unschedule_event($ts,'mif_send_digest');
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_mif_%'");
$wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key='mif_dw_period'");
