<?php
/**
 * Plugin uninstall handler.
 *
 * @package JRT_AI_AGENT
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
 * IMPORTANT:
 * We only delete plugin options.
 * We do NOT delete posts, pages, or user data.
 * Rate-limit transients are short-lived and expire automatically.
 */

$jrt_ai_agent_option_keys = array(
	// Provider.
	'jrt_ai_agent_api_key',
	'jrt_ai_agent_model',
	'jrt_ai_agent_system_prompt',

	// Context.
	'jrt_ai_agent_context_mode',
	'jrt_ai_agent_policy_pages',
	'jrt_ai_agent_site_context_enabled',
	'jrt_ai_agent_site_context_types',
	'jrt_ai_agent_site_context_limit',

	// Privacy & behavior.
	'jrt_ai_agent_history_enabled',
	'jrt_ai_agent_history_max_turns',
	'jrt_ai_agent_privacy_disable_storage',
	'jrt_ai_agent_rate_limit_per_10m',

	// Optional Woo context.
	'jrt_ai_agent_woo_context_enabled',
	'jrt_ai_agent_woo_context_limit',

	// UI.
	'jrt_ai_agent_ui_title',
	'jrt_ai_agent_ui_placeholder',
	'jrt_ai_agent_ui_icon_type',
	'jrt_ai_agent_ui_dashicon',
	'jrt_ai_agent_ui_svg',
	'jrt_ai_agent_ui_footnote_text',
	'jrt_ai_agent_ui_contact_page_id',
	'jrt_ai_agent_ui_contact_label',
	'jrt_ai_agent_chat_accent_color',
);

foreach ( $jrt_ai_agent_option_keys as $jrt_ai_agent_key ) {
	delete_option( $jrt_ai_agent_key );
}
