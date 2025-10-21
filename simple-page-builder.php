<?php
/**
 * Plugin Name: Simple Page Builder
 * Description: Create WordPress pages via secure REST API with API Keys, logs, and webhook.
 * Version: 1.0.0
 * Author: ChatGPT
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) exit;

define('SPB_VERSION', '1.0.0');
define('SPB_DIR', plugin_dir_path(__FILE__));
define('SPB_URL', plugin_dir_url(__FILE__));

require_once SPB_DIR.'includes/class-spb-activator.php';
require_once SPB_DIR.'includes/class-spb-admin.php';
require_once SPB_DIR.'includes/class-spb-auth.php';
require_once SPB_DIR.'includes/class-spb-logger.php';
require_once SPB_DIR.'includes/class-spb-webhook.php';
require_once SPB_DIR.'includes/class-spb-rest.php';

register_activation_hook(__FILE__, ['SPB_Activator','activate']);
register_uninstall_hook(__FILE__, ['SPB_Activator','uninstall']);

add_action('admin_menu', ['SPB_Admin','menu']);
add_action('rest_api_init', ['SPB_REST','routes']);