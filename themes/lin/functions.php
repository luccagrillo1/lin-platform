<?php
/**
 * Living in Network theme (child of Astra).
 *
 * Plan: docs/plans/LIN_Theme_Migration_Plan.md. Design tokens: theme.json,
 * generated from design/lis-design-system/src/tokens.json. Never edit theme.json by hand.
 *
 * Site-specific values (names, colors, URLs) come from lin_site(), never from
 * this theme's code. A hardcoded town name here is a bug.
 *
 * @package lin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIN_THEME_VERSION', '0.3.22' );

require_once __DIR__ . '/inc/templates.php';
require_once __DIR__ . '/inc/header-footer.php';
require_once __DIR__ . '/inc/shell.php';
require_once __DIR__ . '/inc/setup.php';
require_once __DIR__ . '/inc/palette.php';
require_once __DIR__ . '/inc/scroll-to-top.php';
require_once __DIR__ . '/inc/breadcrumbs.php';
require_once __DIR__ . '/inc/shared-blocks.php';
require_once __DIR__ . '/inc/news.php';
require_once __DIR__ . '/inc/posts.php';
require_once __DIR__ . '/inc/listings.php';
require_once __DIR__ . '/inc/listing-archives.php';
require_once __DIR__ . '/inc/real-estate-listings.php';
require_once __DIR__ . '/inc/jobs.php';
require_once __DIR__ . '/inc/events.php';
require_once __DIR__ . '/inc/search.php';
require_once __DIR__ . '/inc/mobile-native.php';
