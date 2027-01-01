<?php
/**
 * Phone and tablet menu: a full-screen sheet opened by the header's menu button.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;
?>
<dialog id="lin-drawer" class="lin-drawer" aria-label="<?php esc_attr_e( 'Menu', 'lin' ); ?>">
	<div class="lin-drawer__top">
		<?php echo lin_logo( true, '' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in lin_logo(). ?>
		<button type="button" class="lin-drawer__close" aria-label="<?php esc_attr_e( 'Close menu', 'lin' ); ?>"><?php echo lin_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<div class="lin-drawer__body">
		<?php
		wp_nav_menu(
			array(
				'theme_location'       => 'mobile_menu',
				'container'            => 'nav',
				'container_class'      => 'lin-drawer__nav',
				'container_aria_label' => __( 'Site Navigation', 'lin' ),
				'menu_class'           => 'lin-drawer__menu',
				'menu_id'              => 'ast-hf-mobile-menu',
				'depth'                => 2,
				'fallback_cb'          => false,
				'walker'               => new Lin_Nav_Walker(),
			)
		);
		if ( lin_site( 'town' ) ) :
			?>
			<p class="lin-drawer__line">
				<?php
				/* translators: %s: town name. */
				echo esc_html( sprintf( __( 'Your local guide to %s', 'lin' ), lin_site( 'town' ) ) );
				?>
			</p>
		<?php endif; ?>
	</div>
</dialog>
