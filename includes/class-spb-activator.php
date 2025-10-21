<?php
if (!defined('ABSPATH')) exit;

class SPB_Activator {
  public static function activate() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();

    $keys = $wpdb->prefix.'spb_api_keys';
    $logs = $wpdb->prefix.'spb_api_logs';
    $whks = $wpdb->prefix.'spb_webhook_logs';

    $sql1 = "CREATE TABLE $keys (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      key_name VARCHAR(191) NOT NULL,
      api_key_public VARCHAR(64) NOT NULL UNIQUE,
      api_secret_plain TEXT NOT NULL,
      status TINYINT(1) NOT NULL DEFAULT 1,
      rate_limit INT NOT NULL DEFAULT 100,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      expires_at DATETIME NULL,
      last_used_at DATETIME NULL
    ) $charset;";

    $sql2 = "CREATE TABLE $logs (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      key_id BIGINT UNSIGNED NOT NULL,
      endpoint VARCHAR(191) NOT NULL,
      status_code INT NOT NULL,
      pages_created INT NOT NULL DEFAULT 0,
      ip VARCHAR(45) NULL,
      response_time_ms INT NULL,
      request_id VARCHAR(64) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY key_id (key_id),
      KEY created_at (created_at)
    ) $charset;";

    $sql3 = "CREATE TABLE $whks (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      request_id VARCHAR(64) NOT NULL,
      status VARCHAR(32) NOT NULL,
      attempts TINYINT NOT NULL DEFAULT 1,
      last_error TEXT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) $charset;";

    dbDelta($sql1);
    dbDelta($sql2);
    dbDelta($sql3);
    add_option('spb_settings', [
      'webhook_url'   => '',
      'webhook_secret'=> '',
      'global_enabled'=> 1,
      'default_rate'  => 100,
      'timestamp_skew'=> 300
    ]);
  }

  public static function uninstall() {
    delete_option('spb_settings');
  }
}