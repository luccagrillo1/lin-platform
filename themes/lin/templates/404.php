<?php
/**
 * The "page not found" page: a heading, one line and a search form.
 *
 * Not named 404.php in the theme's root on purpose (WordPress would use that
 * for every visitor as soon as it deploys): inc/posts.php picks this file only
 * when "404" is in the `lin_blog_lists` option, or with ?lin_404=1 on a staging
 * or local host. WordPress's template hierarchy looks for 404.php in the
 * theme's root folder only, never in templates/.
 *
 * The markup is Astra's 404 layout 1, so Astra's CSS styles it as before.
 * The HTTP status stays 404 (WordPress sets it before templates load). Header,
 * breadcrumb bar and footer still come from Astra (plan §8, step 2).
 *
 * @package lin
 */

defined( 'ABSPATH' ) || exit;

lin_get_header();
?>
	<div id="primary" class="content-area primary">
		<section class="error-404 not-found">
			<div class="ast-404-layout-1">
				<header class="page-header"><h1 class="page-title"><?php esc_html_e( 'This page doesn\'t seem to exist.', 'lin' ); ?></h1></header><!-- .page-header -->
				<div class="page-content">
					<div class="page-sub-title">
						<?php esc_html_e( 'It looks like the link pointing here was faulty. Maybe try searching?', 'lin' ); ?>
					</div>
					<div class="ast-404-search">
						<?php lin_404_search_form(); ?>
					</div>
				</div><!-- .page-content -->
			</div>
		</section><!-- .error-404 -->
	</div><!-- #primary -->
<?php
lin_get_footer();
