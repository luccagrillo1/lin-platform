<?php
/**
 * A stand-in for WP-CLI's WP_CLI class, so the E2E suite can run a migration
 * script inside a web request (lin_e2e_run_migration() in ../lin-e2e.php).
 * WP_CLI::error() throws instead of exiting, like WP-CLI stops the script.
 * Test-only; never shipped.
 */

class LIN_E2E_WP_CLI_Error extends Exception {}

class LIN_E2E_WP_CLI {
	/** @var string[] */
	public static $log = array();
}

class WP_CLI {
	public static function log( $msg ) {
		LIN_E2E_WP_CLI::$log[] = (string) $msg;
	}
	public static function warning( $msg ) {
		LIN_E2E_WP_CLI::$log[] = 'Warning: ' . $msg;
	}
	public static function success( $msg ) {
		LIN_E2E_WP_CLI::$log[] = 'Success: ' . $msg;
	}
	public static function error( $msg ) {
		LIN_E2E_WP_CLI::$log[] = 'Error: ' . $msg;
		throw new LIN_E2E_WP_CLI_Error( (string) $msg );
	}
}
