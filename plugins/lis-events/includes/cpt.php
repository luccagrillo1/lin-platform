<?php
/**
 * Custom Post Type + Taxonomies for LIS Events.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function lis_events_register_cpt() {
	$labels = [
		'name'                  => 'Events',
		'singular_name'         => 'Event',
		'menu_name'             => 'LIS Events',
		'name_admin_bar'        => 'Event',
		'add_new'               => 'Add New',
		'add_new_item'          => 'Add New Event',
		'new_item'              => 'New Event',
		'edit_item'             => 'Edit Event',
		'view_item'             => 'View Event',
		'all_items'             => 'All Events',
		'search_items'          => 'Search Events',
		'not_found'             => 'No events found.',
		'not_found_in_trash'    => 'No events found in Trash.',
		'featured_image'        => 'Event Image',
		'set_featured_image'    => 'Set event image',
		'remove_featured_image' => 'Remove event image',
		'use_featured_image'    => 'Use as event image',
	];

	$args = [
		'labels'             => $labels,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'menu_position'      => 20,
		'menu_icon'          => 'dashicons-calendar-alt',
		'has_archive'        => 'events',
		'rewrite'            => [
			'slug'       => 'events',
			'with_front' => false,
		],
		'supports'           => [ 'title', 'editor', 'thumbnail', 'author', 'revisions', 'excerpt' ],
		'capability_type'    => 'post',
		'hierarchical'       => false,
		'taxonomies'         => [ 'lis_event_category' ],
	];

	register_post_type( 'lis_event', $args );
}
add_action( 'init', 'lis_events_register_cpt' );

function lis_events_register_taxonomies() {
	$labels = [
		'name'              => 'Event Categories',
		'singular_name'     => 'Event Category',
		'search_items'      => 'Search Categories',
		'all_items'         => 'All Categories',
		'parent_item'       => 'Parent Category',
		'parent_item_colon' => 'Parent Category:',
		'edit_item'         => 'Edit Category',
		'update_item'       => 'Update Category',
		'add_new_item'      => 'Add New Category',
		'new_item_name'     => 'New Category Name',
		'menu_name'         => 'Categories',
	];

	$args = [
		'labels'            => $labels,
		'hierarchical'      => true,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'query_var'         => true,
		'rewrite'           => [ 'slug' => 'event-category' ],
	];

	register_taxonomy( 'lis_event_category', [ 'lis_event' ], $args );
}
add_action( 'init', 'lis_events_register_taxonomies' );
