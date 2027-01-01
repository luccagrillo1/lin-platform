<?php
/**
 * Page sponsor slot (0.84.0): the business-card-sized ad at the top of the
 * Events calendar and the Jobs board. Plan: docs/plans/LIN_Sponsorships_Plan.md.
 * Since 0.85.0 it's a tilted card stack at the right of the page header.
 *
 * One card at a time (decision 2026-12-19). The first card is always the
 * site's own "Sponsor this page" card, and it stays in the rotation after spots
 * sell, so up to 4 cards rotate: it plus 3 sponsors. Sponsors follow it in a
 * random order on each load, so no sponsor is always last.
 *
 * Without JS the first card stays on top. With reduced motion there's no
 * auto-rotation, but the dots still switch cards.
 *
 * Callers: lis-events templates/calendar.php (events), work-hub.php (jobs).
 * Both check function_exists() so either plugin works without the other.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'lis_sponsor_slot', 'lis_directory_sponsor_slot_shortcode' );

/** [lis_sponsor_slot placement="events"] — the same slot, for any other page. */
function lis_directory_sponsor_slot_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'placement' => '' ), $atts, 'lis_sponsor_slot' );
	return lis_directory_render_sponsor_slot( sanitize_key( $atts['placement'] ) );
}

/** URL of the sponsor offer page for a placement, or ''. */
function lis_directory_sponsor_page_url( $placement = '' ) {
	$page_id = (int) get_option( 'lis_directory_sponsor_page_id' );
	if ( ! $page_id || 'publish' !== get_post_status( $page_id ) ) {
		return '';
	}
	$url = get_permalink( $page_id );
	return ( $placement && lis_directory_is_sponsor_placement( $placement ) ) ? add_query_arg( 'placement', $placement, $url ) : $url;
}

/** Word for the slot caption: "Events calendar" → "Calendar sponsors". */
function lis_directory_sponsor_caption( $placement ) {
	$captions = apply_filters( 'lis_directory_sponsor_captions', array(
		'events' => 'Calendar sponsors',
		'jobs'   => 'Jobs board sponsors',
	) );
	return $captions[ $placement ] ?? 'Sponsors';
}

/** Caption under the stack while a sponsor's card is on top: "Calendar sponsor". */
function lis_directory_sponsor_caption_one( $placement ) {
	$captions = apply_filters( 'lis_directory_sponsor_captions_one', array(
		'events' => 'Calendar sponsor',
		'jobs'   => 'Jobs sponsor',
	) );
	return $captions[ $placement ] ?? 'Sponsor';
}

/**
 * The slot's HTML for a placement, or '' when it's switched off (admins still
 * see it, marked as a preview).
 *
 * 0.85.0: a card stack, like the Local Directory's photo stack. The cards sit
 * tilted on top of each other at the right of the page header; the top one is
 * the one showing, and every few seconds it slides off and tucks in at the
 * back. With fewer than 3 cards, dashed "your card here" blanks fill the stack.
 * Without JS the house card sits on top and the others are inert; with JS the
 * stack starts on a random card (0.87.6, see sponsor-slot.js).
 */
function lis_directory_render_sponsor_slot( $placement ) {
	if ( ! lis_directory_is_sponsor_placement( $placement ) ) {
		return '';
	}
	$enabled = lis_directory_sponsor_slots_enabled();
	$preview = ! $enabled && current_user_can( 'manage_options' );
	if ( ! $enabled && ! $preview ) {
		return '';
	}

	$cards = array(
		array(
			'html' => lis_directory_render_sponsor_house_card( $placement ),
			'name' => '',
		),
	);
	$sponsors = lis_directory_get_active_sponsors( $placement, true );
	shuffle( $sponsors );
	foreach ( $sponsors as $sponsor_id ) {
		$card = lis_directory_render_sponsor_card( $sponsor_id );
		if ( '' !== $card ) {
			$cards[] = array(
				'html' => $card,
				'name' => get_the_title( (int) get_post_meta( $sponsor_id, '_lis_sp_listing_id', true ) ),
			);
		}
	}

	wp_enqueue_script( 'lis-directory-sponsor-slot', LIS_DIRECTORY_URL . 'assets/js/sponsor-slot.js', array(), LIS_DIRECTORY_VERSION, true );

	$count   = count( $cards );
	$caption = lis_directory_sponsor_caption( $placement );
	$one     = lis_directory_sponsor_caption_one( $placement );
	$ghosts  = max( 0, 3 - $count );
	ob_start();
	?>
	<div class="lis-sponsor-slot" data-lis-sponsor-slot data-interval="6000" data-caption-house="<?php echo esc_attr( 'Sponsor this page' ); ?>" data-caption-one="<?php echo esc_attr( $one ); ?>" role="region" aria-roledescription="carousel" aria-label="<?php echo esc_attr( $caption ); ?>">
		<div class="lis-sponsor-slot__stack">
			<?php foreach ( $cards as $i => $card ) : ?>
				<div class="lis-sponsor-slot__slide<?php echo 0 === $i ? ' is-current' : ''; ?>" data-lis-sponsor-slide data-pos="<?php echo (int) $i; ?>" data-name="<?php echo esc_attr( $card['name'] ); ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( ( $i + 1 ) . ' of ' . $count ); ?>"<?php echo 0 === $i ? '' : ' inert'; ?>>
					<?php echo $card['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped markup below. ?>
				</div>
			<?php endforeach; ?>
			<?php for ( $g = 0; $g < $ghosts; $g++ ) : ?>
				<div class="lis-sponsor-slot__ghost" data-pos="<?php echo (int) ( $count + $g ); ?>" aria-hidden="true"><span>Your card here</span></div>
			<?php endfor; ?>
		</div>
		<div class="lis-sponsor-slot__foot">
			<span class="lis-sponsor-slot__caption" data-lis-sponsor-caption aria-live="off">Sponsor this page</span>
			<?php if ( $count > 1 ) : ?>
				<span class="lis-sponsor-slot__dots" data-lis-sponsor-dots hidden>
					<?php for ( $i = 0; $i < $count; $i++ ) : ?>
						<button type="button" class="lis-sponsor-slot__dot" data-lis-sponsor-dot="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( 'Show card ' . ( $i + 1 ) ); ?>" aria-pressed="<?php echo 0 === $i ? 'true' : 'false'; ?>"></button>
					<?php endfor; ?>
				</span>
			<?php endif; ?>
		</div>
		<?php if ( $preview ) : ?>
			<p class="lis-sponsor-slot__preview">Admin preview. Visitors don't see this until it's switched on in Sponsor Settings.</p>
		<?php endif; ?>
	</div>
	<?php
	return lis_directory_get_sponsor_slot_styles_once() . ob_get_clean();
}

/** The site's own "Sponsor this page" card. */
function lis_directory_render_sponsor_house_card( $placement ) {
	$left  = lis_directory_sponsor_spots_left( $placement );
	$total = lis_directory_sponsor_spots( $placement );
	$url   = lis_directory_sponsor_page_url( $placement );
	$tag   = $url ? 'a' : 'div';
	$line  = $left > 0
		? sprintf( '%1$d of %2$d spots open', $left, $total )
		: sprintf( 'All %d spots are taken', $total );
	ob_start();
	?>
	<<?php echo esc_html( $tag ); ?> class="lis-sponsor-card lis-sponsor-card--house"<?php echo $url ? ' href="' . esc_url( $url ) . '"' : ''; ?>>
		<span class="lis-sponsor-card__kicker">Sponsor this page</span>
		<span class="lis-sponsor-card__title">Your business card here</span>
		<span class="lis-sponsor-card__line"><?php echo esc_html( $line ); ?></span>
		<?php if ( $url ) : ?>
			<span class="lis-sponsor-card__cta">See how &rarr;</span>
		<?php endif; ?>
	</<?php echo esc_html( $tag ); ?>>
	<?php
	return ob_get_clean();
}

/** One sponsor's card: their listing's business-card image, linked to the listing. '' without an image. */
function lis_directory_render_sponsor_card( $sponsor_id ) {
	$listing_id = (int) get_post_meta( $sponsor_id, '_lis_sp_listing_id', true );
	$card_id    = $listing_id ? lis_directory_listing_business_card_id( $listing_id ) : 0;
	if ( ! $card_id ) {
		return '';
	}
	$name = get_the_title( $listing_id );
	$img  = wp_get_attachment_image( $card_id, 'large', false, array(
		'class'   => 'lis-sponsor-card__img',
		'alt'     => $name . ' business card',
		'loading' => 'lazy',
		'sizes'   => '350px',
	) );
	if ( ! $img ) {
		return '';
	}
	return '<a class="lis-sponsor-card lis-sponsor-card--sponsor" href="' . esc_url( get_permalink( $listing_id ) ) . '">' . $img . '</a>';
}

/** Inline once per request, like the other card styles (shortcodes run after wp_head). */
function lis_directory_get_sponsor_slot_styles_once() {
	static $printed = false;
	if ( $printed ) {
		return '';
	}
	$printed  = true;
	$css_path = LIS_DIRECTORY_PATH . 'assets/css/sponsor-slot.css';
	if ( ! file_exists( $css_path ) ) {
		return '';
	}
	return '<style id="lis-sponsor-slot-style">' . file_get_contents( $css_path ) . '</style>'; // phpcs:ignore -- static local asset.
}
