<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Ajax {

	/**
	 * @var Agent
	 */
	private $agent;

	public function __construct( Agent $agent ) {
		$this->agent = $agent;

		add_action( 'wp_ajax_jrt_ai_agent_chat', array( $this, 'handle_chat' ) );
		add_action( 'wp_ajax_nopriv_jrt_ai_agent_chat', array( $this, 'handle_chat' ) );
	}

	public function handle_chat() : void {
		check_ajax_referer( 'jrt_ai_agent_chat_nonce', 'nonce' );

		// Read message safely without direct $_POST usage.
		$message = filter_input( INPUT_POST, 'message', FILTER_UNSAFE_RAW );
		$message = is_string( $message ) ? sanitize_text_field( wp_unslash( $message ) ) : '';

		if ( '' === $message ) {
			wp_send_json_error(
				array( 'message' => __( 'Message is empty.', 'jrt-ai-agent' ) ),
				400
			);
		}

		$limit = absint( get_option( Settings::OPT_RATE_LIMIT_PER_10M, 20 ) );
		if ( $limit > 0 && $this->is_rate_limited( $limit ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Too many requests. Please try again in a few minutes.', 'jrt-ai-agent' ) ),
				429
			);
		}

		$privacy_disable = ( 'yes' === (string) get_option( Settings::OPT_PRIVACY_DISABLE_STORAGE, 'no' ) );
		$history_enabled = ( 'yes' === (string) get_option( Settings::OPT_HISTORY_ENABLED, 'yes' ) );

		$history = array();

		// Read history safely WITHOUT touching $_POST['history'].
		if ( ! $privacy_disable && $history_enabled ) {
			$input = filter_input_array(
				INPUT_POST,
				array(
					'history' => array(
						'filter' => FILTER_UNSAFE_RAW,
						'flags'  => FILTER_REQUIRE_ARRAY,
					),
				)
			);

			if ( is_array( $input ) && isset( $input['history'] ) && is_array( $input['history'] ) ) {
				$raw_history = wp_unslash( $input['history'] );
				$history     = $this->sanitize_history( $raw_history );
			}
		}

		$result = $this->agent->reply( $message, $history );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'code'    => $result->get_error_code(),
				),
				$this->http_status_from_error( $result )
			);
		}

		wp_send_json_success(
			array(
				'reply' => (string) $result['reply'],
				'meta'  => isset( $result['meta'] ) ? $result['meta'] : array(),
			)
		);
	}

	/**
	 * @param mixed[] $raw_history
	 * @return array<int, array{role:string,content:string}>
	 */
	private function sanitize_history( array $raw_history ) : array {
		$max_turns = absint( get_option( Settings::OPT_HISTORY_MAX_TURNS, 10 ) );
		$max_turns = max( 1, min( 30, $max_turns ) );

		$clean = array();

		foreach ( $raw_history as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$role    = isset( $item['role'] ) ? sanitize_key( (string) $item['role'] ) : '';
			$content = isset( $item['content'] ) ? sanitize_text_field( (string) $item['content'] ) : '';

			if ( '' === $role || '' === $content ) {
				continue;
			}

			if ( 'user' !== $role && 'assistant' !== $role ) {
				continue;
			}

			$clean[] = array(
				'role'    => $role,
				'content' => $content,
			);
		}

		$max_messages = $max_turns * 2;
		if ( count( $clean ) > $max_messages ) {
			$clean = array_slice( $clean, -1 * $max_messages );
		}

		return $clean;
	}

	private function is_rate_limited( int $limit ) : bool {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key = 'jrt_ai_agent_rl_' . md5( $ip );

		$count = (int) get_transient( $key );
		$count++;

		set_transient( $key, $count, 10 * MINUTE_IN_SECONDS );

		return $count > $limit;
	}

	private function http_status_from_error( \WP_Error $err ) : int {
		$code = $err->get_error_code();

		if ( 'jrt_ai_agent_invalid_key' === $code || 'jrt_ai_agent_missing_key' === $code ) {
			return 401;
		}

		if ( 'jrt_ai_agent_rate_limited' === $code || 'jrt_ai_agent_insufficient_quota' === $code ) {
			return 429;
		}

		if ( 'jrt_ai_agent_provider_down' === $code ) {
			return 503;
		}

		return 500;
	}

}
