<?php
/**
 * Public shortcodes.
 *
 * [lis_changelog limit="5" version="2.4.0" show_internal="false" type="..."]
 *   Renders published releases. type is accepted for forward-compat (filters by
 *   release_type label) but the core path is version/limit.
 *
 * [lis_version]  ->  v2.12.3  (newest Site Changelog entry; empty when there is none)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Shortcodes {

	public static function init(): void {
		add_shortcode( 'lis_changelog', [ __CLASS__, 'changelog' ] );
		add_shortcode( 'lis_version', [ __CLASS__, 'version' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'maybe_enqueue' ] );
	}

	public static function maybe_enqueue(): void {
		// Lightweight: only register; enqueue on demand from the shortcode.
		wp_register_style( 'lis-cl-public', LIS_CL_URL . 'assets/public.css', [], LIS_CL_VERSION );
	}

	public static function changelog( $atts ): string {
		$atts = shortcode_atts(
			[
				'limit'         => 50,
				'version'       => '',
				'type'          => '',
				'show_internal' => '',
			],
			$atts,
			'lis_changelog'
		);

		wp_enqueue_style( 'lis-cl-public' );

		$args = [ 'limit' => (int) $atts['limit'] ];
		if ( '' !== $atts['version'] ) {
			$args['version'] = $atts['version'];
		}
		if ( '' !== $atts['show_internal'] ) {
			$args['show_internal'] = filter_var( $atts['show_internal'], FILTER_VALIDATE_BOOLEAN );
		}

		return LIS_CL_Releases::render_public( $args );
	}

	public static function version( $atts ): string {
		$v = LIS_CL_Releases::current_version();
		if ( '' === $v ) {
			return '';
		}
		return 'v' . esc_html( $v );
	}
}
