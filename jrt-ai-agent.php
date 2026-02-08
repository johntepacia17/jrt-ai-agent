<?php
/**
 * Plugin Name: JRT AI Agent
 * Description: An AI-powered support assistant with a front-end chat widget and website-grounded answers.
 * Version: 1.0.0
 * Author: jrtwebsolutions
 * Author URI: https://www.jrtwebsolutions.com
 * Text Domain: jrt-ai-agent
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JRT_AI_AGENT_VERSION', '1.0.0' );
define( 'JRT_AI_AGENT_PLUGIN_FILE', __FILE__ );
define( 'JRT_AI_AGENT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'JRT_AI_AGENT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once JRT_AI_AGENT_PLUGIN_DIR . 'includes/class-jrt-ai-agent-plugin.php';

function jrt_ai_agent_run_plugin() {
	$plugin = \JRT_AI_AGENT\Plugin::instance();
	$plugin->init();
}
add_action( 'plugins_loaded', 'jrt_ai_agent_run_plugin' );