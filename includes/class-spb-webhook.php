<?php
if (!defined('ABSPATH')) exit;

class SPB_Webhook {
  public static function send($payload) {
    $opts = get_option('spb_settings', []);
    $url  = $opts['webhook_url'] ?? '';
    $sec  = $opts['webhook_secret'] ?? '';
    if (!$url) return ['sent'=>false,'reason'=>'no_url'];

    $body = wp_json_encode($payload);
    $sig  = $sec ? hash_hmac('sha256', $body, $sec) : '';

    $args = [
      'timeout' => 10,
      'headers' => [
        'Content-Type' => 'application/json',
        'X-Webhook-Signature' => $sig
      ],
      'body' => $body
    ];
    $res = wp_remote_post($url, $args);
    $code = wp_remote_retrieve_response_code($res);

    if ($code < 200 || $code >= 300) {
      usleep(3000000); // 3s
      $res2 = wp_remote_post($url, $args);
      $code2 = wp_remote_retrieve_response_code($res2);
      self::log($payload['request_id'] ?? '', ($code2?:0) >= 200 && $code2 < 300 ? 'success':'failed', ($code2?:0), $code, wp_remote_retrieve_body($res2));
      return ['sent'=> ($code2?:0) >= 200 && $code2 < 300, 'status'=>$code2];
    }
    self::log($payload['request_id'] ?? '', 'success', $code, null, wp_remote_retrieve_body($res));
    return ['sent'=>true,'status'=>$code];
  }

  private static function log($req_id, $status_text, $status, $prev=null, $err_body=null) {
    global $wpdb;
    $wpdb->insert($wpdb->prefix.'spb_webhook_logs', [
      'request_id' => sanitize_text_field($req_id),
      'status'     => sanitize_text_field("$status_text($status)"),
      'attempts'   => $prev ? 2 : 1,
      'last_error' => $err_body ? maybe_serialize($err_body) : null
    ]);
  }
}