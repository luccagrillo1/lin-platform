<?php
/**
 * Organizer / Venue / Category archive template (v0.14.0; categories v1.13.0).
 *
 * Routed here by includes/organizer-venue.php's taxonomy_template filter for
 * lis_event_organizer and lis_event_venue term pages, unless the active theme
 * provides its own taxonomy-{taxonomy}.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function_exists( 'lin_get_header' ) ? lin_get_header() : get_header();

$term = get_queried_object();

// "Events by {Organizer}" vs "Events at {Venue}" — different preposition reads
// naturally for a person/group running something versus a place hosting it.
$is_venue        = ( $term->taxonomy === 'lis_event_venue' );
$is_category     = ( $term->taxonomy === 'lis_event_category' );
$decoded_name    = lis_events_decode_entities( $term->name );
if ( $is_category ) {
	$heading       = lis_events_category_heading( $term );
	$empty_message = 'No upcoming ' . strtolower( $decoded_name ) . ' events right now.';
} else {
	$heading       = ( $is_venue ? 'Events at ' : 'Events by ' ) . $decoded_name;
	$empty_message = 'No upcoming events ' . ( $is_venue ? 'at ' : 'by ' ) . $decoded_name . ' right now.';
}

$args = [
	'post_type'      => 'lis_event',
	'post_status'    => 'publish',
	'posts_per_page' => 60,
	'meta_key'       => '_lis_start_unix',
	'orderby'        => 'meta_value_num',
	'order'          => 'ASC',
	'meta_query'     => [
		[
			'key'     => '_lis_end_unix',
			'value'   => time(),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		],
	],
	'tax_query'      => [
		[
			'taxonomy'         => $term->taxonomy,
			'field'            => 'term_id',
			'terms'            => $term->term_id,
			'include_children' => true,
		],
	],
];
$q = new WP_Query( $args );
?>

<div class="lis-term-archive">
	<h1 class="lis-term-archive-title"><?php echo esc_html( $heading ); ?></h1>

	<?php if ( $term->description ) : ?>
		<div class="lis-term-archive-desc"><?php echo wp_kses_post( wpautop( $term->description ) ); ?></div>
	<?php endif; ?>

	<?php if ( $is_category ) : ?>
		<?php
		$cal_url = lis_events_calendar_page_url();
		$webcal  = preg_replace( '#^https?://#', 'webcal://', lis_events_ics_feed_url( $term->slug ) );
		?>
		<p class="lis-term-archive-links">
			<?php if ( $cal_url ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'cats', $term->slug, $cal_url ) ); ?>">See them on the calendar</a> &middot;
			<?php endif; ?>
			<a href="<?php echo esc_url( $webcal, [ 'webcal' ] ); ?>" data-lis-subscribe="ics">Subscribe in your calendar</a>
		</p>
	<?php endif; ?>

	<?php if ( $q->have_posts() ) : ?>
		<div class="lis-events-list">
			<?php
			while ( $q->have_posts() ) {
				$q->the_post();
				include LIS_EVENTS_PATH . 'templates/event-card.php';
			}
			?>
		</div>
	<?php else : ?>
		<p class="lis-events-empty"><?php echo esc_html( $empty_message ); ?></p>
	<?php endif; ?>

	<?php
	$archive_url = lis_events_calendar_page_url();
	if ( $archive_url ) :
		?>
		<p class="lis-term-archive-back">
			<a href="<?php echo esc_url( $archive_url ); ?>">← All events</a>
		</p>
	<?php endif; ?>
</div>

<?php
wp_reset_postdata();
function_exists( 'lin_get_footer' ) ? lin_get_footer() : get_footer();
