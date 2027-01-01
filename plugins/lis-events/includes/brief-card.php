<?php
/**
 * Latest Sandpoint Brief card (1.15.0) — [lis_latest_brief].
 *
 * Shows the newest published post in the Sandpoint Brief category whose title
 * starts with "Sandpoint Brief" (the category also holds other posts, like
 * scavenger-hunt clues): a short title ("Week of Nov 9"), its date, the
 * featured image (else the post's first image, else a plain branded panel),
 * the first highlights (the bold lead of each list item) and a link to the
 * post. It's looked up on every page view, so a new Brief shows up as soon as
 * it's published.
 *
 * Attributes: category (slug, default sandpoint-brief), prefix (default
 * "Sandpoint Brief"), highlights (1–5, default 3), more (link text), note
 * (a line at the top of the card in place of the plain green panel, e.g.
 * where the Brief comes from), note_link + note_url (a link after it).
 * With a note, the card shows the post's own image only if it has one.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_shortcode( 'lis_latest_brief', 'lis_events_latest_brief_shortcode' );

/** The newest published Brief post, or null. */
function lis_events_latest_brief_post( $category, $prefix ) {
	$posts = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'category_name'    => $category,
			'posts_per_page'   => 10,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => false,
		)
	);
	foreach ( $posts as $post ) {
		if ( '' === $prefix || 0 === stripos( lis_events_decode_entities( get_the_title( $post ) ), $prefix ) ) {
			return $post;
		}
	}
	return null;
}

/** "Sandpoint Brief: Week of Nov 9, 2026" → "Week of Nov 9". */
function lis_events_brief_short_title( $title, $prefix ) {
	$title = lis_events_decode_entities( $title );
	if ( '' !== $prefix && 0 === stripos( $title, $prefix ) ) {
		$title = ltrim( substr( $title, strlen( $prefix ) ), " \t:–—-" );
	}
	$title = preg_replace( '/,?\s+\d{4}$/', '', $title );
	return '' !== trim( $title ) ? trim( $title ) : $prefix;
}

/** Up to $max highlights: each list item's bold lead, else its first words. */
function lis_events_brief_highlights( $content, $max ) {
	$out = array();
	if ( ! preg_match_all( '#<li[^>]*>(.*?)</li>#is', $content, $items ) ) {
		return $out;
	}
	foreach ( $items[1] as $item ) {
		if ( preg_match( '#^\s*<(strong|b)[^>]*>(.*?)</\1>#is', $item, $m ) ) {
			$text = rtrim( trim( wp_strip_all_tags( $m[2] ) ), '.:' );
		} else {
			$text = wp_trim_words( wp_strip_all_tags( $item ), 12, '…' );
		}
		$text = lis_events_decode_entities( $text );
		if ( '' !== $text ) {
			$out[] = $text;
		}
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/** Featured image, else the first image in the post, else ''. */
function lis_events_brief_image( $post ) {
	$url = (string) get_the_post_thumbnail_url( $post, 'medium_large' );
	if ( ! $url && preg_match( '#<img[^>]+src=["\']([^"\']+)["\']#i', (string) $post->post_content, $m ) ) {
		$url = $m[1];
	}
	return $url;
}

function lis_events_latest_brief_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'category'   => 'sandpoint-brief',
			'prefix'     => 'Sandpoint Brief',
			'highlights' => 3,
			'more'       => 'Read the full Brief',
			'note'       => '',
			'note_link'  => '',
			'note_url'   => '',
		),
		$atts,
		'lis_latest_brief'
	);
	$post = lis_events_latest_brief_post( sanitize_title( $atts['category'] ), (string) $atts['prefix'] );
	if ( ! $post ) {
		return '';
	}
	$link       = get_permalink( $post );
	$title      = lis_events_brief_short_title( get_the_title( $post ), (string) $atts['prefix'] );
	$image      = lis_events_brief_image( $post );
	$highlights = lis_events_brief_highlights( (string) $post->post_content, min( 5, max( 1, (int) $atts['highlights'] ) ) );

	static $css_done = false;
	ob_start();
	if ( ! $css_done ) {
		$css_done = true;
		?>
		<style id="lis-brief-card-css">
		.lis-brief-card { display: flex; flex-direction: column; overflow: hidden; border-radius: 12px; background: var(--lis-surface, #fff); border: 1px solid var(--lis-line, #DEDFD8); box-shadow: 0 10px 28px rgba(22, 40, 31, .08); text-align: left; }
		.lis-brief-media { display: block; aspect-ratio: 1200 / 630; overflow: hidden; background: var(--lis-pine-700, #2C5240); }
		.lis-brief-media img { display: block; width: 100%; height: 100%; object-fit: cover; }
		.lis-brief-media-plain { aspect-ratio: 3 / 1; display: flex; align-items: flex-end; padding: 20px 24px; box-sizing: border-box; color: #fff; font-size: 26px; font-weight: 700; letter-spacing: -.01em; line-height: 1.1; text-decoration: none; background: linear-gradient(135deg, var(--lis-pine-700, #2C5240), var(--lis-pine-900, #16281F)); }
		.lis-brief-body { padding: 20px 24px 24px; display: flex; flex-direction: column; gap: 10px; }
		.lis-brief-card .lis-brief-kicker { margin: 0; font-size: 13px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
		.lis-brief-title { margin: 0; font-size: 24px; line-height: 1.2; }
		.lis-brief-title a { color: inherit; text-decoration: none; }
		.lis-brief-title a:hover, .lis-brief-title a:focus-visible { text-decoration: underline; }
		.lis-brief-highlights { margin: 0; padding-left: 20px; display: grid; gap: 6px; font-size: 16px; line-height: 1.4; }
		.lis-brief-more { font-weight: 600; }
		.lis-brief-card .lis-brief-note { align-self: stretch; width: auto; max-width: none; box-sizing: border-box; margin: 0; padding: 14px 24px; font-size: 15px; line-height: 1.45; background: var(--lis-pine-100, #E4EBE4); border-bottom: 1px solid var(--lis-line, #DEDFD8); }
		.lis-brief-note a { font-weight: 600; white-space: nowrap; }
		</style>
		<?php
	}
	?>
	<article class="lis-brief-card" aria-labelledby="lis-brief-title-<?php echo (int) $post->ID; ?>">
		<?php $note = trim( (string) $atts['note'] ); ?>
		<?php if ( '' !== $note ) : ?>
			<p class="lis-brief-note"><?php echo esc_html( $note ); ?><?php if ( '' !== trim( (string) $atts['note_link'] ) && '' !== trim( (string) $atts['note_url'] ) ) : ?> &middot; <a href="<?php echo esc_url( $atts['note_url'] ); ?>" rel="noopener"><?php echo esc_html( $atts['note_link'] ); ?> &rarr;</a><?php endif; ?></p>
		<?php endif; ?>
		<?php if ( $image ) : ?>
			<a class="lis-brief-media" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url( $image ); ?>" alt="" width="768" height="403" loading="lazy" decoding="async"></a>
		<?php elseif ( '' === $note ) : ?>
			<a class="lis-brief-media lis-brief-media-plain" href="<?php echo esc_url( $link ); ?>" tabindex="-1" aria-hidden="true">Sandpoint Brief</a>
		<?php endif; ?>
		<div class="lis-brief-body">
			<p class="lis-brief-kicker">Latest Brief &middot; <time datetime="<?php echo esc_attr( get_the_date( 'c', $post ) ); ?>"><?php echo esc_html( get_the_date( 'M j, Y', $post ) ); ?></time></p>
			<h3 class="lis-brief-title" id="lis-brief-title-<?php echo (int) $post->ID; ?>"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a></h3>
			<?php if ( $highlights ) : ?>
				<ul class="lis-brief-highlights">
					<?php foreach ( $highlights as $text ) : ?>
						<li><?php echo esc_html( $text ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<a class="lis-brief-more" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $atts['more'] ); ?> &rarr;</a>
		</div>
	</article>
	<?php
	return ob_get_clean();
}
