<?php
/**
 * Move the History page to the `lin` theme (plan §8).
 *
 * Replaces the page's Spectra blocks with core blocks and assigns the
 * templates/history.php template. Same words, same map, same look. The headings
 * and paragraphs were core blocks already and stay exactly as they were.
 *
 *   wp eval-file 2026-12-22-history.php                    dry run
 *   wp eval-file 2026-12-22-history.php apply
 *   wp eval-file 2026-12-22-history.php rollback [apply]   puts the old page back
 *
 * Needs 2026-12-22-activate-lin first. It stops if the page's words or links
 * differ from the ones below (someone edited the page), so no edit is
 * overwritten, and the rollback stops if the page was edited after the migration.
 *
 * Content is written directly (not wp_update_post): from WP-CLI kses would
 * strip markup. The old content and template are kept in an option, plus a
 * revision. Only `apply` writes anything.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lis_args     = isset( $args ) ? (array) $args : array();
$lis_apply    = in_array( 'apply', $lis_args, true );
$lis_rollback = in_array( 'rollback', $lis_args, true );

const LIN_MIG_HI_BACKUP   = 'lin_mig_2026_12_22_history_before';
const LIN_MIG_HI_TEMPLATE = 'templates/history.php';

$lis_new = <<<'HTML'
<!-- wp:group {"align":"full","className":"lin-history-hero","style":{"background":{"backgroundImage":{"url":"{{home}}/wp-content/uploads/2025/08/NM1111_1024x1024-e1756221877126.png","id":3888,"source":"file","title":"NM1111_1024x1024-e1756221877126"},"backgroundSize":"cover","backgroundPosition":"0% 0%","backgroundRepeat":"no-repeat"}}} -->
<div class="wp-block-group alignfull lin-history-hero"><!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">a history of sandpoint</h1>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"lin-history-story"} -->
<div class="wp-block-group alignfull lin-history-story"><!-- wp:heading {"level":4,"style":{"spacing":{"padding":{"top":"0","bottom":"0","left":"0","right":"0"},"margin":{"top":"0","bottom":"0","left":"0","right":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-right:0;margin-bottom:0;margin-left:0;padding-top:0;padding-right:0;padding-bottom:0;padding-left:0">Indigenous Homelands (since time immemorial)</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The Sandpoint area sits within the traditional territories of the&nbsp;<strong>Kalispel (Pend d’Oreille)</strong>&nbsp;people, with long-standing connections to the&nbsp;<strong>Kootenai</strong>&nbsp;and&nbsp;<strong>Coeur d’Alene (Schitsu’umsh)</strong>&nbsp;nations. For countless generations, these communities organized their lives around the rhythms of Lake Pend Oreille, the Pend Oreille and Clark Fork rivers, and the rich forests and meadows that surround them. Seasonal movement—following salmon runs, game migrations, and plant harvests—wove an ecological calendar that linked high country, valley floors, and lakeshore in a single living system. Families built winter villages near reliable food sources and traveled extensive trail networks for trade, ceremony, and diplomacy, connecting the interior Northwest to the Columbia Plateau and the northern Rockies. Place-based knowledge—fishing techniques, canoe routes, controlled burning, and stewardship practices—shaped the landscape in ways still visible today. While the 19th and 20th centuries brought pressures of displacement, disease, and federal policies that disrupted cultural lifeways, the tribes’ relationship to these waters and mountains endures and remains an essential part of Sandpoint’s identity. Contemporary cultural programs, language revitalization, and collaborative resource efforts continue to reaffirm that this region’s story begins—and continues—with Indigenous presence.<a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">First Trading Post (1809)</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Euro-American activity intensified in 1809 when North West Company surveyor&nbsp;<strong>David Thompson</strong>&nbsp;established&nbsp;<strong>Kullyspel House</strong>&nbsp;on the Hope Peninsula, near the Clark Fork delta. More than a single trading post, it represented a pivot point: a bridge between Indigenous trade systems and a fur market rapidly extending across the continent. The post’s operations depended on Indigenous guides, knowledge of river corridors, and existing trade relationships that long predated Europeans. While posts like Kullyspel House recorded inventories of furs and trade goods, their more lasting “ledger” included mapped routes, ethnographic notes, and place names that entered Western cartography. As beaver and other fur-bearing populations came under pressure, trading companies shifted strategies, but the river-lake junction at the heart of present-day Bonner County continued to attract surveyors, missionaries, and travelers. In the decades that followed, journals and surveys by Thompson and others laid a geographic scaffolding that railroads, homesteaders, and town builders would later follow. The fur trade era thus set in motion both economic patterns and cross-cultural dynamics that still echo in regional place names and transportation corridors.<a href="https://www.sandpointonline.com/sandpointmag/sms09/david_thompson.html?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a><a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">Rails, platting &amp; incorporation (1880s–1907)</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>The arrival of the&nbsp;<strong>Northern Pacific</strong>&nbsp;in the early 1880s tethered the lake country to national markets, turning a remote watershed into a strategic logistics node. Rail camps, depots, and sidings drew laborers, merchants, and hoteliers, while local entrepreneurs supplied ties, timber, and food to the burgeoning right-of-way. In&nbsp;<strong>1892</strong>,&nbsp;<strong>L.D. and Ella Mae Farmin</strong>, stationed as Great Northern agents, recognized the commercial promise of a flat, well-situated townsite and platted&nbsp;<strong>Sandpoint</strong>&nbsp;in&nbsp;<strong>1898</strong>. Streets, blocks, and alleys formed a gridded canvas that quickly filled with boarding houses, warehouses, small shops, and mills feeding on the constant churn of rail cars and riverboats. Although early infrastructure was modest—frame buildings, plank sidewalks, and lantern-lit streets—it enabled steady population growth and brought services such as schools, churches, and newspapers. Sandpoint incorporated as a village in&nbsp;<strong>1901</strong>, signaling a stable civic framework with formal governance, and advanced to city status on&nbsp;<strong>January 15, 1907</strong>, reflecting optimism about its economic future. The dual-rail presence also fostered regional rivalries and cooperation, with the town trading on its role as both a junction and a gateway to the north Idaho woods.<a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://www.sandpointonline.com/sandpointmag/sms09/david_thompson.html?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a><a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">Timber boom &amp; “stump ranches” (1900s–1920s)</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>From the turn of the century through the 1920s,&nbsp;<strong>timber</strong>&nbsp;was king. Companies like&nbsp;<strong>Humbird Lumber</strong>&nbsp;assembled vast timberlands and operated large mills whose whistles structured the day and whose payrolls supported an expanding commercial core. Logging crews felled massive cedar and pine, skidded logs to landings, and floated them down tributaries toward Lake Pend Oreille, where booms fed mill ponds and saws. The industry’s scale shaped Sandpoint’s skyline—sawmill stacks, planer sheds, and lumber piles—and its neighborhoods, as workers’ cottages clustered near tramways and rail spurs. After cutting, cleared parcels transformed into&nbsp;<strong>“stump ranches,”</strong>&nbsp;where families coaxed hay, root crops, and small dairies from newly exposed soils, often supplementing incomes with seasonal mill or woods work. This era brought prosperity but also volatility: market swings, fires, and consolidation created boom-and-bust cycles that tested civic resilience. Labor organizing, fraternal societies, and mutual-aid networks emerged alongside baseball clubs, school events, and parades, weaving a social fabric that helped families weather downturns. By the late 1920s, the timber frontier was modernizing, with selective cutting, replanting experiments, and rail improvements signaling a more capital-intensive, less labor-heavy future.<a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://www.sandpointonline.com/sandpointmag/sms09/david_thompson.html?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a><a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">Bridging the water: Long Bridge &amp; rail spans (1908–1981)</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Water both connected and separated Sandpoint from its surroundings, and bridging it changed everything. The first&nbsp;<strong>Long Bridge</strong>&nbsp;opened in&nbsp;<strong>1908</strong>, turning a challenging ferry crossing into a reliable link between Sandpoint and Sagle and tightening the city’s embrace of the US-95 corridor. Subsequent bridges in&nbsp;<strong>1934</strong>&nbsp;and&nbsp;<strong>1956</strong>&nbsp;improved capacity and safety, while the&nbsp;<strong>1981</strong>&nbsp;span accommodated heavier vehicles and growing tourism. Parallel to highway advances, the lake’s long rail causeways and bridges—first laid in the 1880s and upgraded in the early 1900s—cemented Sandpoint’s status as a rail junction, funneling timber, ore, agricultural goods, and later manufactured products across the Northwest. The combination of rail and highway access made Sandpoint a natural hub for distribution, service industries, and, increasingly, visitors drawn by scenery and recreation. Modern upgrades, including a recent parallel rail bridge and ongoing corridor planning, reflect a continued commitment to safety, freight efficiency, and environmental stewardship across a sensitive aquatic landscape. Taken together, these crossings do more than move goods and people; they bind neighborhoods, expand markets, and frame many residents’ daily view of lake, mountains, and sky.<a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">Culture, wartime, and growth (1920s–1940s)</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Culture blossomed with the opening of the&nbsp;<strong>Panida Theater</strong>&nbsp;in&nbsp;<strong>1927</strong>, which brought film, vaudeville, and later community performances into a downtown landmark that still anchors civic life. The Great Depression tested the local economy, yet public works projects and community organizations kept schools open, improved streets, and maintained social support.&nbsp;<strong>World War II</strong>&nbsp;transformed the region when the&nbsp;<strong>Farragut Naval Training Station</strong>&nbsp;rose at the lake’s southern end, training roughly&nbsp;<strong>hundreds of thousands</strong>&nbsp;of recruits and briefly creating one of Idaho’s largest population centers. The base injected new infrastructure, skills, and households into the regional economy; when demobilization came, portions transitioned into parks, camps, and research facilities. The war also catalyzed long-term&nbsp;<strong>naval acoustic research</strong>&nbsp;on Lake Pend Oreille, leveraging its unique depth and quiet environment to advance submarine and sonar science. For Sandpoint, these changes meant new roads, housing, and diversified employment, even as families navigated rationing, enlistment, and the human costs of global conflict. By the late 1940s, the community emerged more connected to national defense, more practiced in large-scale coordination, and better prepared for the postwar era.<a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">Recreation era: lake, slopes &amp; Schweitzer (1963–present)</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>In&nbsp;<strong>1963</strong>, the community-backed opening of&nbsp;<strong>Schweitzer Basin</strong>&nbsp;reframed Sandpoint’s future. With lift-served skiing, an expanding trail network, and later four-season amenities, Schweitzer drew visitors who increasingly stayed to open businesses, telecommute, or retire. Lake Pend Oreille’s glacial depth, sheltered bays, and broad fetch nurtured a parallel recreation economy of boating, fishing, sailing regattas, and lakeside events that harmonized with the town’s arts and dining scene. Through the 1970s and 1980s, small manufacturers and craft producers found advantages in rail access, highway links, and a skilled labor force, further diversifying the local base beyond timber. Festivals, galleries, and live music deepened the destination’s appeal, while conservation efforts balanced access with protection of water quality, wetlands, and wildlife corridors. As outdoor brands, hospitality, and knowledge-economy work gained traction, community leaders invested in trails, marinas, and downtown revitalization to keep the core vibrant year-round. The result is a balanced portfolio: winter and summer tourism, light industry, and professional services all contributing to a resilient regional economy rooted in natural assets and creative energy.<a href="https://www.schweitzer.com/about-us/history?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a><a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">Sandpoint today</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Since the 1980s, Sandpoint has evolved from a timber-and-rail town into a community defined by&nbsp;<strong>outdoor recreation, small-scale manufacturing, the arts, and entrepreneurship</strong>. The downtown’s historic fabric—brick storefronts, the Panida, lake views from the Long Bridge—frames a civic life that blends tradition with innovation. Public investments in parks, pathways, and infrastructure complement private reinvestment in housing, hospitality, and storefronts, while regional transportation (US-95 and multiple rail lines) continues to support both freight and visitor flow. Partnerships with tribal governments, state agencies, and nonprofits increasingly shape decisions on watershed health, wildfire resilience, housing, and responsible growth. The legacy of education and research—spanning maritime acoustics to outdoor skills—adds distinctive threads to the local talent mix. Above all, Sandpoint’s contemporary identity rests on a simple, durable equation: a lake and mountain setting of rare beauty, a welcoming main street, and a community that builds—patiently and together—on the strengths it inherited.<a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://www.schweitzer.com/about-us/history?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a><a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":4,"style":{"spacing":{"margin":{"top":"0","bottom":"0"}}}} -->
<h4 class="wp-block-heading" style="margin-top:0;margin-bottom:0">Sources</h4>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>City of Sandpoint. n.d. “History.”&nbsp;<em>City of Sandpoint</em>. Accessed August 26, 2025.&nbsp;<a href="https://www.sandpointidaho.gov/our-community/page/history">https://www.sandpointidaho.gov/our-community/page/history</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Coeur d’Alene Tribe. n.d. “Our Tribe.” Accessed August 26, 2025.&nbsp;<a href="https://www.cdatribe-nsn.gov/our-tribe/">https://www.cdatribe-nsn.gov/our-tribe/</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Gerke, Billie-Jean. 1994. “Timber Town.”&nbsp;<em>Sandpoint Magazine</em>. PDF. Accessed August 26, 2025.&nbsp;<a href="https://sandpointmagazine.com/wp-content/uploads/2020/11/Timber-Town-By-Billie-Jean-Gerke-S1994.pdf">https://sandpointmagazine.com/wp-content/uploads/2020/11/Timber-Town-By-Billie-Jean-Gerke-S1994.pdf</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>HistoricBridges.org. n.d. “Sandpoint Railroad Bridge (BNSF Railroad).” Accessed August 26, 2025.&nbsp;<a href="https://historicbridges.org/bridges/browser/?bridgebrowser=idaho/sandpointrailroadbridge/">https://historicbridges.org/bridges/browser/?bridgebrowser=idaho/sandpointrailroadbridge/</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Idaho Transportation Department. n.d. “US-95: Long Bridge Project.” Accessed August 26, 2025.&nbsp;<a href="https://itdprojects.idaho.gov/pages/us95-long-bridge">https://itdprojects.idaho.gov/pages/us95-long-bridge</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Kalispel Natural Resource Department. n.d. “Land &amp; History.” Accessed August 26, 2025.&nbsp;<a href="https://knrd.org/land">https://knrd.org/land</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Kalispel Tribe of Indians. n.d. “Our Story.” Accessed August 26, 2025.&nbsp;<a href="https://kalispeltribe.com/our-story">https://kalispeltribe.com/our-story</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Nisbet, Jack. 2009. “A Place to Build a House On.”&nbsp;<em>Sandpoint Magazine</em>, Summer 2009. Accessed August 26, 2025.&nbsp;<a href="https://www.sandpointonline.com/sandpointmag/sms09/david_thompson.html">https://www.sandpointonline.com/sandpointmag/sms09/david_thompson.html</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>Schweitzer. n.d. “Our History.” Accessed August 26, 2025.&nbsp;<a href="https://www.schweitzer.com/about-us/history">https://www.schweitzer.com/about-us/history</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>BNSF Railway. 2022. “Bridging the Gap: Sandpoint Junction Connector.” Accessed August 26, 2025.&nbsp;<a href="https://www.bnsf.com/news-media/railtalk/heritage/sandpoint.html">https://www.bnsf.com/news-media/railtalk/heritage/sandpoint.html</a>.</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>U.S. Navy, Naval Sea Systems Command (NAVSEA). n.d. “Acoustic Research Detachment (Lake Pend Oreille).” Accessed August 26, 2025.&nbsp;<a>https://www.navsea.navy.mil/Home/Warfare-Centers/NUWC-Division-Keyport/Acoustic-Research-Detachment/</a>.<a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://www.schweitzer.com/about-us/history?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a><a href="https://www.sandpointidaho.gov/our-community/page/history" target="_blank" rel="noreferrer noopener"></a><a href="https://kalispeltribe.com/our-story?utm_source=chatgpt.com" target="_blank" rel="noreferrer noopener"></a></p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->
HTML;
$lis_new = str_replace( '{{home}}', untrailingslashit( home_url() ), $lis_new );

/** The words a visitor reads, without markup or spacing. */
function lin_mig_hi_words( $html ) {
	$html = preg_replace( array( '#<!--.*?-->#s', '#<[^>]+>#' ), ' ', $html );
	$html = html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return trim( preg_replace( '/[\s\x{00A0}]+/u', ' ', $html ) );
}

/** Links on the page, in order. */
function lin_mig_hi_links( $html ) {
	preg_match_all( '#<a\s[^>]*href="([^"]+)"#', preg_replace( '#<!--.*?-->#s', '', $html ), $m );
	return $m[1];
}

$lis_page = get_page_by_path( 'history', OBJECT, 'page' );
if ( ! $lis_page ) {
	WP_CLI::error( 'No page at /history/.' );
}
$lis_id       = $lis_page->ID;
$lis_old      = $lis_page->post_content;
$lis_template = (string) get_post_meta( $lis_id, '_wp_page_template', true );
WP_CLI::log( 'Site: ' . home_url() . '. History page #' . $lis_id . ', template "' . ( $lis_template ? $lis_template : 'default' ) . '", ' . strlen( $lis_old ) . ' bytes, ' . substr_count( $lis_old, '<!-- wp:uagb/' ) . ' Spectra blocks.' );

/** Write content and template, then have Spectra rebuild this page's CSS. */
function lin_mig_hi_write( $id, $content, $template ) {
	global $wpdb;
	wp_save_post_revision( $id );
	$done = $wpdb->update( $wpdb->posts, array( 'post_content' => $content ), array( 'ID' => $id ) );
	if ( false === $done ) {
		WP_CLI::error( 'The database refused the write. Nothing else changed.' );
	}
	update_post_meta( $id, '_wp_page_template', $template );
	delete_post_meta( $id, '_uag_page_assets' );
	delete_post_meta( $id, '_uag_css_file_name' );
	update_option( '__uagb_asset_version', time() );
	clean_post_cache( $id );
	if ( get_post( $id )->post_content !== $content ) {
		WP_CLI::error( 'The saved page differs from what was written. Run "rollback apply".' );
	}
}

if ( $lis_rollback ) {
	$lis_before = get_option( LIN_MIG_HI_BACKUP );
	if ( ! is_array( $lis_before ) ) {
		WP_CLI::log( 'Nothing saved to roll back to: this script never ran here.' );
		return;
	}
	if ( md5( $lis_old ) !== $lis_before['new_md5'] ) {
		WP_CLI::error( 'The page was edited after the migration. Rolling back would drop that edit, so not touching it.' );
	}
	WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'put back the old content (' . strlen( $lis_before['content'] ) . ' bytes) and template.' );
	if ( ! $lis_apply ) {
		WP_CLI::log( 'Dry run: nothing changed. Run again with "rollback apply".' );
		return;
	}
	lin_mig_hi_write( $lis_id, $lis_before['content'], $lis_before['template'] );
	if ( '' === $lis_before['template'] ) {
		delete_post_meta( $lis_id, '_wp_page_template' );
	}
	delete_option( LIN_MIG_HI_BACKUP );
	WP_CLI::success( 'The old History page is back.' );
	return;
}

if ( LIN_MIG_HI_TEMPLATE === $lis_template ) {
	WP_CLI::log( 'Already done: the page uses ' . LIN_MIG_HI_TEMPLATE . '.' );
	return;
}
if ( '' !== $lis_template && 'default' !== $lis_template ) {
	WP_CLI::error( 'The page uses another template (' . $lis_template . '). Not touching it.' );
}
if ( 'lin' !== get_stylesheet() ) {
	if ( $lis_apply ) {
		WP_CLI::error( 'The lin theme is not active. Run 2026-12-22-activate-lin first.' );
	}
	WP_CLI::warning( 'The lin theme is not active yet, so "apply" would stop here.' );
}
if ( ! file_exists( get_theme_root() . '/lin/' . LIN_MIG_HI_TEMPLATE ) ) {
	WP_CLI::error( 'lin/' . LIN_MIG_HI_TEMPLATE . ' is not on this site. Deploy the theme first.' );
}
if ( lin_mig_hi_words( $lis_old ) !== lin_mig_hi_words( $lis_new ) ) {
	WP_CLI::error( 'The page\'s words differ from this script\'s: someone edited it. Not touching it.' );
}
if ( lin_mig_hi_links( $lis_old ) !== lin_mig_hi_links( $lis_new ) ) {
	WP_CLI::error( 'The page\'s links differ from this script\'s. Not touching it.' );
}
if ( substr_count( $lis_old, '<!-- wp:uagb/' ) !== 4 ) {
	WP_CLI::error( 'The page is not built the way this script expects. Not touching it.' );
}
WP_CLI::log( 'Same words (' . str_word_count( lin_mig_hi_words( $lis_new ) ) . ') and same ' . count( lin_mig_hi_links( $lis_new ) ) . ' links in both versions.' );
WP_CLI::log( ( $lis_apply ? 'Doing: ' : 'Would: ' ) . 'replace the Spectra blocks with core blocks (' . strlen( $lis_new ) . ' bytes) and use ' . LIN_MIG_HI_TEMPLATE . '.' );
if ( ! $lis_apply ) {
	WP_CLI::log( 'Dry run: nothing changed. Run again with "apply".' );
	return;
}

update_option(
	LIN_MIG_HI_BACKUP,
	array(
		'content'  => $lis_old,
		'template' => $lis_template,
		'new_md5'  => md5( $lis_new ),
	),
	false
);
lin_mig_hi_write( $lis_id, $lis_new, LIN_MIG_HI_TEMPLATE );
WP_CLI::success( 'History uses lin now. Load /history/ once, then compare it with the baseline.' );
