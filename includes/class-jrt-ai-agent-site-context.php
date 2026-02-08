<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Site_Context {

	/**
	 * @param string        $query
	 * @param string[]|mixed $post_types
	 * @param int           $limit
	 * @return string
	 */
	public function get_site_context_text( string $query, $post_types, int $limit = 5 ) : string {
		$types = array( 'page', 'post' );

		if ( is_array( $post_types ) && ! empty( $post_types ) ) {
			$types = array();
			foreach ( $post_types as $t ) {
				$key = sanitize_key( (string) $t );
				if ( '' !== $key ) {
					$types[] = $key;
				}
			}
			if ( empty( $types ) ) {
				$types = array( 'page', 'post' );
			}
		}

		$limit = max( 1, min( 10, $limit ) );

		$args = array(
			'post_type'      => $types,
			'post_status'    => 'publish',
			's'              => $query,
			'posts_per_page' => $limit,
			'no_found_rows'  => true,
			'orderby'        => 'relevance',
		);

		$q = new \WP_Query( $args );

		if ( ! $q->have_posts() ) {
			return "Site content context:\n- No matching content found.\n";
		}

		$lines   = array();
		$lines[] = 'Site content context (relevant pages/posts):';

		foreach ( $q->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$title = get_the_title( $post );
			$link  = get_permalink( $post );

			$content = (string) $post->post_content;
			if ( '' === $content ) {
				$content = (string) $post->post_excerpt;
			}

			$content = wp_strip_all_tags( do_shortcode( $content ) );
			$content = preg_replace( '/\s+/', ' ', $content );
			$content = trim( (string) $content );

			if ( '' === $content ) {
				continue;
			}

			$content = wp_trim_words( $content, 70 );

			$lines[] = sprintf( "- %s | %s | %s", $title, $link, $content );
		}

		wp_reset_postdata();

		return implode( "\n", $lines ) . "\n";
	}
}
