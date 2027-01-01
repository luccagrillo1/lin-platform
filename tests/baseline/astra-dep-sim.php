<?php
// Proof for docs/theme/audits/2026-12-23-astra-dependency.md: runs WordPress's own
// WP_Styles::all_deps() (the code that decides print order) on lin's real queue,
// with and without the astra-theme-css dependency, with and without Astra.
// Needs WordPress's wp-includes (read from staging: ssh lin-staging 'cat htdocs/__wp__/wp-includes/<file>').
// Usage: WP_INCLUDES=/path/to/wp-includes php astra-dep-sim.php
// Stubs for the few WordPress functions WP_Dependencies/WP_Styles touch in all_deps().
function do_action_ref_array(...$a){} function apply_filters($t,$v){return $v;}
function _doing_it_wrong($f,$m,$v){ fwrite(STDERR,"doing_it_wrong: $m\n"); } function __($s){return $s;}
function esc_html($s){return $s;} function wp_get_list_item_separator(){return ", ";} function esc_html__($s){return $s;}
define('ABSPATH',__DIR__.'/');
$inc = rtrim( (string) getenv( 'WP_INCLUDES' ), '/' ) ?: __DIR__;
require "$inc/class-wp-dependency.php"; require "$inc/class-wp-dependencies.php"; require "$inc/class-wp-styles.php";
// Queue in enqueue order, as staging prints it (Astra at priority 1, lin at 9/30/40).
$astra = ['astra-theme-css','astra-menu-animation','woocommerce-layout','woocommerce-smallscreen','woocommerce-general'];
$others = ['wp-block-library','global-styles','wpum-frontend','wcsatt-css','lis-directory-listings','lis-events'];
$lin = ['lin-single-event','lin-about','lin-block-3026','lin-account-tabs','lin-news','lin-single-post','lin-single-listing','lin-job-archive','lin-search','lin-mobile-native'];
function run($with_astra,$lin_dep){
  global $astra,$others,$lin;
  $s=new WP_Styles();
  if($with_astra) foreach($astra as $h){ $s->add($h,"/$h.css"); $s->enqueue($h); }
  foreach(array_slice($others,0,4) as $h){ $s->add($h,"/$h.css"); $s->enqueue($h); }
  // lin-single-event enqueues at priority 9, before the plugins' priority-10 files
  $s->add('lin-single-event','/x.css',$lin_dep&&$with_astra!==null?['astra-theme-css']:[]); $s->enqueue('lin-single-event');
  foreach(array_slice($others,4) as $h){ $s->add($h,"/$h.css"); $s->enqueue($h); }
  foreach(array_slice($lin,1) as $h){ $deps = ($lin_dep && !in_array($h,['lin-search','lin-mobile-native'])) ? ['astra-theme-css'] : []; $s->add($h,"/$h.css",$deps); $s->enqueue($h); }
  $s->all_deps($s->queue);
  return $s->to_do;
}
$a=run(true,true); $b=run(true,false);
echo "Astra active, with dependency:    ".implode(' ',$a)."\n";
echo "Astra active, without dependency: ".implode(' ',$b)."\n";
echo "IDENTICAL: ".($a===$b?'yes':'NO')."\n\n";
$c=run(false,true); $d=run(false,false);
echo "Astra gone, with dependency:    ".implode(' ',$c)."\n";
echo "Astra gone, without dependency: ".implode(' ',$d)."\n";
