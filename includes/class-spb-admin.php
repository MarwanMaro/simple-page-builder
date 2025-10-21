<?php
if (!defined('ABSPATH')) exit;

class SPB_Admin {
  public static function menu() {
    add_menu_page('Simple Page Builder','Page Builder','manage_options','spb-admin',[__CLASS__,'view_keys'],'dashicons-admin-page',58);
    add_submenu_page('spb-admin','API Keys','API Keys','manage_options','spb-admin',[__CLASS__,'view_keys']);
    add_submenu_page('spb-admin','Activity Log','Activity Log','manage_options','spb-log',[__CLASS__,'view_logs']);
    add_submenu_page('spb-admin','Settings','Settings','manage_options','spb-settings',[__CLASS__,'view_settings']);
    add_submenu_page('spb-admin','API Docs','API Docs','manage_options','spb-docs',[__CLASS__,'view_docs']);
  }

  public static function view_keys() {
    if (!current_user_can('manage_options')) return;
    global $wpdb;
    $table = $wpdb->prefix.'spb_api_keys';

    if (isset($_POST['spb_new_key']) && check_admin_referer('spb_new_key')) {
      $key_name = sanitize_text_field($_POST['key_name'] ?? 'New Key');
      $public   = 'spk_'.bin2hex(random_bytes(8));
      $secret   = 'sps_'.bin2hex(random_bytes(16));
      $rate     = intval($_POST['rate_limit'] ?? 100);
      $expires  = sanitize_text_field($_POST['expires_at'] ?? '');

      $wpdb->insert($table, [
        'key_name' => $key_name,
        'api_key_public' => $public,
        'api_secret_plain'=> $secret,
        'rate_limit' => $rate,
        'expires_at' => $expires ? gmdate('Y-m-d H:i:s', strtotime($expires)) : null,
        'status' => 1
      ]);

      echo '<div class="notice notice-success"><p><b>API Key created.</b> Copy now (will not be shown again):<br>Key: <code>'.$public.'</code><br>Secret: <code>'.$secret.'</code></p></div>';
    }

    if (isset($_GET['toggle']) && isset($_GET['id']) && check_admin_referer('spb_toggle')) {
      $id = intval($_GET['id']);
      $row = $wpdb->get_row($wpdb->prepare("SELECT status FROM $table WHERE id=%d",$id));
      if ($row) {
        $wpdb->update($table, ['status'=> $row->status ? 0 : 1], ['id'=>$id]);
        echo '<div class="notice notice-success"><p>Status updated.</p></div>';
      }
    }

    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC");
    ?>
    <div class="wrap">
      <h1>API Keys</h1>
      <form method="post" style="margin:16px 0;">
        <?php wp_nonce_field('spb_new_key'); ?>
        <input type="text" name="key_name" placeholder="Key Name" required>
        <input type="number" name="rate_limit" placeholder="Rate/hour" value="100" min="1">
        <input type="datetime-local" name="expires_at" placeholder="Expires (optional)">
        <button class="button button-primary" name="spb_new_key" value="1">Create Key</button>
      </form>

      <table class="widefat">
        <thead><tr><th>ID</th><th>Name</th><th>Public Key</th><th>Status</th><th>Rate</th><th>Expires</th><th>Last Used</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach($rows as $r): ?>
            <tr>
              <td><?php echo esc_html($r->id); ?></td>
              <td><?php echo esc_html($r->key_name); ?></td>
              <td><code><?php echo esc_html($r->api_key_public); ?></code></td>
              <td><?php echo $r->status ? 'Active' : 'Disabled'; ?></td>
              <td><?php echo intval($r->rate_limit); ?></td>
              <td><?php echo esc_html($r->expires_at); ?></td>
              <td><?php echo esc_html($r->last_used_at); ?></td>
              <td>
                <a class="button" href="<?php echo wp_nonce_url(admin_url('admin.php?page=spb-admin&toggle=1&id='.$r->id),'spb_toggle'); ?>">
                  <?php echo $r->status ? 'Disable' : 'Enable'; ?>
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
  }

  public static function view_logs() {
    if (!current_user_can('manage_options')) return;
    global $wpdb;
    $table = $wpdb->prefix.'spb_api_logs';
    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC LIMIT 200");
    ?>
    <div class="wrap">
      <h1>Activity Log</h1>
      <table class="widefat">
        <thead><tr><th>Time</th><th>Key ID</th><th>Endpoint</th><th>Status</th><th>Pages</th><th>IP</th><th>Req ID</th><th>Time (ms)</th></tr></thead>
        <tbody>
          <?php foreach($rows as $r): ?>
            <tr>
              <td><?php echo esc_html($r->created_at); ?></td>
              <td><?php echo esc_html($r->key_id); ?></td>
              <td><?php echo esc_html($r->endpoint); ?></td>
              <td><?php echo esc_html($r->status_code); ?></td>
              <td><?php echo esc_html($r->pages_created); ?></td>
              <td><?php echo esc_html($r->ip); ?></td>
              <td><?php echo esc_html($r->request_id); ?></td>
              <td><?php echo esc_html($r->response_time_ms); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
  }

  public static function view_settings() {
    if (!current_user_can('manage_options')) return;
    $opts = get_option('spb_settings', []);
    if (isset($_POST['spb_save_settings']) && check_admin_referer('spb_save_settings')) {
      $opts['webhook_url']    = esc_url_raw($_POST['webhook_url'] ?? '');
      $opts['webhook_secret'] = sanitize_text_field($_POST['webhook_secret'] ?? '');
      $opts['global_enabled'] = isset($_POST['global_enabled']) ? 1 : 0;
      $opts['default_rate']   = max(1, intval($_POST['default_rate'] ?? 100));
      $opts['timestamp_skew'] = max(60, intval($_POST['timestamp_skew'] ?? 300));
      update_option('spb_settings', $opts);
      echo '<div class="notice notice-success"><p>Settings saved.</p></div>';
    }
    ?>
    <div class="wrap">
      <h1>Settings</h1>
      <form method="post">
        <?php wp_nonce_field('spb_save_settings'); ?>
        <table class="form-table">
          <tr><th>Enable API</th><td><label><input type="checkbox" name="global_enabled" <?php checked($opts['global_enabled'] ?? 1, 1); ?>> Enabled</label></td></tr>
          <tr><th>Default Rate (per hour)</th><td><input type="number" name="default_rate" value="<?php echo esc_attr($opts['default_rate'] ?? 100); ?>"></td></tr>
          <tr><th>Webhook URL</th><td><input type="url" name="webhook_url" style="width:400px" value="<?php echo esc_attr($opts['webhook_url'] ?? ''); ?>"></td></tr>
          <tr><th>Webhook Secret</th><td><input type="text" name="webhook_secret" value="<?php echo esc_attr($opts['webhook_secret'] ?? ''); ?>"></td></tr>
          <tr><th>Timestamp skew (sec)</th><td><input type="number" name="timestamp_skew" value="<?php echo esc_attr($opts['timestamp_skew'] ?? 300); ?>"></td></tr>
        </table>
        <button class="button button-primary" name="spb_save_settings" value="1">Save</button>
      </form>
    </div>
    <?php
  }

  public static function view_docs() {
    $url = home_url('/wp-json/pagebuilder/v1/create-pages');
    ?>
    <div class="wrap">
      <h1>API Docs</h1>
      <p>Endpoint: <code><?php echo esc_html($url); ?></code></p>
      <p>Headers: <code>X-API-Key</code>, <code>X-API-Timestamp</code>, <code>X-API-Signature</code></p>
      <pre><code>curl -X POST '<?php echo esc_html($url); ?>'  -H 'Content-Type: application/json'  -H 'X-API-Key: spk_xxx'  -H 'X-API-Timestamp: 1730000000'  -H 'X-API-Signature: &lt;HMAC&gt;'  -d '{
  "request_id":"req_123",
  "pages":[
    {"title":"About","slug":"about","content":"&lt;p&gt;Hello&lt;/p&gt;","status":"publish"},
    {"title":"Contact","slug":"contact","status":"draft"}
  ]
}'</code></pre>
    </div>
    <?php
  }
}