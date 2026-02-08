<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Agent {

	/**
	 * @var Policy_Context
	 */
	private $policy_context;

	/**
	 * @var Site_Context
	 */
	private $site_context;

	/**
	 * @var Woo_Context
	 */
	private $woo_context;

	public function __construct( Policy_Context $policy_context, Site_Context $site_context, Woo_Context $woo_context ) {
		$this->policy_context = $policy_context;
		$this->site_context   = $site_context;
		$this->woo_context    = $woo_context;
	}

	/**
	 * @param string $user_message
	 * @param array<int, array{role:string,content:string}> $history
	 * @return array<string,mixed>|\WP_Error
	 */
	public function reply( string $user_message, array $history = array() ) {

		$provider = (string) get_option( Settings::OPT_PROVIDER, 'openai' );
		if ( 'gemini' === $provider ) {
			return $this->reply_with_gemini( $user_message, $history );
		}

		$api_key = (string) get_option( Settings::OPT_API_KEY, '' );
		$model   = (string) get_option( Settings::OPT_MODEL, 'gpt-4o-mini' );

		if ( empty( $api_key ) ) {
			return new \WP_Error(
				'jrt_ai_agent_missing_key',
				__( 'AI API key is not configured. Please set it in Settings → JRT AI Agent.', 'jrt-ai-agent' )
			);
		}

		$system_prompt = (string) get_option(
			Settings::OPT_SYSTEM_PROMPT,
			'You are a helpful support assistant for this website. Be concise and friendly. If unsure, ask a short follow-up question.'
		);

		$context_mode = (string) get_option( Settings::OPT_CONTEXT_MODE, 'policy_and_site' );

		// Policy pages context (always allowed, may be empty).
		$policy_text = $this->policy_context->get_policy_context_text();

		// Determine if policy pages exist (for better fallback behavior).
		$policy_pages = get_option( Settings::OPT_POLICY_PAGES, array() );
		$has_policy_pages = ( is_array( $policy_pages ) && ! empty( $policy_pages ) );

		// Site search context depends on mode and toggle.
		$site_enabled = ( 'yes' === (string) get_option( Settings::OPT_SITE_CONTEXT_ENABLED, 'yes' ) );
		$site_types   = get_option( Settings::OPT_SITE_CONTEXT_TYPES, array( 'page', 'post' ) );
		$site_limit   = absint( get_option( Settings::OPT_SITE_CONTEXT_LIMIT, 5 ) );

		$allow_site = ( 'policy_and_site' === $context_mode || 'site_wide' === $context_mode );

		$site_text = "Site content context:\n- Not used in this mode.\n";
		if ( $allow_site && $site_enabled ) {
			$site_text = $this->site_context->get_site_context_text( $user_message, $site_types, $site_limit );
		}

		$site_available = ( $allow_site && $site_enabled );

		// Optional WooCommerce product context.
		$woo_enabled   = ( 'yes' === (string) get_option( Settings::OPT_WOO_CONTEXT_ENABLED, 'no' ) );
		$woo_available = ( $woo_enabled && $this->woo_context->is_active() );

		$woo_text = "Optional store products context:\n- Not enabled or WooCommerce not active.\n";
		if ( $woo_enabled ) {
			$woo_text = $this->woo_context->get_product_context_text( $user_message, absint( get_option( Settings::OPT_WOO_CONTEXT_LIMIT, 5 ) ) );
		}

		$mode_instructions = $this->get_mode_instructions( $context_mode );

		$capabilities_text = "Capabilities:\n" .
			"- Policy pages selected: " . ( $has_policy_pages ? 'yes' : 'no' ) . "\n" .
			"- Site content search available: " . ( $site_available ? 'yes' : 'no' ) . "\n" .
			"- Product catalog available: " . ( $woo_available ? 'yes' : 'no' ) . "\n";

		$fallback_rules = "Fallback rules:\n" .
			"- If the user asks for a policy (privacy/terms/returns) but policy pages are not available, say you can't find an official policy on this site and suggest checking footer links or contacting support.\n" .
			"- If the user asks for products/best-sellers/list of products but product catalog is not available, explain you don't have access to the product list and offer alternatives: ask what they need, point to categories/pages if available, or suggest contacting support.\n" .
			"- If the request is unclear, ask 1 short follow-up question.\n";

		$messages = array();

		$messages[] = array(
			'role'    => 'system',
			'content' =>
				$system_prompt . "\n\n" .
				$capabilities_text . "\n" .
				$mode_instructions . "\n\n" .
				$policy_text . "\n" .
				$site_text . "\n" .
				$woo_text . "\n\n" .
				$fallback_rules . "\n" .
				"General rules:\n" .
				"- Do not invent facts.\n" .
				"- If information is missing, be honest and helpful.\n" .
				"- Keep replies concise.\n",
		);

		foreach ( $history as $h ) {
			$messages[] = array(
				'role'    => ( 'assistant' === $h['role'] ) ? 'assistant' : 'user',
				'content' => $h['content'],
			);
		}

		$messages[] = array(
			'role'    => 'user',
			'content' => $user_message,
		);

		$endpoint = 'https://api.openai.com/v1/responses';

		$payload = array(
			'model' => $model,
			'input' => $messages,
			'temperature' => 0.3,
		);


		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 ) {
			$data = json_decode( $body, true );

			$api_message = '';
			$api_type    = '';
			$api_code    = '';

			if ( is_array( $data ) && isset( $data['error'] ) && is_array( $data['error'] ) ) {
				$api_message = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : '';
				$api_type    = isset( $data['error']['type'] ) ? (string) $data['error']['type'] : '';
				$api_code    = isset( $data['error']['code'] ) ? (string) $data['error']['code'] : '';
			}

			// Friendly mapping.
			if ( 401 === $code ) {
				return new \WP_Error(
					'jrt_ai_agent_invalid_key',
					__( 'Invalid API key. Please double-check your key in JRT AI Agent settings.', 'jrt-ai-agent' )
				);
			}

			if ( 429 === $code ) {
				// Quota/billing issue.
				if ( 'insufficient_quota' === $api_code || 'insufficient_quota' === $api_type ) {
					return new \WP_Error(
						'jrt_ai_agent_insufficient_quota',
						__( 'Your OpenAI account has no available credits or you reached your monthly spend limit. Please check your OpenAI billing/usage and try again.', 'jrt-ai-agent' )
					);
				}

				// Generic rate limiting.
				return new \WP_Error(
					'jrt_ai_agent_rate_limited',
					__( 'Too many requests right now. Please try again in a moment.', 'jrt-ai-agent' )
				);
			}

			if ( $code >= 500 ) {
				return new \WP_Error(
					'jrt_ai_agent_provider_down',
					__( 'AI service is temporarily unavailable. Please try again later.', 'jrt-ai-agent' )
				);
			}

			// Fallback (sanitized)
			$fallback = $api_message ? wp_strip_all_tags( $api_message ) : wp_strip_all_tags( $body );

			return new \WP_Error(
				'jrt_ai_agent_api_error',
				sprintf(
					/* translators: 1: HTTP status code */
					__( 'AI request failed (HTTP %1$d). Please try again.', 'jrt-ai-agent' ),
					$code
				) . ( $fallback ? ' ' . $fallback : '' )
			);
		}


		$data = json_decode( $body, true );
		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'jrt_ai_agent_bad_json', __( 'AI response was not valid JSON.', 'jrt-ai-agent' ) );
		}

		$reply = '';

		if ( isset( $data['output_text'] ) && is_string( $data['output_text'] ) ) {
			$reply = $data['output_text'];
		} elseif ( isset( $data['output'][0]['content'][0]['text'] ) ) {
			$reply = (string) $data['output'][0]['content'][0]['text'];
		}


		$reply = wp_strip_all_tags( $reply );

		if ( empty( $reply ) ) {
			return new \WP_Error( 'jrt_ai_agent_empty_reply', __( 'AI returned an empty response.', 'jrt-ai-agent' ) );
		}

		return array(
			'reply' => $reply,
			'meta'  => array(
				'context_mode'      => $context_mode,
				'policy_available'  => $has_policy_pages ? 'yes' : 'no',
				'site_available'    => $site_available ? 'yes' : 'no',
				'woo_available'     => $woo_available ? 'yes' : 'no',
			),
		);
	}

	/**
	 * @param string $user_message
	 * @param array<int, array{role:string,content:string}> $history
	 * @return array<string,mixed>|\WP_Error
	 */
	private function reply_with_gemini( string $user_message, array $history = array() ) {
		$api_key = (string) get_option( Settings::OPT_GEMINI_API_KEY, '' );
		$model   = (string) get_option( Settings::OPT_GEMINI_MODEL, 'gemini-1.5-flash-latest' );

		if ( empty( $api_key ) ) {
			return new \WP_Error(
				'jrt_ai_agent_missing_key',
				__( 'Gemini API key is not configured. Please set it in Settings → JRT AI Agent.', 'jrt-ai-agent' )
			);
		}

		// Build a single text prompt from system + context + history.
		// Gemini’s API accepts "contents" with parts; simplest is text-only.
		$system_prompt = (string) get_option(
			Settings::OPT_SYSTEM_PROMPT,
			'You are a helpful support assistant for this website. Be concise and friendly.'
		);

		$context_mode = (string) get_option( Settings::OPT_CONTEXT_MODE, 'policy_and_site' );

		$policy_text  = $this->policy_context->get_policy_context_text();
		$site_enabled = ( 'yes' === (string) get_option( Settings::OPT_SITE_CONTEXT_ENABLED, 'yes' ) );
		$site_types   = get_option( Settings::OPT_SITE_CONTEXT_TYPES, array( 'page', 'post' ) );
		$site_limit   = absint( get_option( Settings::OPT_SITE_CONTEXT_LIMIT, 5 ) );

		$allow_site = ( 'policy_and_site' === $context_mode || 'site_wide' === $context_mode );
		$site_text  = ( $allow_site && $site_enabled )
			? $this->site_context->get_site_context_text( $user_message, $site_types, $site_limit )
			: "Site content context:\n- Not used in this mode.\n";

		$woo_enabled = ( 'yes' === (string) get_option( Settings::OPT_WOO_CONTEXT_ENABLED, 'no' ) );
		$woo_text    = ( $woo_enabled )
			? $this->woo_context->get_product_context_text( $user_message, absint( get_option( Settings::OPT_WOO_CONTEXT_LIMIT, 5 ) ) )
			: "Optional store products context:\n- Not enabled.\n";

		$mode_instructions = $this->get_mode_instructions( $context_mode );

		$history_lines = array();
		foreach ( $history as $h ) {
			$role = ( 'assistant' === $h['role'] ) ? 'Assistant' : 'User';
			$history_lines[] = $role . ': ' . $h['content'];
		}

		$prompt =
			$system_prompt . "\n\n" .
			$mode_instructions . "\n\n" .
			$policy_text . "\n" .
			$site_text . "\n" .
			$woo_text . "\n\n" .
			( $history_lines ? "Conversation so far:\n" . implode( "\n", $history_lines ) . "\n\n" : '' ) .
			"User: " . $user_message . "\n" .
			"Assistant:";

		// Gemini endpoint (Generative Language API)
		$endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent?key=' . rawurlencode( $api_key );

		$payload = array(
			'contents' => array(
				array(
					'parts' => array(
						array( 'text' => $prompt ),
					),
				),
			),
		);

		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body' => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 ) {
			$data = json_decode( $body, true );
			$msg  = '';

			if ( is_array( $data ) && isset( $data['error']['message'] ) ) {
				$msg = (string) $data['error']['message'];
			}

			$msg = $msg ? ' ' . wp_strip_all_tags( $msg ) : '';
			
			return new \WP_Error(
				'jrt_ai_agent_api_error',
				sprintf(
					/* translators: 1: HTTP status code */
					__( 'Gemini request failed (HTTP %1$d).', 'jrt-ai-agent' ),
					$code
				) . $msg
			);
		}


		$data = json_decode( $body, true );
		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'jrt_ai_agent_bad_json', __( 'AI response was not valid JSON.', 'jrt-ai-agent' ) );
		}

		// Typical Gemini response: candidates[0].content.parts[0].text
		$reply = '';
		if ( isset( $data['candidates'][0]['content']['parts'][0]['text'] ) ) {
			$reply = (string) $data['candidates'][0]['content']['parts'][0]['text'];
		}

		$reply = wp_strip_all_tags( $reply );

		if ( empty( $reply ) ) {
			return new \WP_Error( 'jrt_ai_agent_empty_reply', __( 'AI returned an empty response.', 'jrt-ai-agent' ) );
		}

		return array(
			'reply' => $reply,
			'meta'  => array(
				'provider' => 'gemini',
				'model'    => $model,
			),
		);
	}

	
	private function get_mode_instructions( string $mode ) : string {
		if ( 'policy_only' === $mode ) {
			return "Mode rules (Policy pages only):\n- Prefer policy pages context for answers.\n- If policy pages do not contain the answer, say you do not have enough info and ask 1 follow-up question.\n";
		}

		if ( 'site_wide' === $mode ) {
			return "Mode rules (Site-wide):\n- Use site content context to answer questions about this website.\n- If the answer is not in the provided context, ask 1 follow-up question.\n";
		}

		return "Mode rules (Policy + Site search):\n- Use policy pages for policies/terms.\n- Use site content context for general site questions.\n- If missing, ask 1 follow-up question.\n";
	}

}
