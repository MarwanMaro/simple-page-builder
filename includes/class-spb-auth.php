<?php
if (!defined('ABSPATH')) exit;

class SPB_Auth {
  public static function verify($request, &$key_row) {
    $opts = get_option('spb_settings', []);
    if (!(int)($opts['global_enabled'] ?? 1)) return new WP_Error('spb_disabled','API disabled', ['status'=>503]);

    // getallheaders() may not exist under FPM on some hosts; fallback
    if (!function_exists('getallheaders')) {
      function getallheaders() {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
          if (substr($name, 0, 5) == 'HTTP_') {
            $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value;
          }
        }
        return $headers;
      }
    }

    $headers = getallheaders();
    $api_key = $headers['X-API-Key'] ?? $headers['x-api-key'] ?? '';
    $sig     = $headers['X-API-Signature'] ?? $headers['x-api-signature'] ?? '';
    $ts      = $headers['X-API-Timestamp'] ?? $headers['x-api-timestamp'] ?? '';

    if (!$api_key || !$sig || !$ts) return new WP_Error('spb_bad_headers','Missing auth headers', ['status'=>401]);

    if (abs(time() - intval($ts)) > intval($opts['timestamp_skew'] ?? 300)) {
      return new WP_Error('spb_ts','Stale timestamp', ['status'=>401]);
    }

    global $wpdb;
    $table = $wpdb->prefix.'spb_api_keys';
    $key_row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE api_key_public=%s",$api_key));
    if (!$key_row || intval($key_row->status) !== 1) return new WP_Error('spb_key','Invalid/disabled key', ['status'=>401]);
    if (!empty($key_row->expires_at) && time() > strtotime($key_row->expires_at)) return new WP_Error('spb_exp','Key expired', ['status'=>401]);

    $raw = $request->get_body();
    $expected = hash_hmac('sha256', $ts.$raw, $key_row->api_secret_plain);
    if (!hash_equals($expected, $sig)) return new WP_Error('spb_sig','Invalid signature', ['status'=>401]);

    // Rate limit per hour
    $rl = intval($key_row->rate_limit);
    $cnt = $wpdb->get_var($wpdb->prepare(
      "SELECT COUNT(*) FROM {$wpdb->prefix}spb_api_logs WHERE key_id=%d AND created_at >= (NOW() - INTERVAL 1 HOUR)",
      $key_row->id
    ));
    if ($cnt >= $rl) return new WP_Error('spb_rl','Rate limit exceeded', ['status'=>429]);

    return true;
  }
}

class SPB_Logger {
  public static function log($key_id, $endpoint, $status_code, $pages_created=0, $request_id=null, $ms=null) {
    global $wpdb;
    $wpdb->insert($wpdb->prefix.'spb_api_logs', [
      'key_id' => intval($key_id),
      'endpoint' => sanitize_text_field($endpoint),
      'status_code' => intval($status_code),
      'pages_created' => intval($pages_created),
      'ip' => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
      'response_time_ms' => $ms ? intval($ms) : null,
      'request_id' => $request_id ? sanitize_text_field($request_id) : null,
    ]);
    if ($key_id) {
      $wpdb->update($wpdb->prefix.'spb_api_keys', ['last_used_at'=>current_time('mysql',1)], ['id'=>intval($key_id)]);
    }
  }
}