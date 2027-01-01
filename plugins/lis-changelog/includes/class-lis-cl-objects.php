<?php
/**
 * Object registry.
 *
 * Tracked object types (currently: LIS Events) register themselves here rather
 * than being hardcoded into the tracker. This is what makes the CPT tracker
 * reusable for any future custom post type without touching its code.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LIS_CL_Objects {

	private static array $registry = [];
	private static bool $booted = false;

	public static function bootstrap(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		do_action( 'lis_cl_register_objects' );
	}

	/**
	 * @param string $key  Internal key, e.g. 'event'.
	 * @param array  $args {
	 *   label, source, post_type, taxonomy, frontend_action, image_meta_key,
	 *   status_map (wp_status => label), watch_meta (meta_key => label).
	 * }
	 */
	public static function register( string $key, array $args ): void {
		$args = wp_parse_args(
			$args,
			[
				'label'           => $key,
				'source'          => $key,
				'post_type'       => '',
				'taxonomy'        => '',
				'frontend_action' => '',
				'image_meta_key'  => '_thumbnail_id',
				'status_map'      => [],
				'watch_meta'      => [],
			]
		);
		self::$registry[ $key ] = $args;
	}

	/** @return array<string,array> */
	public static function all(): array {
		self::bootstrap();
		return self::$registry;
	}

	public static function for_post_type( string $post_type ): ?array {
		foreach ( self::all() as $args ) {
			if ( $args['post_type'] === $post_type && '' !== $post_type ) {
				return $args;
			}
		}
		return null;
	}

	/** All registered post types — used to attach hooks. */
	public static function post_types(): array {
		$types = [];
		foreach ( self::all() as $args ) {
			if ( '' !== $args['post_type'] ) {
				$types[] = $args['post_type'];
			}
		}
		return array_unique( $types );
	}
}
