<?php
/**
 * Site header: logo, menu, search, cart, account, phone menu button.
 *
 * One bar for every width; the stylesheet decides what shows. See
 * inc/header-footer.php for the ids and classes plugins rely on.
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

$lin_over = lin_header_is_over();
?>
<header id="masthead" class="site-header lin-header<?php echo $lin_over ? ' lin-header--over' : ''; ?>" itemscope itemtype="https://schema.org/WPHeader">
	<div id="ast-mobile-header" class="lin-header__bar">
		<a class="lin-header__logo<?php echo lin_site( $lin_over ? 'logo_dark' : 'logo' ) ? '' : ' lin-header__logo--text'; ?> site-branding" href="<?php echo esc_url( lin_site( 'url' ) ); ?>" rel="home"><?php echo lin_logo( $lin_over, lin_site( 'name' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in lin_logo(). ?></a>
		<?php
		wp_nav_menu(
			array(
				'theme_location'       => 'primary',
				'container'            => 'nav',
				'container_class'      => 'lin-nav',
				'container_aria_label' => __( 'Primary Site Navigation', 'lin' ),
				'menu_class'           => 'lin-nav__list',
				'menu_id'              => 'lin-nav-list',
				'depth'                => 2,
				'fallback_cb'          => false,
				'walker'               => new Lin_Nav_Walker(),
			)
		);
		?>
		<div class="lin-header__tools">
			<a class="lin-header__search astra-search-icon lis-m-search-btn" href="<?php echo esc_url( home_url( '/?s=' ) ); ?>" aria-label="<?php esc_attr_e( 'Search', 'lin' ); ?>"><?php echo lin_icon( 'search' ) . lin_icon( 'search-line' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php
			$lin_cart = lin_header_cart_link();
			if ( $lin_cart ) {
				echo '<div class="lin-header__cart ast-header-woo-cart">' . $lin_cart . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			?>
			<div class="lin-header__account ast-header-account-wrap">
				<?php if ( is_user_logged_in() ) : ?>
					<a class="ast-header-account-link" href="<?php echo esc_url( lin_site( 'account_url', home_url( '/account/' ) ) ); ?>" aria-label="<?php esc_attr_e( 'Account', 'lin' ); ?>"><?php echo get_avatar( get_current_user_id(), 96, '', '' ); ?></a>
				<?php else : ?>
					<a class="ast-header-account-link" href="<?php echo esc_url( wp_login_url( home_url( $GLOBALS['wp']->request ) ) ); ?>"><?php esc_html_e( 'Sign in', 'lin' ); ?></a>
				<?php endif; ?>
			</div>
			<button type="button" class="lin-header__menu" aria-label="<?php esc_attr_e( 'Main menu', 'lin' ); ?>" aria-haspopup="dialog" aria-expanded="false" aria-controls="lin-drawer"><?php echo lin_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
	</div>
</header>
