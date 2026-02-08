<?php
namespace JRT_AI_AGENT;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Woo_Context {

	public function is_active() : bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_products' );
	}

	/**
	 * @param string $query
	 * @param int    $limit
	 * @return string
	 */
	public function get_product_context_text( string $query, int $limit = 5 ) : string {
		if ( ! $this->is_active() ) {
			return "Optional store products context:\n- WooCommerce is not active.\n";
		}

		$limit = max( 1, min( 10, $limit ) );

		$args = array(
			'limit'  => $limit,
			'status' => 'publish',
			'search' => $query,
		);

		$products = wc_get_products( $args );

		if ( empty( $products ) ) {
			return "Optional store products context:\n- No matching products found.\n";
		}

		$lines   = array();
		$lines[] = 'Optional store products context (WooCommerce products):';

		foreach ( $products as $product ) {
			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$title     = $product->get_name();
			$price     = html_entity_decode( wp_strip_all_tags( $product->get_price_html() ) );
			$link      = get_permalink( $product->get_id() );
			$in_stock  = $product->is_in_stock() ? 'yes' : 'no';
			$shortdesc = wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 25 );

			$lines[] = sprintf(
				"- %s | Price: %s | In stock: %s | Link: %s | Notes: %s",
				$title,
				$price,
				$in_stock,
				$link,
				$shortdesc
			);
		}

		return implode( "\n", $lines ) . "\n";
	}
}
