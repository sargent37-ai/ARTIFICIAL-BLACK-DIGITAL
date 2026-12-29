<?php
/**
 * v2: Neon Shadows of Veridion storytelling hub.
 * Loaded at the end of setup.php. Uses the v1 helpers, media, pages and menus.
 * Everything created here is normal WordPress content: Posts, Categories, Pages,
 * core Query Loop, Image, Columns and Embed blocks, so it can be edited without code.
 */
if ( ! isset( $ids, $m, $shop ) ) { return; }

$yt_channel = 'https://www.youtube.com/@artificial_black';

/* ---------- v2 media ---------- */
foreach ( array_keys( $ab_remote_assets ) as $ab_name ) {
 if ( preg_match( '/^(char|tri|pulse|yt)-/', $ab_name ) ) {
  $key = preg_replace( '/\.jpg$/', '', $ab_name );
  $m[ $key ] = ab_media( $ab_name, $key, $key );
 }
}

$payload_raw = file_get_contents( '/wordpress/wp-content/ab-assets/v2-content.json' );
$payload = json_decode( $payload_raw, true );

/* ---------- categories ---------- */
$cats = array();
foreach ( array(
	'pulse-news'    => array( 'Pulse News', 'Dispatches and stories from the world of Neon Shadows of Veridion.' ),
	'most-wanted'   => array( 'Most Wanted', 'Citizens officially WANTED by the D.S.T.F. Each post is one character profile.' ),
	'triumvirate'   => array( 'Triumvirate', 'Triumviratus Noctis and the corporate ruling class of Veridion.' ),
	'veridion-lore' => array( 'Veridion Lore', 'Backstory of Veridion: its timeline, factions and origins.' ),
) as $slug => $info ) {
	$term = term_exists( $slug, 'category' );
	if ( ! $term ) { $term = wp_insert_term( $info[0], 'category', array( 'slug' => $slug, 'description' => $info[1] ) ); }
	$cats[ $slug ] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
}
// The default "Uncategorized" category stays for anything uncategorised.

/* ---------- block helpers for v2 ---------- */
function ab_embed_youtube( $id ) {
	$url = 'https://www.youtube.com/watch?v=' . $id;
	$a   = array( 'url' => $url, 'type' => 'video', 'providerNameSlug' => 'youtube', 'responsive' => true, 'className' => 'wp-embed-aspect-16-9 wp-has-aspect-ratio' );
	return '<!-- wp:embed ' . ab_json( $a ) . ' -->' . "\n" . '<figure class="wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper">' . "\n" . $url . "\n" . '</div></figure>' . "\n" . '<!-- /wp:embed -->' . "\n";
}

/** Linked thumbnail card (no autoplay). Opens the video on YouTube in a new tab. */
function ab_video_card( $id, $title, $note = '' ) {
	global $m;
	$href = 'https://www.youtube.com/watch?v=' . $id;
	$key  = 'yt-' . $id;
	$out  = ab_column_open( true );
	if ( ! empty( $m[ $key ][0] ) ) {
		$out .= ab_img( $m[ $key ], $title . ' (YouTube thumbnail)', $href, 'ab-card-image ab-video-thumb' );
	}
	$out .= ab_p( '▶ Watch on YouTube', array( 'className' => 'ab-eyebrow', 'fontSize' => 'small' ) );
	$out .= ab_h( '<a href="' . esc_url( $href ) . '" target="_blank" rel="noopener">' . esc_html( $title ) . '</a>', 3 );
	if ( $note ) { $out .= ab_p( esc_html( $note ), array( 'fontSize' => 'small', 'className' => 'ab-muted' ) ); }
	$out .= ab_column_close();
	return $out;
}
function ab_video_rows( $videos, $per_row = 3 ) {
	$out = '';
	foreach ( array_chunk( $videos, $per_row ) as $row ) {
		$out .= ab_columns_open( 'Video cards' );
		foreach ( $row as $v ) { $out .= ab_video_card( $v[0], $v[1], isset( $v[2] ) ? $v[2] : '' ); }
		$out .= ab_columns_close();
	}
	return $out;
}

/**
 * Core Query Loop filtered by category. New posts in that category appear automatically.
 */
function ab_query_loop( $cat_id, $per_page, $columns, $style = 'landscape', $orderby = 'date', $qid = 1 ) {
	$q = array(
		'queryId' => $qid,
		'query'   => array(
			'perPage' => $per_page, 'pages' => 0, 'offset' => 0, 'postType' => 'post', 'order' => ( 'menu_order' === $orderby ? 'asc' : 'desc' ), 'orderBy' => $orderby,
			'author' => '', 'search' => '', 'exclude' => array(), 'sticky' => '', 'inherit' => false,
			'taxQuery' => array( 'category' => array( (int) $cat_id ) ),
		),
		'align'   => 'wide',
		'className' => 'ab-query ab-query-' . $style,
	);
	$layout = $columns > 1 ? array( 'type' => 'grid', 'columnCount' => $columns ) : array( 'type' => 'default' );
	$out  = '<!-- wp:query ' . ab_json( $q ) . ' --><div class="wp-block-query alignwide ab-query ab-query-' . esc_attr( $style ) . '">';
	$out .= '<!-- wp:post-template ' . ab_json( array( 'layout' => $layout ) ) . ' -->';
	$ratio = ( 'portrait' === $style ) ? '3/4' : '16/9';
	$out .= '<!-- wp:post-featured-image ' . ab_json( array( 'isLink' => true, 'aspectRatio' => $ratio, 'sizeSlug' => 'large' ) ) . ' /-->';
	if ( 'dispatch' === $style ) {
		$out .= '<!-- wp:post-date ' . ab_json( array( 'fontSize' => 'small', 'className' => 'ab-eyebrow' ) ) . ' /-->';
	}
	$out .= '<!-- wp:post-title ' . ab_json( array( 'isLink' => true, 'level' => 3 ) ) . ' /-->';
	$out .= '<!-- wp:post-excerpt ' . ab_json( array( 'excerptLength' => ( 'portrait' === $style ? 22 : 28 ), 'showMoreOnNewLine' => false ) ) . ' /-->';
	$out .= '<!-- /wp:post-template -->';
	$out .= '<!-- wp:query-no-results --><div class="wp-block-query-no-results">' . ab_p( 'No posts in this category yet.' ) . '</div><!-- /wp:query-no-results -->';
	$out .= '</div><!-- /wp:query -->' . "\n";
	return $out;
}

function ab_paragraphs_to_blocks( $paras ) {
	$out = '';
	foreach ( $paras as $p ) {
		$p = trim( $p );
		if ( '' === $p ) { continue; }
		// Short lines that look like headings become H3 blocks.
		$is_heading = ( strlen( $p ) < 70 && ! preg_match( '/[.!?”"]$/u', $p ) && ! preg_match( '/^(Background|Appearance|Personality|Abilities|Role|Affiliation|Title|AKA|Name|Full Name|Alias|Status|Classification|Quote)\b/u', $p ) && preg_match( '/^[\p{Lu}\p{N}\p{So}\p{Sk}“"(\[]/u', $p ) && substr_count( $p, ' ' ) < 10 && ! preg_match( '/:/', $p ) );
		if ( $is_heading ) { $out .= ab_h( esc_html( $p ), 3 ); }
		else { $out .= ab_p( esc_html( $p ) ); }
	}
	return $out;
}

/* ---------- character posts ---------- */
$order = 0;
foreach ( $payload['characters'] as $c ) {
	$order++;
	$content  = ab_eyebrow( esc_html( $c['role'] ) );
	$content .= ab_paragraphs_to_blocks( $c['paras'] );
	$content .= ab_sep();
	$content .= ab_p( 'Profile source: <a href="' . esc_url( $c['source'] ) . '" target="_blank" rel="noopener">artificial.black</a>. Edit this post to expand the profile.', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
	$pid = wp_insert_post( wp_slash( array(
		'post_type'    => 'post',
		'post_status'  => 'publish',
		'post_title'   => $c['name'],
		'post_name'    => $c['slug'],
		'post_content' => $content,
		'post_excerpt' => $c['excerpt'],
		'menu_order'   => $order,
		'post_category' => array( $cats[ $c['cat'] ] ),
	) ) );
	$key = preg_replace( '/\.jpg$/', '', $c['image'] );
	if ( $pid && ! empty( $m[ $key ][0] ) ) { set_post_thumbnail( $pid, $m[ $key ][0] ); }
}

/* ---------- Pulse News and lore posts ---------- */
$fallback = array(
	'lucid-mirror-glitch-causes-citizens-to-see-alternate-selves-in-reflections' => 'tri-banner',
	'triumvirate-enacts-citywide-neural-silence-all-public-thought-feeds-offline-for-9-minutes' => 'tri-banner',
	'explosive-revelations-on-triumvirate-dealings' => 'char-matt-hales',
	'a-timeline-of-veridion-the-world-before-the-fracture' => 'tri-banner',
	'factions-of-veridion-the-forces-behind-the-fracture' => 'living',
	'the-architects-of-veridion-who-built-the-world-after-the-fracture' => 'athletics',
	'dystopian-dress-codes-what-each-veridion-faction-wears' => 'brand',
);
foreach ( $payload['stories'] as $s ) {
	$content = '';
	foreach ( $s['paras'] as $para_index => $para ) {
		if ( isset( $s['linked_paras'][ (string) $para_index ] ) ) {
			$linked = preg_replace_callback( '/\{\{AB_INTERNAL_([a-z0-9-]+)\}\}/', function ( $match ) {
				return esc_url( home_url( '/' . $match[1] . '/' ) );
			}, $s['linked_paras'][ (string) $para_index ] );
			$content .= ab_p( wp_kses( $linked, array( 'a' => array( 'href' => true ) ) ) );
		} else {
			$content .= ab_paragraphs_to_blocks( array( $para ) );
		}
	}
	if ( ! empty( $s['youtube'] ) ) {
		$content .= ab_h( 'Watch the broadcast', 3 );
		$content .= ab_embed_youtube( $s['youtube'] );
	}
	$content .= ab_sep();
	$content .= ab_p( 'Originally published on <a href="' . esc_url( $s['source'] ) . '" target="_blank" rel="noopener">' . esc_html( $s['source_label'] ) . '</a>.', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
	$cat_ids = array();
	foreach ( $s['cats'] as $cs ) { $cat_ids[] = $cats[ $cs ]; }
	$pid = wp_insert_post( wp_slash( array(
		'post_type'     => 'post',
		'post_status'   => 'publish',
		'post_title'    => $s['title'],
		'post_name'     => $s['slug'],
		'post_content'  => $content,
		'post_excerpt'  => $s['excerpt'],
		'post_date'     => $s['date'],
		'post_category' => $cat_ids,
	) ) );
	$key = $s['image'] ? preg_replace( '/\.jpg$/', '', $s['image'] ) : ( isset( $fallback[ $s['slug'] ] ) ? $fallback[ $s['slug'] ] : '' );
	if ( $pid && $key && ! empty( $m[ $key ][0] ) ) { set_post_thumbnail( $pid, $m[ $key ][0] ); }
}

/* ---------- new pages ---------- */
$ids['veridion']   = ab_page( 'Veridion', 'veridion', 'page-no-title' );
$ids['pulse-news'] = ab_page( 'Pulse News', 'pulse-news', 'page-no-title' );
$ids['videos']     = ab_page( 'Videos', 'videos', 'page-no-title' );

/* ---------- video catalogue (real @artificial_black uploads) ---------- */
$vid_story = array(
	array( '5SEPRTW12vU', 'Neon Shadows of Veridion: Rocco' ),
	array( 'jgux05GOfoQ', 'Neon Shadows: Oracle Anomoly' ),
	array( '7xNRRX4YPkU', 'Artificial.Black\'s Neon Shadows of Veridion Archive Fragment' ),
	array( '0AZgfdWj-q4', 'Neon Shadows of Veridion: Dreamloop Drifter' ),
	array( 'UKeyR4sB34k', 'Neon Shadows of Veridion: Kevin, Shane and Robert' ),
	array( '7B07JK61qZM', 'Neon Shadows: Bad News BunBun' ),
	array( 'Pbg6S5M_EvE', 'Neon Shadows: Timeline CoSine Remix (The Great BunBun Escape)' ),
	array( '-Yc6mOOrI_U', 'Neon Shadows: BunBun\'s Bad Day' ),
	array( 'CWfekJ5l_ew', 'Gertie Wolf and the Wolf Pack: Bite the Nite' ),
	array( '_7OkOHqQTdQ', 'Neon Shadows: Nyra VS Proxy' ),
	array( 'lK4GgY7dmyg', 'Neon Shadows: Empire of Fear and Power' ),
);
$vid_rule = array(
	array( '0GcqvDxvenY', 'Neon Shadows: TRIUMVIRATUS NOCTIS' ),
	array( 'kvCmhqgUMxY', 'Neon Shadows: One Tall Iced Diablo With No Ice' ),
	array( 'wL-yyqLWhmE', 'Neon Shadows: Unstoppable Payne' ),
);
$vid_pulse = array(
	array( 'r9ZhzHY1DJY', 'Pulse News Brief #pulse' ),
	array( 'y0LdWp060Vg', 'The Pulse News Live 365' ),
	array( 'y0ArEa-7LMs', 'The Pulse News Live 365 · Veridion Fashion Week broadcast' ),
);
$vid_music = array(
	array( 'eYwEaDk4sBI', '@roccospire Multiversal Music Collection Mix' ),
	array( 'u7NDitkXyCw', 'All The Kings Became Comedians - music video' ),
	array( 'fvUPh3wWddQ', 'Sunny Sings Artificial.Black Theme' ),
	array( 'CondlVljxcc', 'What is Artificial Black?' ),
);

/* ---------- HOME (rebuilt, keeping v1 sections) ---------- */
$hero_attrs = array( 'url' => $m['arrivals'][1], 'id' => $m['arrivals'][0], 'dimRatio' => 80, 'customOverlayColor' => '#000000', 'isUserOverlayColor' => true, 'minHeight' => 88, 'minHeightUnit' => 'vh', 'align' => 'full', 'className' => 'ab-hero', 'layout' => array( 'type' => 'constrained' ) );
$hero  = '<!-- wp:cover ' . ab_json( $hero_attrs ) . ' -->';
$hero .= '<div class="wp-block-cover alignfull ab-hero" style="min-height:88vh"><img class="wp-block-cover__image-background wp-image-' . $m['arrivals'][0] . '" alt="" src="' . esc_url( $m['arrivals'][1] ) . '" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-80 has-background-dim" style="background-color:#000000"></span><div class="wp-block-cover__inner-container">';
$hero .= ab_eyebrow( 'The Neon Shadows of Veridion', 'center' );
$hero .= ab_h( 'Artificially Real', 1, array( 'align' => 'center', 'className' => 'ab-hero-title' ) );
$hero .= ab_p( 'Before there was a store, there was a world. Veridion is the neon-drenched cyberpunk multiverse where artificial.black and Rocco Spire began, and where every drop, dispatch and video comes from.', array( 'align' => 'center', 'className' => 'ab-lead' ) );
$hero .= ab_buttons( array(
	ab_button( 'Enter Veridion', ab_link( 'veridion' ), 'primary' ),
	ab_button( 'Watch the story', ab_link( 'videos' ), 'outline' ),
	ab_button( 'Shop the look', $shop, 'outline', true ),
), true );
$hero .= ab_p( '— we are all artificial —', array( 'align' => 'center', 'className' => 'ab-eyebrow' ) );
$hero .= '</div></div>' . "\n" . '<!-- /wp:cover -->' . "\n";

$narr  = ab_section_open( 'Where it all started', '' );
$narr .= ab_eyebrow( 'Where it all started', 'center' );
$narr .= ab_h( 'From Veridion to the Drop', 2, array( 'align' => 'center' ) );
$narr .= ab_columns_open( 'Story path' );
$narr .= ab_column_open( true );
$narr .= ab_eyebrow( '01 · The world' );
$narr .= ab_h( '<a href="' . esc_url( ab_link( 'veridion' ) ) . '">Veridion</a>', 3 );
$narr .= ab_p( 'A neon-drenched metropolis where timelines intertwine, and every choice can alter reality. Meet the Most Wanted and the Triumvirate, the corporate ruling class.', array( 'fontSize' => 'small' ) );
$narr .= ab_buttons( array( ab_button( 'Lore & characters', ab_link( 'veridion' ), 'outline' ) ) );
$narr .= ab_column_close();
$narr .= ab_column_open( true );
$narr .= ab_eyebrow( '02 · The sound' );
$narr .= ab_h( '<a href="' . esc_url( ab_link( 'music' ) ) . '">Rocco Spire</a>', 3 );
$narr .= ab_p( 'The music of the multiverse. Rocco Spire turns the streets of Veridion into neon-soaked electronic music, released through Multiversal Music.', array( 'fontSize' => 'small' ) );
$narr .= ab_buttons( array( ab_button( 'Listen', ab_link( 'music' ), 'outline' ) ) );
$narr .= ab_column_close();
$narr .= ab_column_open( true );
$narr .= ab_eyebrow( '03 · The artifacts' );
$narr .= ab_h( '<a href="' . esc_url( $shop ) . '" target="_blank" rel="noopener">Merch drops</a>', 3 );
$narr .= ab_p( 'Every piece in the catalog is an artifact from Veridion: designed by machine intelligence, filtered through human intention, and made to be worn.', array( 'fontSize' => 'small' ) );
$narr .= ab_buttons( array( ab_button( 'Shop the drops', ab_link( 'shop' ), 'outline' ) ) );
$narr .= ab_column_close();
$narr .= ab_columns_close();
$narr .= ab_section_close();

$hv  = ab_section_open( 'Watch the story', 'surface' );
$hv .= ab_eyebrow( 'YouTube · @artificial_black', 'center' );
$hv .= ab_h( 'Watch the Story Unfold', 2, array( 'align' => 'center' ) );
$hv .= ab_columns_open( 'Featured video' );
$hv .= ab_column_open( false );
$hv .= ab_embed_youtube( '5SEPRTW12vU' );
$hv .= ab_column_close();
$hv .= ab_column_open( false );
$hv .= ab_h( 'Neon Shadows of Veridion: Rocco', 3 );
$hv .= ab_p( 'The newest chapter from the @artificial_black channel. Videos carry the story of Veridion: its characters, its rulers and its broadcasts.' );
$hv .= ab_buttons( array( ab_button( 'All videos', ab_link( 'videos' ), 'primary' ), ab_button( 'YouTube channel', $yt_channel, 'outline', true ) ) );
$hv .= ab_column_close();
$hv .= ab_columns_close();
$hv .= ab_video_rows( array(
	array( 'jgux05GOfoQ', 'Neon Shadows: Oracle Anomoly' ),
	array( '0AZgfdWj-q4', 'Neon Shadows of Veridion: Dreamloop Drifter' ),
	array( 'UKeyR4sB34k', 'Neon Shadows of Veridion: Kevin, Shane and Robert' ),
), 3 );
$hv .= ab_section_close();

$hp  = ab_section_open( 'Pulse News', '' );
$hp .= ab_eyebrow( 'Dispatches from Veridion', 'center' );
$hp .= ab_h( 'Pulse News', 2, array( 'align' => 'center' ) );
$hp .= ab_p( 'The latest transmissions from the city. Publish a new post in the Pulse News category and it appears here automatically.', array( 'align' => 'center' ) );
$hp .= ab_query_loop( $cats['pulse-news'], 3, 3, 'dispatch', 'date', 11 );
$hp .= ab_buttons( array( ab_button( 'All Pulse News', ab_link( 'pulse-news' ), 'outline' ) ), true );
$hp .= ab_section_close();

$hc  = ab_section_open( 'Characters', 'surface' );
$hc .= ab_eyebrow( 'Most Wanted · Triumviratus Noctis', 'center' );
$hc .= ab_h( 'Faces of Veridion', 2, array( 'align' => 'center' ) );
$hc .= ab_query_loop( $cats['most-wanted'], 4, 4, 'portrait', 'menu_order', 12 );
$hc .= ab_buttons( array( ab_button( 'Meet the Most Wanted', ab_link( 'veridion' ) . '#most-wanted', 'outline' ), ab_button( 'The Triumvirate', ab_link( 'veridion' ) . '#triumvirate', 'outline' ) ), true );
$hc .= ab_section_close();

// v1 sections, unchanged.
$drops  = ab_section_open( 'Featured collections and drops', '' );
$drops .= ab_eyebrow( 'Portal drops', 'center' );
$drops .= ab_h( 'Featured Collections', 2, array( 'align' => 'center' ) );
$drops .= ab_p( 'The latest imported styles from Veridion\'s fashion district. Each card opens that collection on shop.artificial.black.', array( 'align' => 'center' ) );
$drops .= ab_columns_open( 'Collections row 1' );
$drops .= ab_card( $m['zero'], 'ZERO DROP SUPPLY CO.', 'ZERO DROP SUPPLY CO.', 'Built for unstable realities. Denim and utility pieces from Zero Drop Supply Co.', $shop . '/collections/zero-drop-supply-co', 'Enter Zero Drop' );
$drops .= ab_card( $m['brand'], 'Artificial.Black Brand', 'Portal Drops', 'Artificial.Black Brand: designs so new, they are practically from the future.', $shop . '/collections/artificial-black-brand', 'Shop now' );
$drops .= ab_card( $m['rocco'], 'Rocco Spire', 'Rocco Spire', 'Official Rocco Spire merch from the Multiversal Music line.', $shop . '/collections/roccospire', 'Shop Rocco Spire' );
$drops .= ab_card( $m['athletics'], 'Artificial Athletics', 'Artificial Athletics', 'Performance and streetwear for every timeline.', $shop . '/collections/artificial-athletics', 'Shop now' );
$drops .= ab_columns_close();
$drops .= ab_columns_open( 'Collections row 2' );
$drops .= ab_card( $m['living'], 'Livingmurals', 'Livingmurals', 'Timeline-blended artwear from the Livingmurals collaboration.', $shop . '/collections/livingmurals', 'Shop now' );
$drops .= ab_card( $m['murder'], "Don's Murder Ink Tattoos", "Don's Murder Ink Tattoos", 'Ink-inspired graphics from Don\'s Murder Ink Tattoos.', $shop . '/collections/dons-murder-ink-tattoos', 'Shop now' );
$drops .= ab_card( $m['multiversal'], 'Multiversal Music', 'Multiversal Music', 'Wear the sound: apparel from the Multiversal Music line.', $shop . '/collections/multiversal-music-1', 'Shop now' );
$drops .= ab_card( $m['arrivals'], 'New Arrival Portal', 'New Arrival Portal', 'The newest drops, all in one place.', $shop . '/collections/all', 'See new arrivals' );
$drops .= ab_columns_close();
$drops .= ab_section_close();

$rel  = ab_section_open( 'Latest release', 'surface' );
$rel .= ab_media_text_open( $m['doom'], 'Cover art for the Rocco Spire single Doom Scroll', $apple_doom, 'Latest release: Doom Scroll' );
$rel .= ab_eyebrow( 'Latest release · Single · Sept 22, 2026' );
$rel .= ab_h( 'Doom Scroll', 2, array( 'className' => 'ab-release-title' ) );
$rel .= ab_p( 'The new single from Rocco Spire, released just ahead of the album <strong>Deeper Brainal Activity In Spire\'d Mind</strong> (Oct 1, 2026).' );
$rel .= ab_buttons( array(
	ab_button( 'Listen on Apple Music', $apple_doom, 'primary', true ),
	ab_button( 'All releases', ab_link( 'music' ), 'outline' ),
) );
$rel .= ab_media_text_close();
$rel .= ab_section_close();

$mail  = ab_section_open( 'Mailing list', '', 'ab-mailing' );
$mail .= ab_eyebrow( 'Transmission from HQ', 'center' );
$mail .= ab_h( 'Join the Mailing List', 2, array( 'align' => 'center' ) );
$mail .= ab_p( 'Be first to hear about new Rocco Spire releases, merch drops and presale codes.', array( 'align' => 'center' ) );
$mail .= ab_slot( 'newsletter sign-up form' );
$mail .= ab_section_close();

$radio  = ab_section_open( 'Radio', 'surface' );
$radio .= ab_eyebrow( 'From the shop homepage', 'center' );
$radio .= ab_h( '113.7 Artificial Black FM', 2, array( 'align' => 'center' ) );
$radio .= ab_buttons( array( ab_button( 'Open DSDA Radio', 'https://ds-da.ca/radio/embed/', 'outline', true ) ), true );
$radio .= ab_slot( 'embedded radio player (the shop homepage shows the DSDA Radio player here)' );
$radio .= ab_section_close();

ab_set_content( $ids['home'], $hero . $narr . $hv . $hp . $hc . $drops . $rel . $mail . $radio );

/* ---------- VERIDION ---------- */
$vh_attrs = array( 'url' => $m['tri-banner'][1], 'id' => $m['tri-banner'][0], 'dimRatio' => 70, 'customOverlayColor' => '#000000', 'isUserOverlayColor' => true, 'minHeight' => 60, 'minHeightUnit' => 'vh', 'align' => 'full', 'className' => 'ab-hero', 'layout' => array( 'type' => 'constrained' ) );
$ve  = '<!-- wp:cover ' . ab_json( $vh_attrs ) . ' -->';
$ve .= '<div class="wp-block-cover alignfull ab-hero" style="min-height:60vh"><img class="wp-block-cover__image-background wp-image-' . $m['tri-banner'][0] . '" alt="Triumviratus Noctis banner" src="' . esc_url( $m['tri-banner'][1] ) . '" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-70 has-background-dim" style="background-color:#000000"></span><div class="wp-block-cover__inner-container">';
$ve .= ab_eyebrow( 'Lore & characters', 'center' );
$ve .= ab_h( 'Neon Shadows of Veridion', 1, array( 'align' => 'center', 'className' => 'ab-hero-title' ) );
$ve .= ab_p( 'A neon-drenched metropolis where timelines intertwine, and every choice can alter reality.', array( 'align' => 'center', 'className' => 'ab-lead' ) );
$ve .= '</div></div>' . "\n" . '<!-- /wp:cover -->' . "\n";

$ve .= ab_section_open( 'Backstory', '' );
$ve .= ab_eyebrow( 'Backstory' );
$ve .= ab_h( 'Welcome to Veridion', 2 );
$ve .= ab_p( 'In the heart of Veridion, shadows conceal more than secrets. They hide fractured timelines and forgotten truths. As rogue technologists, insurgent leaders, and enigmatic beings clash, the city’s destiny wavers.' );
$ve .= ab_p( 'Veridion exists somewhere between a server rack and a fever dream — a cyberpunk multiverse where the line between human and machine dissolved so long ago that no one remembers which side they started on. It’s a place of neon-soaked streets, fractured timelines, and a fashion culture that treats clothing not as decoration, but as declaration. artificial.black is the label that dresses it.' );
$ve .= ab_p( 'Before the Fracture, there was one timeline: the Consolidation Era, defined by the merging of human and machine intelligence. The Fracture wasn’t an accident. It was an experiment, the Veridion Project, an attempt to map every possible timeline simultaneously. The project worked too well. Instead of mapping the timelines, it opened them.' );
$ve .= ab_p( 'As factions vie for control and hidden forces emerge, the city’s fate hangs in the balance. Dive into the evolving saga of Neon Shadows of Veridion, where rebellion ignites, alliances shift, and secrets unravel across dimensions.' );
$ve .= ab_buttons( array(
	ab_button( 'About artificial.black', ab_link( 'about' ), 'outline' ),
	ab_button( 'Press Kit', ab_link( 'press-kit' ), 'outline' ),
) );
$ve .= ab_section_close();

$ve .= ab_section_open( 'Veridion lore', 'surface' );
$ve .= ab_eyebrow( 'The archive', 'center' );
$ve .= ab_h( 'Veridion Lore', 2, array( 'align' => 'center' ) );
$ve .= ab_p( 'Stories from the shop journal about the world behind the brand. Add a post to the Veridion Lore category to add it here.', array( 'align' => 'center' ) );
$ve .= ab_query_loop( $cats['veridion-lore'], 4, 4, 'dispatch', 'date', 21 );
$ve .= ab_section_close();

$ve .= '<!-- wp:group {"align":"full","anchor":"most-wanted","metadata":{"name":"Most Wanted"},"className":"ab-section","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"margin":{"top":"0"}}},"layout":{"type":"constrained","wideSize":"1280px"}} -->';
$ve .= '<div class="wp-block-group alignfull ab-section" id="most-wanted" style="margin-top:0;padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">';
$ve .= ab_eyebrow( 'D.S.T.F. bulletin', 'center' );
$ve .= ab_h( 'Most Wanted', 2, array( 'align' => 'center' ) );
$ve .= ab_p( 'The following Citizens are officially WANTED by the D.S.T.F. for their involvement in grave offenses including treason, terrorism, and other forms of misconduct.', array( 'align' => 'center' ) );
$ve .= ab_p( 'In Veridion, no one is innocent, and no choice is without consequence. The war for the city’s survival belongs to everyone.', array( 'align' => 'center' ) );
$ve .= ab_query_loop( $cats['most-wanted'], 24, 4, 'portrait', 'menu_order', 22 );
$ve .= ab_p( 'To add a character: Posts → Add New, set a featured image, and tick the <strong>Most Wanted</strong> category.', array( 'align' => 'center', 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$ve .= '</div><!-- /wp:group -->' . "\n";

$ve .= '<!-- wp:group {"align":"full","anchor":"triumvirate","metadata":{"name":"The Triumvirate"},"className":"ab-section","backgroundColor":"surface","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70"},"margin":{"top":"0"}}},"layout":{"type":"constrained","wideSize":"1280px"}} -->';
$ve .= '<div class="wp-block-group alignfull ab-section has-surface-background-color has-background" id="triumvirate" style="margin-top:0;padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)">';
$ve .= ab_eyebrow( 'The corporate ruling class', 'center' );
$ve .= ab_h( 'Triumviratus Noctis', 2, array( 'align' => 'center' ) );
$ve .= ab_p( 'Meet Veridion’s elite ruling class. Appointed by Boss Nokia, they are the unified decision makers of Veridion. They govern with authority, intimidation, and suffering, wielding dominion over our destinies.', array( 'align' => 'center' ) );
$ve .= ab_query_loop( $cats['triumvirate'], 12, 4, 'portrait', 'menu_order', 23 );
$ve .= ab_p( 'Alpha Diablo, Jen Powers, Derek Payne and Boss Nokia are the portraits shown under Triumviratus Noctis on artificial.black. Dee Trealout, Jeffery Hodson and Carolyn Smith hold the corporate offices of the shadow government. To add a ruler: Posts → Add New, then tick the <strong>Triumvirate</strong> category.', array( 'align' => 'center', 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$ve .= '</div><!-- /wp:group -->' . "\n";

$ve .= ab_section_open( 'Veridion on screen', '' );
$ve .= ab_eyebrow( 'Watch', 'center' );
$ve .= ab_h( 'Veridion on Screen', 2, array( 'align' => 'center' ) );
$ve .= ab_video_rows( array(
	array( '0GcqvDxvenY', 'Neon Shadows: TRIUMVIRATUS NOCTIS' ),
	array( 'UKeyR4sB34k', 'Neon Shadows of Veridion: Kevin, Shane and Robert' ),
	array( 'CWfekJ5l_ew', 'Gertie Wolf and the Wolf Pack: Bite the Nite' ),
	array( 'kvCmhqgUMxY', 'Neon Shadows: One Tall Iced Diablo With No Ice' ),
	array( 'wL-yyqLWhmE', 'Neon Shadows: Unstoppable Payne' ),
	array( '7B07JK61qZM', 'Neon Shadows: Bad News BunBun' ),
), 3 );
$ve .= ab_buttons( array( ab_button( 'All videos', ab_link( 'videos' ), 'primary' ) ), true );
$ve .= ab_section_close();
ab_set_content( $ids['veridion'], $ve );

/* ---------- PULSE NEWS ---------- */
$pn  = ab_section_open( 'Pulse News header', '' );
$pn .= ab_eyebrow( 'Veridion civic broadcast', 'center' );
$pn .= ab_h( 'Pulse News', 1, array( 'align' => 'center', 'className' => 'ab-hero-title' ) );
$pn .= ab_p( 'Dispatches, lore and civic broadcasts from the Neon Shadows of Veridion, gathered from artificial.black and shop.artificial.black.', array( 'align' => 'center', 'className' => 'ab-lead' ) );
$pn .= ab_section_close();
$pn .= ab_section_open( 'Pulse News dispatches', 'surface' );
$pn .= ab_query_loop( $cats['pulse-news'], 20, 3, 'dispatch', 'date', 31 );
$pn .= ab_p( 'To publish a new dispatch: Posts → Add New, write the story, set a featured image, and tick the <strong>Pulse News</strong> category.', array( 'align' => 'center', 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$pn .= ab_section_close();
$pn .= ab_section_open( 'Pulse News on video', '' );
$pn .= ab_eyebrow( 'Broadcasts', 'center' );
$pn .= ab_h( 'Pulse News on Video', 2, array( 'align' => 'center' ) );
$pn .= ab_embed_youtube( 'y0LdWp060Vg' );
$pn .= ab_video_rows( $vid_pulse, 3 );
$pn .= ab_section_close();
ab_set_content( $ids['pulse-news'], $pn );

/* ---------- VIDEOS ---------- */
$vp  = ab_section_open( 'Videos header', '' );
$vp .= ab_eyebrow( 'YouTube · @artificial_black', 'center' );
$vp .= ab_h( 'Videos', 1, array( 'align' => 'center', 'className' => 'ab-hero-title' ) );
$vp .= ab_p( 'Videos are a big part of the story. Every card opens the video on YouTube; nothing autoplays here.', array( 'align' => 'center', 'className' => 'ab-lead' ) );
$vp .= ab_buttons( array( ab_button( 'Subscribe on YouTube', $yt_channel, 'primary', true ) ), true );
$vp .= ab_section_close();
$vp .= ab_section_open( 'Latest story video', 'surface' );
$vp .= ab_h( 'Latest: Neon Shadows of Veridion: Rocco', 2, array( 'align' => 'center' ) );
$vp .= ab_embed_youtube( '5SEPRTW12vU' );
$vp .= ab_section_close();
$vp .= ab_section_open( 'Neon Shadows story videos', '' );
$vp .= ab_h( 'Neon Shadows of Veridion', 2, array( 'align' => 'center' ) );
$vp .= ab_video_rows( $vid_story, 3 );
$vp .= ab_section_close();
$vp .= ab_section_open( 'Ruling class videos', 'surface' );
$vp .= ab_h( 'The Triumvirate & the Ruling Class', 2, array( 'align' => 'center' ) );
$vp .= ab_video_rows( $vid_rule, 3 );
$vp .= ab_section_close();
$vp .= ab_section_open( 'Pulse News videos', '' );
$vp .= ab_h( 'Pulse News Broadcasts', 2, array( 'align' => 'center' ) );
$vp .= ab_video_rows( $vid_pulse, 3 );
$vp .= ab_section_close();
$vp .= ab_section_open( 'Music videos', 'surface' );
$vp .= ab_h( 'Music & Rocco Spire', 2, array( 'align' => 'center' ) );
$vp .= ab_video_rows( $vid_music, 4 );
$vp .= ab_buttons( array( ab_button( 'More on the channel', $yt_channel, 'outline', true ) ), true );
$vp .= ab_section_close();
ab_set_content( $ids['videos'], $vp );

/* ---------- MUSIC: add videos ---------- */
$mu  = get_post_field( 'post_content', $ids['music'] );
$mu .= ab_sep();
$mu .= ab_eyebrow( 'YouTube · @artificial_black' );
$mu .= ab_h( 'Watch Rocco Spire & Multiversal Music', 2 );
$mu .= ab_embed_youtube( 'eYwEaDk4sBI' );
$mu .= ab_video_rows( array(
	array( '5SEPRTW12vU', 'Neon Shadows of Veridion: Rocco' ),
	array( 'u7NDitkXyCw', 'All The Kings Became Comedians - music video' ),
	array( 'fvUPh3wWddQ', 'Sunny Sings Artificial.Black Theme' ),
), 3 );
$mu .= ab_buttons( array( ab_button( 'All videos', ab_link( 'videos' ), 'outline' ), ab_button( 'Press Kit', ab_link( 'press-kit' ), 'outline' ) ) );
ab_set_content( $ids['music'], $mu );

/* ---------- ABOUT: point lore links at the new hub ---------- */
$ab = get_post_field( 'post_content', $ids['about'] );
$ab = preg_replace( '/<!-- wp:list -->.*?<!-- \/wp:list -->/s', ab_list( array(
	'<a href="' . esc_url( ab_link( 'veridion' ) ) . '">Veridion lore &amp; characters</a>',
	'<a href="' . esc_url( ab_link( 'veridion' ) ) . '#most-wanted">Most Wanted</a>',
	'<a href="' . esc_url( ab_link( 'veridion' ) ) . '#triumvirate">The Triumvirate</a>',
	'<a href="' . esc_url( ab_link( 'pulse-news' ) ) . '">Pulse News</a>',
	'<a href="' . esc_url( ab_link( 'videos' ) ) . '">Videos</a>',
) ), $ab, 1 );
$ab = preg_replace( '/<!-- wp:paragraph \{"className":"ab-muted","fontSize":"small"\} -->\s*<p class="ab-muted has-small-font-size">These links point.*?<!-- \/wp:paragraph -->/s', '', $ab );
ab_set_content( $ids['about'], $ab );

/* ---------- navigation: single row ---------- */
$navs = get_posts( array( 'post_type' => 'wp_navigation', 'post_status' => 'any', 'numberposts' => -1 ) );
foreach ( $navs as $n ) {
	if ( 'Main menu' === $n->post_title ) {
		wp_update_post( wp_slash( array( 'ID' => $n->ID, 'post_content' =>
			ab_nav_link( 'home', 'Home' ) . ab_nav_link( 'veridion', 'Veridion' ) . ab_nav_link( 'pulse-news', 'Pulse News' ) . ab_nav_link( 'videos', 'Videos' ) . ab_nav_link( 'music', 'Music' ) . ab_nav_link( 'shop', 'Shop' ) . ab_nav_link( 'contact', 'Contact' ) ) ) );
	}
	if ( 'Footer: Explore' === $n->post_title ) {
		wp_update_post( wp_slash( array( 'ID' => $n->ID, 'post_content' =>
			ab_nav_link( 'veridion', 'Veridion' ) . ab_nav_link( 'pulse-news', 'Pulse News' ) . ab_nav_link( 'videos', 'Videos' ) . ab_nav_link( 'music', 'Music' ) . ab_nav_link( 'shop', 'Shop' ) . ab_nav_link( 'about', 'About' ) . ab_nav_link( 'press-kit', 'Press Kit' ) . ab_nav_link( 'contact', 'Contact' ) ) ) );
	}
}

/* ---------- single post template ---------- */
$single_tpl = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n\n" . '<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"0"},"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->' . "\n" . '<main class="wp-block-group" style="margin-top:0;padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--70)">'
	. '<!-- wp:post-terms {"term":"category","className":"ab-eyebrow"} /-->' . "\n"
	. '<!-- wp:post-title {"level":1,"className":"ab-page-title"} /-->' . "\n"
	. '<!-- wp:post-featured-image {"align":"wide","className":"ab-single-image"} /-->' . "\n"
	. '<!-- wp:post-content {"layout":{"type":"constrained"}} /-->' . "\n"
	. '</main>' . "\n" . '<!-- /wp:group -->' . "\n\n" . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
ab_save_template( 'single', $single_tpl, 'Single Posts' );

/* ---------- extra CSS for v2, appended to Global Styles ---------- */
$gs_posts = get_posts( array( 'post_type' => 'wp_global_styles', 'post_status' => 'any', 'numberposts' => -1 ) );
foreach ( $gs_posts as $gsp ) {
	if ( 'wp-global-styles-' . get_stylesheet() !== $gsp->post_name && ! has_term( get_stylesheet(), 'wp_theme', $gsp ) ) { continue; }
	$data = json_decode( $gsp->post_content, true );
	if ( ! is_array( $data ) ) { break; }
	$extra = implode( "\n", array(
		'.ab-query .wp-block-post { border: 1px solid #3a3a3a; border-radius: 4px; padding: var(--wp--preset--spacing--30); background: #000; }',
		'.ab-query-portrait .wp-block-post, .ab-query-dispatch .wp-block-post { background: var(--wp--preset--color--surface); }',
		'.ab-query .wp-block-post-featured-image img { width: 100%; object-fit: cover; border-radius: 2px; }',
		'.ab-query-portrait .wp-block-post-featured-image img { object-position: top center; }',
		'.ab-query .wp-block-post-title { font-size: 1rem; margin-top: 0.75rem; }',
		'.ab-query .wp-block-post-title a { color: var(--wp--preset--color--accent-3); text-decoration: none; }',
		'.ab-query .wp-block-post-title a:hover { color: var(--wp--preset--color--neon-green); }',
		'.ab-query .wp-block-post-excerpt__excerpt { font-size: 0.875rem; color: var(--wp--preset--color--soft); }',
		'.ab-query .wp-block-post-date { margin-top: 0.6rem; }',
		'.ab-video-thumb img { aspect-ratio: 16 / 9; object-fit: cover; }',
		'.ab-card .ab-video-thumb img { aspect-ratio: 16 / 9; }',
		'.wp-block-embed-youtube iframe { border-radius: 4px; }',
		'.ab-single-image img { max-height: 720px; width: auto; margin-left: auto; margin-right: auto; border-radius: 4px; }',
		'.ab-nav .wp-block-navigation__container { flex-wrap: nowrap; }',
		'@media (max-width: 900px) { .ab-nav .wp-block-navigation__container { flex-wrap: wrap; } }',
	) );
	$data['styles']['css'] = ( isset( $data['styles']['css'] ) ? $data['styles']['css'] . "\n" : '' ) . $extra;
	wp_update_post( wp_slash( array( 'ID' => $gsp->ID, 'post_content' => wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) ) );
	break;
}
wp_clean_theme_json_cache();
