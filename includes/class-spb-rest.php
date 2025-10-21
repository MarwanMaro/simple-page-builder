<?php
if (!defined('ABSPATH')) exit;

class SPB_REST {
  public static function routes() {
    register_rest_route('pagebuilder/v1', '/create-pages', [
      'methods'  => 'POST',
      'callback' => [__CLASS__,'create_pages'],
      'permission_callback' => '__return_true',
    ]);
  }

  public static function create_pages(WP_REST_Request $req) {
    $t0 = microtime(true);
    $key_row = null;
    $auth = SPB_Auth::verify($req, $key_row);
    if (is_wp_error($auth)) {
      SPB_Logger::log($key_row->id ?? 0, 'create-pages', $auth->get_error_data()['status'] ?? 401, 0, null, intval((microtime(true)-$t0)*1000));
      return $auth;
    }

    $data = $req->get_json_params();
    $request_id = sanitize_text_field($data['request_id'] ?? '');
    $pages = $data['pages'] ?? [];
    if (!$pages || !is_array($pages)) {
      $err = new WP_Error('spb_bad','`pages` array required', ['status'=>400]);
      SPB_Logger::log($key_row->id, 'create-pages', 400, 0, $request_id, intval((microtime(true)-$t0)*1000));
      return $err;
    }

    $created = [];
    foreach($pages as $p){
      $title = sanitize_text_field($p['title'] ?? '');
      if (!$title) continue;

      $postarr = [
        'post_type'   => 'page',
        'post_title'  => $title,
        'post_status' => in_array(($p['status'] ?? 'publish'), ['publish','draft','pending']) ? $p['status'] : 'publish',
        'post_content'=> wp_kses_post($p['content'] ?? ''),
        'post_parent' => intval($p['parent'] ?? 0),
        'post_name'   => sanitize_title($p['slug'] ?? $title),
      ];
      $id = wp_insert_post($postarr, true);
      if (!is_wp_error($id)) {
        $created[] = [
          'id'    => $id,
          'title' => get_the_title($id),
          'url'   => get_permalink($id),
        ];
      }
    }

    SPB_Webhook::send([
      'event'       => 'pages_created',
      'timestamp'   => gmdate('c'),
      'request_id'  => $request_id,
      'api_key_name'=> $key_row->key_name,
      'total_pages' => count($created),
      'pages'       => $created
    ]);

    $ms = intval((microtime(true)-$t0)*1000);
    SPB_Logger::log($key_row->id, 'create-pages', 200, count($created), $request_id, $ms);

    return new WP_REST_Response([
      'status' => 'ok',
      'created'=> $created,
      'took_ms'=> $ms
    ], 200);
  }
}