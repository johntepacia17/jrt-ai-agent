<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {

	// Provider
	const OPT_PROVIDER                = 'jrt_ai_agent_provider'; // openai | gemini

	const OPT_API_KEY                 = 'jrt_ai_agent_api_key';
	const OPT_MODEL                   = 'jrt_ai_agent_model';
	const OPT_SYSTEM_PROMPT           = 'jrt_ai_agent_system_prompt';

	// Gemini
	const OPT_GEMINI_API_KEY          = 'jrt_ai_agent_gemini_api_key';
	const OPT_GEMINI_MODEL            = 'jrt_ai_agent_gemini_model';


	// Content sources mode
	// policy_only | policy_and_site | site_wide
	const OPT_CONTEXT_MODE            = 'jrt_ai_agent_context_mode';

	// Context inputs
	const OPT_POLICY_PAGES            = 'jrt_ai_agent_policy_pages';
	const OPT_SITE_CONTEXT_ENABLED    = 'jrt_ai_agent_site_context_enabled';
	const OPT_SITE_CONTEXT_TYPES      = 'jrt_ai_agent_site_context_post_types';
	const OPT_SITE_CONTEXT_LIMIT      = 'jrt_ai_agent_site_context_limit';

	// Memory + Privacy
	const OPT_HISTORY_ENABLED         = 'jrt_ai_agent_history_enabled';
	const OPT_HISTORY_MAX_TURNS       = 'jrt_ai_agent_history_max_turns';
	const OPT_PRIVACY_DISABLE_STORAGE = 'jrt_ai_agent_privacy_disable_storage';

	// Rate limit
	const OPT_RATE_LIMIT_PER_10M      = 'jrt_ai_agent_rate_limit_per_10m';

	// Optional WooCommerce context
	const OPT_WOO_CONTEXT_ENABLED     = 'jrt_ai_agent_woo_context_enabled';
	const OPT_WOO_CONTEXT_LIMIT       = 'jrt_ai_agent_woo_context_limit';

	// UI / Copy
	const OPT_UI_TITLE                = 'jrt_ai_agent_ui_title';
	const OPT_UI_PLACEHOLDER          = 'jrt_ai_agent_ui_placeholder';

	// Floating icon
	// dashicon | svg
	const OPT_UI_ICON_TYPE            = 'jrt_ai_agent_ui_icon_type';
	const OPT_UI_DASHICON             = 'jrt_ai_agent_ui_dashicon';
	const OPT_UI_SVG                  = 'jrt_ai_agent_ui_svg';

	// Footnote + Contact
	const OPT_UI_FOOTNOTE_TEXT        = 'jrt_ai_agent_ui_footnote_text';
	const OPT_UI_CONTACT_PAGE_ID      = 'jrt_ai_agent_ui_contact_page_id';
	const OPT_UI_CONTACT_LABEL        = 'jrt_ai_agent_ui_contact_label';

	const OPT_CHAT_ACCENT_COLOR 	  = 'jrt_ai_agent_chat_accent_color';
}
