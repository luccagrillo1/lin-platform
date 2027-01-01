<?php
/**
 * Site footer: brand block, menu columns, copyright line.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

$lin_name   = lin_site( 'name' );
$lin_social = array_filter(
	array(
		'facebook'  => lin_site( 'facebook_url' ),
		'instagram' => lin_site( 'instagram_url' ),
	)
);
$lin_labels = array(
	/* translators: %s: site name. */
	'facebook'  => __( '%s on Facebook', 'lin' ),
	/* translators: %s: site name. */
	'instagram' => __( '%s on Instagram', 'lin' ),
);
?>
<footer id="colophon" class="lin-footer" itemscope itemtype="https://schema.org/WPFooter">
	<div class="lin-footer__inner">
		<div class="lin-footer__brand">
			<?php /* translators: %s: site name. */ ?>
			<a class="lin-footer__logo" href="<?php echo esc_url( lin_site( 'url' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%s home', 'lin' ), $lin_name ) ); ?>"><?php echo lin_logo( true, $lin_name ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in lin_logo(). ?></a>
			<?php if ( lin_site( 'tagline' ) ) : ?>
				<p class="lin-footer__tag"><?php echo esc_html( lin_site( 'tagline' ) ); ?></p>
			<?php endif; ?>
			<?php if ( lin_site( 'address' ) ) : ?>
				<address class="lin-footer__tag"><?php echo nl2br( esc_html( lin_site( 'address' ) ) ); ?></address>
			<?php endif; ?>
			<?php if ( lin_site( 'cta_label' ) && lin_site( 'cta_url' ) ) : ?>
				<a class="lin-footer__cta" href="<?php echo esc_url( lin_site( 'cta_url' ) ); ?>"><?php echo esc_html( lin_site( 'cta_label' ) ); ?></a>
			<?php endif; ?>
			<?php if ( $lin_social ) : ?>
				<div class="lin-footer__social">
					<?php foreach ( $lin_social as $lin_key => $lin_url ) : ?>
						<a class="lin-footer__social-link lin-footer__social-link--<?php echo esc_attr( $lin_key ); ?>" href="<?php echo esc_url( $lin_url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( $lin_labels[ $lin_key ], $lin_name ) ); ?>"></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		$lin_menu = wp_nav_menu(
			array(
				'theme_location' => 'footer_menu',
				'container'      => false,
				'items_wrap'     => '%3$s',
				'depth'          => 1,
				'echo'           => false,
				'fallback_cb'    => false,
				'walker'         => new Lin_Footer_Walker(),
			)
		);
		if ( $lin_menu ) {
			// The walker leaves its last column open.
			echo '<nav class="lin-footer__nav" aria-label="' . esc_attr__( 'Site Navigation: Footer Menu', 'lin' ) . '">' . $lin_menu . '</ul></div></nav>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
		<p class="lin-footer__legal">&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . $lin_name ); ?></p>
	</div>
</footer>
