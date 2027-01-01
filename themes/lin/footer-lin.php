<?php
/**
 * lin's page shell, bottom half: from the end of #content to </html> (inc/shell.php).
 *
 * The same markup as Astra 4.14.0's footer.php (GPL), and the same hook names.
 * Used only when lin_shell_on(); otherwise lin_get_footer() loads Astra's.
 *
 * @package lin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

?>
<?php do_action( 'astra_content_bottom' ); ?>
	</div> <!-- ast-container -->
	</div><!-- #content -->
<?php
	do_action( 'astra_content_after' );

	do_action( 'astra_footer_before' );

	do_action( 'astra_footer' );

	do_action( 'astra_footer_after' );
?>
	</div><!-- #page -->
<?php
	do_action( 'astra_body_bottom' );
	wp_footer();
?>
	</body>
</html>
