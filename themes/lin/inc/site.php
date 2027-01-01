<?php
/**
 * lin_site(): the one place the theme reads site-specific values from.
 *
 * Values come from the `lin_site` option (the "Living in Network → Site" screen,
 * deployments plan 6.2). Until that screen exists, lin_site_current_values()
 * reads each value from wherever this site keeps it today, so nothing has to be
 * typed into code or the database first. Once the option is filled in on every
 * site, delete lin_site_current_values().
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

/**
 * A site-specific value, or all of them.
 *
 * Keys: name, short_name, town, region, tagline, address, url, logo, logo_dark,
 * logo_width, logo_height, photo, cta_label, cta_url, facebook_url,
 * instagram_url, account_url, login_url.
 *
 * @param string $key      Which value; '' for the whole array.
 * @param mixed  $fallback Returned when the site has no such value.
 * @return mixed
 */
function lin_site( $key = '', $fallback = '' ) {
	static $site = null;
	if ( null === $site ) {
		$saved = array_filter(
			(array) get_option( 'lin_site', array() ),
			static function ( $value ) {
				return '' !== $value && null !== $value;
			}
		);
		$site  = (array) apply_filters( 'lin_site', array_merge( lin_site_current_values(), $saved ) );
	}
	if ( '' === $key ) {
		return $site;
	}
	return isset( $site[ $key ] ) && '' !== $site[ $key ] ? $site[ $key ] : $fallback;
}

/**
 * Today's values, from WordPress settings and Astra's saved header/footer
 * settings (option `astra-settings`, read as data; Astra need not be running).
 *
 * @return array
 */
function lin_site_current_values() {
	$astra = get_option( 'astra-settings', array() );
	$astra = is_array( $astra ) ? $astra : array();
	$html  = isset( $astra['footer-html-1'] ) ? (string) $astra['footer-html-1'] : '';
	$name  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$logo  = (string) wp_get_attachment_image_url( (int) get_theme_mod( 'custom_logo' ), 'full' );
	$text  = static function ( $pattern ) use ( $html ) {
		return preg_match( $pattern, $html, $m ) ? trim( wp_specialchars_decode( wp_strip_all_tags( $m[1] ), ENT_QUOTES ) ) : '';
	};

	$values = array(
		'name'          => $name,
		'town'          => preg_match( '/^Living in (.+)$/i', $name, $m ) ? $m[1] : '',
		'url'           => home_url( '/' ),
		'tagline'       => $text( '#class="lis-foot-tag"[^>]*>(.*?)</p>#s' ),
		'logo'          => $logo,
		'logo_dark'     => empty( $astra['transparent-header-logo'] ) ? $logo : (string) $astra['transparent-header-logo'],
		'logo_width'    => (int) $text( '#<img[^>]*\bwidth="(\d+)"#' ),
		'logo_height'   => (int) $text( '#<img[^>]*\bheight="(\d+)"#' ),
		'cta_label'     => $text( '#class="lis-foot-cta"[^>]*>(.*?)</a>#s' ),
		'cta_url'       => $text( '#class="lis-foot-cta"[^>]*href="([^"]+)"#' ),
		'facebook_url'  => $text( '#href="(https?://(?:www\.)?facebook\.com/[^"]+)"#' ),
		'instagram_url' => $text( '#href="(https?://(?:www\.)?instagram\.com/[^"]+)"#' ),
		'account_url'   => isset( $astra['header-account-login-link']['url'] ) ? (string) $astra['header-account-login-link']['url'] : '',
	);

	// The photo behind the drawer and the footer. Today its address is written in
	// a code snippet, so it can't be read from a setting; a site without this
	// file gets the plain Pine background.
	$uploads = wp_get_upload_dir();
	$photo   = '/2026/11/lis-guardians-sunset-1600.webp';
	if ( file_exists( $uploads['basedir'] . $photo ) ) {
		$values['photo'] = $uploads['baseurl'] . $photo;
	}
	return $values;
}
