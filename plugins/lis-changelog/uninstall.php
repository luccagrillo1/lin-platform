<?php
/**
 * Uninstall handler — intentionally does NOTHING.
 *
 * The whole point of this plugin is a durable history. Dropping tables on
 * uninstall would defeat it, and an accidental uninstall would be unrecoverable.
 * If you ever truly want to wipe ChangeLog data, do it deliberately in SQL.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// No-op by design. Tables, options, and shadow state are preserved.
