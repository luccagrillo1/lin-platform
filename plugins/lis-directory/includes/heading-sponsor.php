<?php
/**
 * Heading sponsor (0.86.0): the Vendor Showcase holder of a directory heading,
 * shown on that heading. Plan: docs/plans/LIN_Sponsorships_Plan.md, part 2.
 *
 * The heading sponsor IS the Vendor Showcase (decision 2026-12-19): one active
 * business per listing category, already sold and locked on the server
 * (showcase-slots.php, enforcement.php). Nothing new is sold or stored here;
 * this only draws the holder at the top of its heading:
 *
 *   - All Listings filtered to a heading (?lis_category=plumbers),
 *     from lis_directory_render_photo_grid() in directory-pages.php;
 *   - a lis_listing_category term archive (templates/archive-listing.php).
 *
 * The lockup reads "<Heading>" (since 0.86.1; was "<Heading> sponsor") with the
 * "Sponsored" info tooltip, the
 * business's card image (logo, then name only, when there's no card) and a link
 * to its listing. An open heading shows nothing to visitors; admins see a note.
 *
 * Filters: lis_directory_heading_sponsor_enabled (false hides it everywhere),
 * lis_directory_heading_sponsor_holder (swap the vendor shown).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The active Showcase vendor to show on a listing category, or null. Skips the
 * site's own house slot and a vendor with nothing to link to, so a visitor
 * never sees a sponsor lockup that goes nowhere.
 */
function lis_directory_heading_sponsor_holder( $listing_term_id ) {
	$listing_term_id = (int) $listing_term_id;
	$vendor          = ( $listing_term_id && function_exists( 'lis_directory_get_category_showcase_holder' ) )
		? lis_directory_get_category_showcase_holder( $listing_term_id )
		: null;
	if ( $vendor && ( lis_directory_vendor_is_house( $vendor ) || '' === lis_directory_vendor_listing_url( $vendor ) ) ) {
		$vendor = null;
	}
	$vendor = apply_filters( 'lis_directory_heading_sponsor_holder', $vendor, $listing_term_id );
	return ( $vendor instanceof WP_Post ) ? $vendor : null;
}

/**
 * The lockup's HTML for a listing category (term id, slug or WP_Term), or ''.
 */
function lis_directory_render_heading_sponsor( $term ) {
	if ( ! apply_filters( 'lis_directory_heading_sponsor_enabled', true ) ) {
		return '';
	}
	if ( ! ( $term instanceof WP_Term ) ) {
		$term = is_numeric( $term )
			? get_term( (int) $term, 'lis_listing_category' )
			: get_term_by( 'slug', sanitize_title( (string) $term ), 'lis_listing_category' );
	}
	if ( ! ( $term instanceof WP_Term ) || 'lis_listing_category' !== $term->taxonomy ) {
		return '';
	}

	$heading = html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' );
	$vendor  = lis_directory_heading_sponsor_holder( $term->term_id );
	if ( ! $vendor ) {
		return lis_directory_card_admin_hint( sprintf( 'Nobody holds the %s Vendor Showcase slot, so this heading has no sponsor.', $heading ) );
	}

	$name    = html_entity_decode( (string) get_the_title( $vendor ), ENT_QUOTES, 'UTF-8' );
	$url     = lis_directory_vendor_listing_url( $vendor );
	$card_id = lis_directory_vendor_branding_id( $vendor->ID, '_lis_listing_business_card_id', '_lis_pv_business_card_id' );
	$logo_id = $card_id ? 0 : lis_directory_vendor_branding_id( $vendor->ID, '_lis_listing_logo_id', '_lis_pv_logo_color_id' );
	$tip_id  = wp_unique_id( 'lis-hs-tip-' );

	$art = '';
	if ( $card_id ) {
		$art = wp_get_attachment_image( $card_id, 'medium_large', false, array(
			'class'   => 'lis-hs__card',
			'alt'     => '',
			'loading' => 'eager',
			'sizes'   => '180px',
		) );
	} elseif ( $logo_id ) {
		$art = wp_get_attachment_image( $logo_id, 'medium', false, array(
			'class'   => 'lis-hs__logo',
			'alt'     => '',
			'loading' => 'eager',
			'sizes'   => '120px',
		) );
	}

	ob_start();
	?>
	<div class="lis-hs<?php echo $art ? '' : ' lis-hs--plain'; ?>" data-lis-heading-sponsor="<?php echo esc_attr( $term->slug ); ?>">
		<a class="lis-hs__link" href="<?php echo esc_url( $url ); ?>">
			<?php if ( $art ) : ?>
				<span class="lis-hs__art<?php echo $card_id ? ' lis-hs__art--card' : ' lis-hs__art--logo'; ?>" aria-hidden="true"><?php echo $art; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image(). ?></span>
			<?php endif; ?>
			<span class="lis-hs__text">
				<span class="lis-hs__kicker"><?php echo esc_html( $heading ); ?></span>
				<span class="lis-hs__name"><?php echo esc_html( $name ); ?></span>
				<span class="lis-hs__cta">See their page &rarr;</span>
			</span>
		</a>
		<span class="lis-hs__info" tabindex="0" aria-describedby="<?php echo esc_attr( $tip_id ); ?>">
			<span aria-hidden="true">i</span>
			<span class="lis-hs__tip" id="<?php echo esc_attr( $tip_id ); ?>" role="tooltip"><?php echo esc_html( 'Sponsored — this business paid to be featured here.' ); ?></span>
		</span>
	</div>
	<?php
	return lis_directory_get_heading_sponsor_styles_once() . ob_get_clean();
}

/** Inline once per request, like the other card styles (shortcodes run after wp_head). */
function lis_directory_get_heading_sponsor_styles_once() {
	static $printed = false;
	if ( $printed ) {
		return '';
	}
	$printed  = true;
	$css_path = LIS_DIRECTORY_PATH . 'assets/css/heading-sponsor.css';
	if ( ! file_exists( $css_path ) ) {
		return '';
	}
	return '<style id="lis-heading-sponsor-style">' . file_get_contents( $css_path ) . '</style>'; // phpcs:ignore -- static local asset.
}
