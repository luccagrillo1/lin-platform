<?php
// Builds { "<term name as stored>": "<badge markup archive-listing.php prints>" } for every
// lis_listing_category term, by running the plugin's own icon functions against a term list.
// Usage: ssh lin-staging "wp term list lis_listing_category --fields=term_id,slug,name,parent --format=json" > terms.json
//        php category-icon-map.php terms.json > map.json
define( 'ABSPATH', '/' );
foreach ( array( 'add_shortcode', 'add_filter', 'add_action' ) as $f ) { eval( "function $f() {}" ); }
$GLOBALS['T'] = array();
foreach ( json_decode( file_get_contents( $argv[1] ) ) as $t ) { $t->term_id = (int) $t->term_id; $t->parent = (int) $t->parent; $GLOBALS['T'][ $t->term_id ] = $t; }
function get_term( $id ) { return $GLOBALS['T'][ (int) $id ] ?? null; }
function is_wp_error( $x ) { return false; }
function get_ancestors( $id ) { $out = array(); $t = get_term( $id ); while ( $t && $t->parent ) { $out[] = $t->parent; $t = get_term( $t->parent ); } return $out; }
function esc_attr( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8', false ); }
function esc_html( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8', false ); }
require dirname( __DIR__, 2 ) . '/plugins/lis-directory/includes/directory-pages.php';
$map = array();
foreach ( $GLOBALS['T'] as $category ) {
	// Same expression as templates/archive-listing.php.
	$map[ $category->name ] = '<span class="lis-listing-category-badge" title="' . esc_attr( html_entity_decode( $category->name, ENT_QUOTES, 'UTF-8' ) ) . '">' . lis_directory_v2_svg( lis_directory_category_icon_name( $category ), 16 ) . '<span class="lis-listing-category-badge-name">' . esc_html( $category->name ) . '</span></span>';
}
echo json_encode( $map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
