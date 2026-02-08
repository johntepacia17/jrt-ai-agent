<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Policy_Context {

	/**
	 * @return string
	 */
	public function get_policy_context_text() : string {
		$page_ids = get_option( Settings::OPT_POLICY_PAGES, array() );

		if ( ! is_array( $page_ids ) || empty( $page_ids ) ) {
			return "Policy pages context:\n- No policy pages selected.\n";
		}

		$snippets = array();
		$snippets[] = "Policy pages context (trusted website information):";

		foreach ( $page_ids as $id ) {
			$page_id = absint( $id );
			if ( $page_id <= 0 ) {
				continue;
			}

			$post = get_post( $page_id );
			if ( ! $post || 'publish' !== $post->post_status ) {
				continue;
			}

			$title = get_the_title( $page_id );
			$link  = get_permalink( $page_id );

			$content = (string) $post->post_content;
			$content = wp_strip_all_tags( do_shortcode( $content ) );
			$content = preg_replace( '/\s+/', ' ', $content );
			$content = trim( (string) $content );

			if ( '' === $content ) {
				continue;
			}

			$content = wp_trim_words( $content, 120 );

			$snippets[] = sprintf( "- %s | %s | %s", $title, $link, $content );
		}

		if ( count( $snippets ) === 1 ) {
			return "Policy pages context:\n- Selected pages had no readable content.\n";
		}

		return implode( "\n", $snippets ) . "\n";
	}
}
