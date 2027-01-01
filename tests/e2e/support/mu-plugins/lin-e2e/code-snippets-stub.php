<?php
/**
 * Stand-ins for Code Snippets 4.2's activate_snippet() / deactivate_snippet(),
 * so flow 23 can run migrations/2026-12-24-login-prompt.php here. They flip
 * `active` in the stand-in {prefix}snippets table lin-e2e-flow23.php makes.
 * Test-only; never shipped.
 */

namespace Code_Snippets;

function activate_snippet( $id, $network = null ) {
	global $wpdb;
	$wpdb->update( $wpdb->prefix . 'snippets', array( 'active' => 1 ), array( 'id' => (int) $id ) );
	return (object) array( 'id' => (int) $id );
}

function deactivate_snippet( $id, $network = null ) {
	global $wpdb;
	$wpdb->update( $wpdb->prefix . 'snippets', array( 'active' => 0 ), array( 'id' => (int) $id ) );
	return (object) array( 'id' => (int) $id );
}
