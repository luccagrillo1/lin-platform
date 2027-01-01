<?php
/**
 * lin's page shell, top half: everything up to <div id="content"> (inc/shell.php).
 *
 * The same markup as Astra 4.14.0's header.php (GPL), and the same hook names,
 * fired directly: Astra's astra_*() hook helpers are only do_action() wrappers.
 * Used only when lin_shell_on(); otherwise lin_get_header() loads Astra's.
 *
 * @package lin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?><!DOCTYPE html>
<?php do_action( 'astra_html_before' ); ?>
<html <?php language_attributes(); ?>>
<head>
<?php do_action( 'astra_head_top' ); ?>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php
if ( apply_filters( 'astra_header_profile_gmpg_link', true ) ) {
	?>
	<link rel="profile" href="https://gmpg.org/xfn/11"> 
	<?php
}
?>
<?php wp_head(); ?>
<?php do_action( 'astra_head_bottom' ); ?>
</head>

<body <?php lin_shell_schema_body(); ?> <?php body_class(); ?>>
<?php do_action( 'astra_body_top' ); ?>
<?php wp_body_open(); ?>

<a
	class="skip-link screen-reader-text"
	href="#content">
		<?php echo esc_html( lin_shell_skip_text() ); ?>
</a>

<div
<?php
	echo wp_kses_post( lin_shell_site_attr() );
	?>
>
	<?php
	do_action( 'astra_header_before' );

	do_action( 'astra_header' );

	do_action( 'astra_header_after' );

	do_action( 'astra_content_before' );
	?>
	<div id="content" class="site-content">
		<div class="ast-container">
		<?php do_action( 'astra_content_top' ); ?>
