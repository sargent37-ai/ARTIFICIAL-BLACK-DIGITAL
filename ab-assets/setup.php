<?php
// Blueprint steps run without a logged-in user; saving Global Styles as admin keeps
// the custom palette, font files and CSS, which WordPress strips for logged-out saves.
wp_set_current_user( 1 );
$ab_remote_assets = json_decode( file_get_contents( '/wordpress/wp-content/ab-assets/images.json' ), true );
/**
 * artificial.black WordPress draft setup.
 * Theme: Ipsum (the block theme bundled with WordPress 7.2). The design comes from
 * the shop.artificial.black Ritual 4.5.1 theme export and is stored as Site Editor
 * data (Global Styles, templates, template parts), so the owner can edit it without code.
 */

/* ---------- helpers ---------- */
function ab_rel( $url ) { return wp_make_link_relative( $url ); }

function ab_media( $file, $title, $alt ) {
 global $ab_remote_assets;
 if ( empty( $ab_remote_assets[ $file ] ) ) { return array( 0, '' ); }
 list( $url, $width, $height ) = $ab_remote_assets[ $file ];
 $mime = str_contains( strtolower( (string) parse_url( $url, PHP_URL_PATH ) ), '.png' ) && ! str_contains( $url, 'format=jpg' ) ? 'image/png' : 'image/jpeg';
 $id = wp_insert_attachment( array(
  'post_mime_type' => $mime,
  'post_title' => $title,
  'post_status' => 'inherit',
  'guid' => $url,
 ) );
 if ( ! $id || is_wp_error( $id ) ) { return array( 0, '' ); }
 update_post_meta( $id, '_ab_remote_image', array( 'url' => $url, 'width' => $width, 'height' => $height ) );
 wp_update_attachment_metadata( $id, array( 'width' => $width, 'height' => $height, 'file' => $file, 'sizes' => array() ) );
 update_post_meta( $id, '_wp_attachment_image_alt', $alt );
 return array( (int) $id, $url );
}

function ab_page( $title, $slug, $template = '' ) {
	$id = wp_insert_post( array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => $title,
		'post_name'   => $slug,
	) );
	if ( $template && $id ) { update_post_meta( $id, '_wp_page_template', $template ); }
	return (int) $id;
}
function ab_set_content( $id, $content ) {
	wp_update_post( array( 'ID' => $id, 'post_content' => $content ) );
}

function ab_json( $attrs ) { return wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); }

function ab_p( $html, $attrs = array() ) {
	$cls = array();
	if ( ! empty( $attrs['className'] ) ) { $cls[] = $attrs['className']; }
	if ( ! empty( $attrs['align'] ) ) { $cls[] = 'has-text-align-' . $attrs['align']; }
	if ( ! empty( $attrs['fontSize'] ) ) { $cls[] = 'has-' . $attrs['fontSize'] . '-font-size'; }
	$c = $cls ? ' class="' . implode( ' ', $cls ) . '"' : '';
	$j = $attrs ? ' ' . ab_json( $attrs ) : '';
	return '<!-- wp:paragraph' . $j . ' -->' . "\n" . '<p' . $c . '>' . $html . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n";
}
function ab_eyebrow( $text, $align = '' ) {
	$a = array( 'className' => 'ab-eyebrow', 'fontSize' => 'small' );
	if ( $align ) { $a['align'] = $align; }
	return ab_p( $text, $a );
}
function ab_h( $text, $level = 2, $attrs = array() ) {
	$a = $attrs;
	if ( 2 !== $level ) { $a = array_merge( array( 'level' => $level ), $attrs ); }
	$cls = 'wp-block-heading';
	if ( ! empty( $attrs['className'] ) ) { $cls .= ' ' . $attrs['className']; }
	if ( ! empty( $attrs['align'] ) ) { $cls .= ' has-text-align-' . $attrs['align']; }
	$j = $a ? ' ' . ab_json( $a ) : '';
	return '<!-- wp:heading' . $j . ' -->' . "\n" . '<h' . $level . ' class="' . $cls . '">' . $text . '</h' . $level . '>' . "\n" . '<!-- /wp:heading -->' . "\n";
}
function ab_button( $label, $href, $style = 'primary', $newtab = false ) {
	$outline = ( 'outline' === $style );
	$klass   = $outline ? 'wp-block-button is-style-outline' : 'wp-block-button';
	$extra   = $newtab ? ' target="_blank" rel="noopener"' : '';
	return '<!-- wp:button' . ( $outline ? ' {"className":"is-style-outline"}' : '' ) . ' --><div class="' . $klass . '"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $href ) . '"' . $extra . '>' . $label . '</a></div><!-- /wp:button -->';
}
function ab_buttons( $buttons, $center = false ) {
	$j = $center ? ' {"layout":{"type":"flex","justifyContent":"center"}}' : '';
	$c = $center ? 'wp-block-buttons is-content-justification-center is-layout-flex' : 'wp-block-buttons';
	return '<!-- wp:buttons' . $j . ' --><div class="' . $c . '">' . implode( '', $buttons ) . '</div><!-- /wp:buttons -->' . "\n";
}
function ab_img( $media, $alt, $href = '', $class = '' ) {
	list( $id, $url ) = $media;
	$a = array( 'id' => $id, 'sizeSlug' => 'large', 'linkDestination' => $href ? 'custom' : 'none' );
	if ( $class ) { $a['className'] = $class; }
	$img = '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . '"/>';
	if ( $href ) {
		$ext = ( 0 === strpos( $href, 'http' ) ) ? ' target="_blank" rel="noopener"' : '';
		$img = '<a href="' . esc_url( $href ) . '"' . $ext . '>' . $img . '</a>';
	}
	return '<!-- wp:image ' . ab_json( $a ) . ' --><figure class="wp-block-image size-large' . ( $class ? ' ' . $class : '' ) . '">' . $img . '</figure><!-- /wp:image -->' . "\n";
}
function ab_section_open( $name, $bg = '', $extra_class = '' ) {
	$class = trim( 'ab-section ' . $extra_class );
	$attrs = array(
		'align'     => 'full',
		'metadata'  => array( 'name' => $name ),
		'className' => $class,
		'style'     => array( 'spacing' => array( 'padding' => array( 'top' => 'var:preset|spacing|70', 'bottom' => 'var:preset|spacing|70' ), 'margin' => array( 'top' => '0' ) ) ),
		'layout'    => array( 'type' => 'constrained', 'wideSize' => '1280px' ),
	);
	$style = 'margin-top:0;padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--70)';
	$bgc   = '';
	if ( $bg ) {
		$attrs['backgroundColor'] = $bg;
		$bgc = ' has-' . $bg . '-background-color has-background';
	}
	return '<!-- wp:group ' . ab_json( $attrs ) . ' -->' . "\n" . '<div class="wp-block-group alignfull ' . esc_attr( $class ) . $bgc . '" style="' . $style . '">';
}
function ab_section_close() { return '</div>' . "\n" . '<!-- /wp:group -->' . "\n"; }

function ab_columns_open( $name = '' ) {
	$attrs = array( 'align' => 'wide', 'style' => array( 'spacing' => array( 'blockGap' => array( 'left' => 'var:preset|spacing|40', 'top' => 'var:preset|spacing|40' ), 'margin' => array( 'top' => 'var:preset|spacing|50' ) ) ) );
	if ( $name ) { $attrs['metadata'] = array( 'name' => $name ); }
	return '<!-- wp:columns ' . ab_json( $attrs ) . ' -->' . "\n" . '<div class="wp-block-columns alignwide" style="margin-top:var(--wp--preset--spacing--50)">';
}
function ab_columns_close() { return '</div>' . "\n" . '<!-- /wp:columns -->' . "\n"; }
function ab_column_open( $card = false ) {
	if ( $card ) {
		return '<!-- wp:column {"className":"ab-card","backgroundColor":"base"} --><div class="wp-block-column ab-card has-base-background-color has-background">';
	}
	return '<!-- wp:column --><div class="wp-block-column">';
}
function ab_column_close() { return '</div><!-- /wp:column -->' . "\n"; }

function ab_card( $media, $alt, $title, $text, $href, $label, $price = '', $cardbg = true ) {
	$ext  = ( 0 === strpos( $href, 'http' ) );
	$out  = ab_column_open( $cardbg );
	$out .= ab_img( $media, $alt, $href, 'ab-card-image' );
	$out .= ab_h( '<a href="' . esc_url( $href ) . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' . $title . '</a>', 3 );
	if ( $price ) { $out .= ab_p( $price, array( 'className' => 'ab-price' ) ); }
	if ( $text ) { $out .= ab_p( $text, array( 'fontSize' => 'small' ) ); }
	$out .= ab_buttons( array( ab_button( $label, $href, 'outline', $ext ) ) );
	$out .= ab_column_close();
	return $out;
}
function ab_slot( $job, $align = 'center' ) {
	$a = array( 'className' => 'plugin-slot' );
	if ( $align ) { $a['align'] = $align; }
	return ab_p( '<strong>Plugin slot:</strong> ' . $job . '. Choose a free plugin together, test it in Playground, then replace this note.', $a );
}
function ab_list( $items ) {
	$lis = '';
	foreach ( $items as $i ) { $lis .= '<!-- wp:list-item --><li>' . $i . '</li><!-- /wp:list-item -->'; }
	return '<!-- wp:list --><ul class="wp-block-list">' . $lis . '</ul><!-- /wp:list -->' . "\n";
}
function ab_sep() {
	return '<!-- wp:separator {"className":"ab-neon-rule","align":"wide"} --><hr class="wp-block-separator alignwide has-alpha-channel-opacity ab-neon-rule"/><!-- /wp:separator -->' . "\n";
}
function ab_media_text_open( $media, $alt, $href, $name ) {
	list( $id, $url ) = $media;
	$attrs = array( 'align' => 'wide', 'mediaId' => $id, 'mediaLink' => $href, 'linkDestination' => 'custom', 'mediaType' => 'image', 'mediaWidth' => 40, 'verticalAlignment' => 'center', 'imageFill' => false, 'metadata' => array( 'name' => $name ), 'className' => 'ab-release' );
	$ext = ( 0 === strpos( $href, 'http' ) ) ? ' target="_blank" rel="noopener"' : '';
	return '<!-- wp:media-text ' . ab_json( $attrs ) . ' --><div class="wp-block-media-text alignwide is-stacked-on-mobile is-vertically-aligned-center ab-release" style="grid-template-columns:40% auto"><figure class="wp-block-media-text__media"><a href="' . esc_url( $href ) . '"' . $ext . '><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" class="wp-image-' . $id . ' size-full"/></a></figure><div class="wp-block-media-text__content">';
}
function ab_media_text_close() { return '</div></div>' . "\n" . '<!-- /wp:media-text -->' . "\n"; }

/* ---------- media ---------- */
$m = array();
$m['logo']        = ab_media( 'logo.png', 'artificial.black logo', 'artificial.black' );
$m['doom']        = ab_media( 'doom-scroll-artwork.jpg', 'Doom Scroll cover art', 'Cover art for the Rocco Spire single Doom Scroll' );
$m['zero']        = ab_media( 'col-zero-drop.jpg', 'ZERO DROP SUPPLY CO.', 'ZERO DROP SUPPLY CO. collection' );
$m['brand']       = ab_media( 'col-ab-brand.jpg', 'Artificial.Black Brand', 'Artificial.Black Brand collection' );
$m['athletics']   = ab_media( 'col-athletics.jpg', 'Artificial Athletics', 'Artificial Athletics collection' );
$m['living']      = ab_media( 'col-livingmurals.jpg', 'Livingmurals', 'Livingmurals collection' );
$m['murder']      = ab_media( 'col-murder-ink.jpg', "Don's Murder Ink Tattoos", "Don's Murder Ink Tattoos collection" );
$m['multiversal'] = ab_media( 'col-multiversal.jpg', 'Multiversal Music', 'Multiversal Music collection' );
$m['rocco']       = ab_media( 'col-rocco.jpg', 'Rocco Spire', 'Rocco Spire collection' );
$m['arrivals']    = ab_media( 'col-new-arrivals.jpg', 'New Arrival Portal', 'New Arrival Portal collection' );
$m['p_glow']      = ab_media( 'prod-unisex-zero-drop-glow-t.jpg', 'Unisex ZERO DROP Glow T', 'Unisex ZERO DROP Glow T' );
$m['p_coffee']    = ab_media( 'prod-coffee-dot-exe-diamond-cut-t.jpg', 'Rocco Spire Coffee Dot EXE Diamond Cut T', 'Rocco Spire Coffee Dot EXE Diamond Cut T' );
$m['p_weare']     = ab_media( 'prod-we-are-all-artificial-diamond-cut-t.jpg', 'We Are All Artificial Diamond Cut T', 'We Are All Artificial Diamond Cut T' );
$m['p_murder']    = ab_media( 'prod-unisex-murder-ink-tattoos-seamless-t.jpg', 'Unisex Murder Ink Tattoos Seamless T', 'Unisex Murder Ink Tattoos Seamless T' );
$m['p_tank']      = ab_media( 'prod-multiversal-music-mens-tank-top.jpg', 'Multiversal Music Mens Tank Top', 'Multiversal Music Mens Tank Top' );

if ( $m['logo'][0] ) {
	set_theme_mod( 'custom_logo', $m['logo'][0] );
	update_option( 'site_icon', $m['logo'][0] );
}

$shop       = 'https://shop.artificial.black';
$apple_doom = 'https://music.apple.com/us/album/doom-scroll/6815412672?i=6815412673';

/* ---------- pages (created first so links can use their URLs) ---------- */
$ids = array();
$ids['home']      = ab_page( 'Home', 'home', 'page-no-title' );
$ids['music']     = ab_page( 'Music', 'music' );
$ids['shop']      = ab_page( 'Shop', 'shop' );
$ids['about']     = ab_page( 'About', 'about' );
$ids['press-kit'] = ab_page( 'Press Kit', 'press-kit' );
$ids['contact']   = ab_page( 'Contact', 'contact' );
function ab_link( $slug ) { return ab_rel( get_permalink( $GLOBALS['ids'][ $slug ] ) ); }

/* ---------- HOME ---------- */
$hero_attrs = array( 'url' => $m['arrivals'][1], 'id' => $m['arrivals'][0], 'dimRatio' => 80, 'customOverlayColor' => '#000000', 'isUserOverlayColor' => true, 'minHeight' => 88, 'minHeightUnit' => 'vh', 'align' => 'full', 'className' => 'ab-hero', 'layout' => array( 'type' => 'constrained' ) );
$hero  = '<!-- wp:cover ' . ab_json( $hero_attrs ) . ' -->';
$hero .= '<div class="wp-block-cover alignfull ab-hero" style="min-height:88vh"><img class="wp-block-cover__image-background wp-image-' . $m['arrivals'][0] . '" alt="" src="' . esc_url( $m['arrivals'][1] ) . '" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-80 has-background-dim" style="background-color:#000000"></span><div class="wp-block-cover__inner-container">';
$hero .= ab_eyebrow( 'artificial.black presents', 'center' );
$hero .= ab_h( 'Artificially Real', 1, array( 'align' => 'center', 'className' => 'ab-hero-title' ) );
$hero .= ab_p( 'Cyberpunk streetwear and electronic music from the neon-lit streets of Veridion, where the line between the digital and the real keeps blurring.', array( 'align' => 'center', 'className' => 'ab-lead' ) );
$hero .= ab_buttons( array(
	ab_button( 'Shop the look', $shop, 'primary', true ),
	ab_button( 'Listen', ab_link( 'music' ), 'outline' ),
), true );
$hero .= ab_p( '— we are all artificial —', array( 'align' => 'center', 'className' => 'ab-eyebrow' ) );
$hero .= '</div></div>' . "\n" . '<!-- /wp:cover -->' . "\n";

$drops  = ab_section_open( 'Featured collections and drops', 'surface' );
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

$rel  = ab_section_open( 'Latest release', '' );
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

$mail  = ab_section_open( 'Mailing list', 'surface', 'ab-mailing' );
$mail .= ab_eyebrow( 'Transmission from HQ', 'center' );
$mail .= ab_h( 'Join the Mailing List', 2, array( 'align' => 'center' ) );
$mail .= ab_p( 'Be first to hear about new Rocco Spire releases, merch drops and presale codes.', array( 'align' => 'center' ) );
$mail .= ab_slot( 'newsletter sign-up form' );
$mail .= ab_section_close();

$radio  = ab_section_open( 'Radio', '' );
$radio .= ab_eyebrow( 'From the shop homepage', 'center' );
$radio .= ab_h( '113.7 Artificial Black FM', 2, array( 'align' => 'center' ) );
$radio .= ab_buttons( array( ab_button( 'Open DSDA Radio', 'https://ds-da.ca/radio/embed/', 'outline', true ) ), true );
$radio .= ab_slot( 'embedded radio player (the shop homepage shows the DSDA Radio player here)' );
$radio .= ab_section_close();

ab_set_content( $ids['home'], $hero . $drops . $rel . $mail . $radio );

/* ---------- MUSIC ---------- */
$mu  = ab_media_text_open( $m['doom'], 'Cover art for the Rocco Spire single Doom Scroll', $apple_doom, 'Single: Doom Scroll' );
$mu .= ab_eyebrow( 'Single · Sept 22, 2026' ) . ab_h( 'Doom Scroll', 2 );
$mu .= ab_p( 'The latest single from Rocco Spire.' );
$mu .= ab_buttons( array( ab_button( 'Apple Music', $apple_doom, 'primary', true ) ) );
$mu .= ab_p( 'Add Spotify and other streaming links here.', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$mu .= ab_media_text_close();
$mu .= ab_sep();
$mu .= ab_eyebrow( 'Album · Oct 1, 2026' ) . ab_h( 'Deeper Brainal Activity In Spire\'d Mind', 2 );
$mu .= ab_p( 'The latest Rocco Spire album. Add the album cover and its streaming links here.' );
$mu .= ab_sep();
$mu .= ab_h( 'Listen everywhere', 3 );
$mu .= ab_list( array(
	'<a href="https://soundcloud.com/artificial_black">SoundCloud: artificial_black</a>',
	'<a href="https://www.youtube.com/@artificial_black">YouTube: @artificial_black</a>',
	'<a href="https://artificial.black/multiversal-records/">Multiversal Records music hub</a> (current site)',
) );
$mu .= ab_slot( 'embedded streaming player (Spotify, Apple Music or SoundCloud embed)', '' );
ab_set_content( $ids['music'], $mu );

/* ---------- SHOP ---------- */
$sh  = ab_section_open( 'Shop intro', '' );
$sh .= ab_p( 'Checkout stays on shop.artificial.black for now, and every button on this page opens the shop in a new tab. If you move the store to WordPress later, WooCommerce can replace these links with products you sell right here.', array( 'align' => 'center' ) );
$sh .= ab_buttons( array( ab_button( 'Visit the Shopping District', $shop, 'primary', true ), ab_button( 'New Arrival Portal', $shop . '/collections/all', 'outline', true ) ), true );
$sh .= ab_section_close();
$sh .= ab_section_open( 'Featured collections', 'surface' );
$sh .= ab_h( 'Featured Collections', 2, array( 'align' => 'center' ) );
$sh .= ab_columns_open();
$sh .= ab_card( $m['zero'], 'ZERO DROP SUPPLY CO.', 'ZERO DROP SUPPLY CO.', '', $shop . '/collections/zero-drop-supply-co', 'Shop collection' );
$sh .= ab_card( $m['brand'], 'Artificial.Black Brand', 'Artificial.Black Brand', '', $shop . '/collections/artificial-black-brand', 'Shop collection' );
$sh .= ab_card( $m['rocco'], 'Rocco Spire', 'Rocco Spire', '', $shop . '/collections/roccospire', 'Shop collection' );
$sh .= ab_columns_close();
$sh .= ab_columns_open();
$sh .= ab_card( $m['living'], 'Livingmurals', 'Livingmurals', '', $shop . '/collections/livingmurals', 'Shop collection' );
$sh .= ab_card( $m['murder'], "Don's Murder Ink Tattoos", "Don's Murder Ink Tattoos", '', $shop . '/collections/dons-murder-ink-tattoos', 'Shop collection' );
$sh .= ab_card( $m['athletics'], 'Artificial Athletics', 'Artificial Athletics', '', $shop . '/collections/artificial-athletics', 'Shop collection' );
$sh .= ab_columns_close();
$sh .= ab_section_close();
$sh .= ab_section_open( 'Under $30 picks', '' );
$sh .= ab_eyebrow( 'Easy entry points', 'center' );
$sh .= ab_h( 'Picks Under $30 CAD', 2, array( 'align' => 'center' ) );
$sh .= ab_columns_open();
$sh .= ab_card( $m['p_coffee'], 'Rocco Spire Coffee Dot EXE Diamond Cut T', 'Rocco Spire Coffee Dot EXE Diamond Cut T', '', $shop . '/products/coffee-dot-exe-diamond-cut-t', 'View in shop', '$17.28 CAD', false );
$sh .= ab_card( $m['p_weare'], 'We Are All Artificial Diamond Cut T', 'We Are All Artificial Diamond Cut T', '', $shop . '/products/we-are-all-artificial-diamond-cut-t', 'View in shop', '$17.28 CAD', false );
$sh .= ab_card( $m['p_tank'], 'Multiversal Music Mens Tank Top', 'Multiversal Music Mens Tank Top', '', $shop . '/products/multiversal-music-mens-tank-top', 'View in shop', '$22.36 CAD', false );
$sh .= ab_columns_close();
$sh .= ab_columns_open();
$sh .= ab_card( $m['p_murder'], 'Unisex Murder Ink Tattoos Seamless T', 'Unisex Murder Ink Tattoos Seamless T', '', $shop . '/products/unisex-murder-ink-tattoos-seamless-t', 'View in shop', '$23.26 CAD', false );
$sh .= ab_card( $m['p_glow'], 'Unisex ZERO DROP Glow T', 'Unisex ZERO DROP Glow T', '', $shop . '/products/unisex-zero-drop-glow-t', 'View in shop', '$30.00 CAD', false );
$sh .= '<!-- wp:column {"className":"ab-card ab-card-note","backgroundColor":"surface"} --><div class="wp-block-column ab-card ab-card-note has-surface-background-color has-background">';
$sh .= ab_h( 'More under $30', 3 );
$sh .= ab_p( 'The shop has 128 items under $30 CAD. Link a filtered shop search or collection here.', array( 'fontSize' => 'small' ) );
$sh .= ab_buttons( array( ab_button( 'Browse the shop', $shop . '/collections/all', 'outline', true ) ) );
$sh .= ab_column_close();
$sh .= ab_columns_close();
$sh .= ab_slot( 'WooCommerce product grid (only if the store moves from Shopify to WordPress)' );
$sh .= ab_section_close();
ab_set_content( $ids['shop'], $sh );

/* ---------- ABOUT ---------- */
$ab  = ab_eyebrow( 'The Neon Shadows of Veridion' );
$ab .= ab_p( 'Step into the blur where circuitry collides with humanity. The boundary between the digital and the tangible blurs. The neon glow of virtual worlds bleeds into the textures of our daily lives, remixing who we are and how we express ourselves.' );
$ab .= ab_p( 'The machines aren\'t tools anymore… They are our collaborators, our creative council, our reflection in the mirror of tomorrow.' );
$ab .= ab_p( 'Together we\'re building futures faster than we can imagine them, dressing for realities that haven\'t been written yet.' );
$ab .= ab_p( 'Tomorrow isn\'t coming. It\'s here. And it\'s whispering a truth we can\'t ignore:' );
$ab .= ab_h( '— we are all artificial —', 2, array( 'className' => 'ab-release-title' ) );
$ab .= ab_sep();
$ab .= ab_h( 'Rocco Spire', 2 );
$ab .= ab_media_text_open( $m['rocco'], 'Rocco Spire', ab_link( 'music' ), 'Rocco Spire' );
$ab .= ab_p( 'Rocco Spire is the independent EDM and electronic artist behind artificial.black, blending AI, street culture and sci-fi into neon-soaked dance music. Latest album: <strong>Deeper Brainal Activity In Spire\'d Mind</strong> (Oct 1, 2026). Latest single: <strong>Doom Scroll</strong> (Sept 22, 2026).' );
$ab .= ab_p( '<em>Sample bio: replace this with your own short bio.</em>', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$ab .= ab_buttons( array( ab_button( 'Listen', ab_link( 'music' ), 'primary' ), ab_button( 'Rocco Spire merch', $shop . '/collections/roccospire', 'outline', true ) ) );
$ab .= ab_media_text_close();
$ab .= ab_sep();
$ab .= ab_h( 'Explore Veridion', 3 );
$ab .= ab_list( array(
	'<a href="https://artificial.black/home/">Downtown Veridion</a>',
	'<a href="https://artificial.black/1139-2/">The Origin Story</a>',
	'<a href="https://artificial.black/neon-origins/">Neon Origins</a>',
	'<a href="https://artificial.black/triumvirate/">Triumvirate</a>',
	'<a href="https://artificial.black/most-wanted-copy/">Most Wanted</a>',
) );
$ab .= ab_p( 'These links point to the current artificial.black pages. Move any lore pages you want to keep into this draft as new pages.', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
ab_set_content( $ids['about'], $ab );

/* ---------- PRESS KIT ---------- */
$pk  = ab_p( 'Everything promoters, blogs and playlist curators need. Replace the sample text and add high-resolution photos before sending this page out.' );
$pk .= ab_h( 'Short bio', 2 );
$pk .= ab_p( 'Rocco Spire is an independent EDM and electronic artist releasing as part of artificial.black, blending AI, street culture and sci-fi into neon-soaked dance music.' );
$pk .= ab_h( 'Long bio', 2 );
$pk .= ab_p( 'Rocco Spire makes independent electronic music for the artificial.black universe, a cyberpunk world drawn from the sci-fi saga "The Neon Shadows of Veridion." The sound blends AI, street culture and sci-fi with a neon-soaked aesthetic, and new releases arrive every month or two through DistroKid on Spotify, Apple Music and other services. The latest album, Deeper Brainal Activity In Spire\'d Mind, came out Oct 1, 2026, following the single Doom Scroll on Sept 22, 2026.' );
$pk .= ab_p( '<em>Sample bio: edit freely.</em>', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$pk .= ab_h( 'Latest releases', 2 );
$pk .= ab_list( array(
	'<strong>Doom Scroll</strong> (single, Sept 22, 2026): <a href="' . esc_url( $apple_doom ) . '">Apple Music</a>',
	'<strong>Deeper Brainal Activity In Spire\'d Mind</strong> (album, Oct 1, 2026)',
) );
$pk .= ab_h( 'Photos, logos and artwork', 2 );
$pk .= '<!-- wp:gallery {"columns":3,"linkTo":"media","align":"wide","className":"ab-press-gallery"} --><figure class="wp-block-gallery alignwide has-nested-images columns-3 is-cropped ab-press-gallery">';
foreach ( array( array( 'doom', 'Cover art for the Rocco Spire single Doom Scroll' ), array( 'logo', 'artificial.black logo' ), array( 'rocco', 'Rocco Spire collection artwork' ) ) as $g ) {
	$pk .= '<!-- wp:image {"id":' . $m[ $g[0] ][0] . ',"sizeSlug":"large","linkDestination":"media"} --><figure class="wp-block-image size-large"><a href="' . esc_url( $m[ $g[0] ][1] ) . '"><img src="' . esc_url( $m[ $g[0] ][1] ) . '" alt="' . esc_attr( $g[1] ) . '" class="wp-image-' . $m[ $g[0] ][0] . '"/></a></figure><!-- /wp:image -->';
}
$pk .= '</figure><!-- /wp:gallery -->' . "\n";
$pk .= ab_p( 'Click an image to open the full-size file. Add high-resolution press photos and the press logo pack here.', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$pk .= ab_h( 'Press quotes', 2 );
$pk .= ab_p( '<em>Add press quotes here as they come in.</em>', array( 'className' => 'ab-muted' ) );
$pk .= ab_h( 'Contact', 2 );
$pk .= ab_p( 'Press and booking: <a href="' . esc_url( ab_link( 'contact' ) ) . '">Contact page</a> · <a href="https://x.com/ArtificialBlack">X @ArtificialBlack</a>' );
ab_set_content( $ids['press-kit'], $pk );

/* ---------- CONTACT ---------- */
$co  = ab_p( 'For booking, press and merch questions, reach out on X or use the form below.' );
$co .= '<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">';
$co .= '<!-- wp:column --><div class="wp-block-column">' . ab_h( 'Booking', 3 ) . ab_p( 'Live shows, DJ sets and events. <a href="https://x.com/ArtificialBlack">DM @ArtificialBlack on X</a>.' ) . '</div><!-- /wp:column -->';
$co .= '<!-- wp:column --><div class="wp-block-column">' . ab_h( 'Press', 3 ) . ab_p( 'Interviews, reviews and features. See the <a href="' . esc_url( ab_link( 'press-kit' ) ) . '">Press Kit</a>.' ) . '</div><!-- /wp:column -->';
$co .= '<!-- wp:column --><div class="wp-block-column">' . ab_h( 'Merch', 3 ) . ab_p( 'Questions about an order from <a href="' . esc_url( $shop ) . '">shop.artificial.black</a>.' ) . '</div><!-- /wp:column -->';
$co .= '</div><!-- /wp:columns -->' . "\n";
$co .= ab_h( 'Send a message', 2 );
$co .= ab_slot( 'contact form (booking, press and merch inquiries)', '' );
$co .= ab_p( '<em>Add the email address you want inquiries to go to.</em>', array( 'fontSize' => 'small', 'className' => 'ab-muted' ) );
ab_set_content( $ids['contact'], $co );

/* ---------- front page, cleanup ---------- */
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
update_option( 'blogname', 'artificial.black' );
update_option( 'blogdescription', 'Artificially Real' );
$sample = get_page_by_path( 'sample-page' );
if ( $sample ) { wp_delete_post( $sample->ID, true ); }
$hello = get_posts( array( 'post_type' => 'post', 'name' => 'hello-world', 'post_status' => 'any', 'numberposts' => 1 ) );
if ( $hello ) { wp_delete_post( $hello[0]->ID, true ); }

/* ---------- navigation ---------- */
function ab_nav_link( $slug, $label ) {
	$id = $GLOBALS['ids'][ $slug ];
	return '<!-- wp:navigation-link ' . ab_json( array( 'label' => $label, 'type' => 'page', 'id' => $id, 'url' => ab_link( $slug ), 'kind' => 'post-type' ) ) . ' /-->';
}
function ab_nav_custom( $url, $label, $newtab = false ) {
	$a = array( 'label' => $label, 'url' => $url, 'kind' => 'custom' );
	if ( $newtab ) { $a['opensInNewTab'] = true; }
	return '<!-- wp:navigation-link ' . ab_json( $a ) . ' /-->';
}
$nav_primary = wp_insert_post( array(
	'post_type'    => 'wp_navigation',
	'post_status'  => 'publish',
	'post_title'   => 'Main menu',
	'post_content' => ab_nav_link( 'home', 'Home' ) . ab_nav_link( 'music', 'Music' ) . ab_nav_link( 'shop', 'Shop' ) . ab_nav_link( 'about', 'About' ) . ab_nav_link( 'press-kit', 'Press Kit' ) . ab_nav_link( 'contact', 'Contact' ),
) );
$nav_footer_explore = wp_insert_post( array(
	'post_type'    => 'wp_navigation',
	'post_status'  => 'publish',
	'post_title'   => 'Footer: Explore',
	'post_content' => ab_nav_link( 'music', 'Music' ) . ab_nav_link( 'about', 'About' ) . ab_nav_link( 'press-kit', 'Press Kit' ) . ab_nav_link( 'contact', 'Contact' ),
) );
$nav_footer_shop = wp_insert_post( array(
	'post_type'    => 'wp_navigation',
	'post_status'  => 'publish',
	'post_title'   => 'Footer: Shopping District',
	'post_content' => ab_nav_custom( $shop, 'Shopping District', true ) . ab_nav_custom( $shop . '/collections/zero-drop-supply-co', 'ZERO DROP SUPPLY CO.', true ) . ab_nav_custom( $shop . '/collections/roccospire', 'Rocco Spire', true ) . ab_nav_custom( $shop . '/collections/all', 'New Arrival Portal', true ),
) );

/* ---------- header and footer template parts ---------- */
function ab_save_part( $slug, $content, $area ) {
	$theme    = get_stylesheet();
	$existing = get_posts( array( 'post_type' => 'wp_template_part', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'tax_query' => array( array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => $theme ) ) ) );
	$arr = array( 'post_type' => 'wp_template_part', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => ucfirst( $slug ), 'post_content' => $content );
	if ( $existing ) { $arr['ID'] = $existing[0]->ID; $id = wp_update_post( $arr ); }
	else { $id = wp_insert_post( $arr ); }
	wp_set_object_terms( $id, $theme, 'wp_theme' );
	wp_set_object_terms( $id, $area, 'wp_template_part_area' );
	return $id;
}

$header  = '<!-- wp:group {"tagName":"header","align":"full","className":"ab-header","metadata":{"name":"Header"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|30","bottom":"var:preset|spacing|30"},"blockGap":"var:preset|spacing|20"}},"backgroundColor":"base","layout":{"type":"flex","orientation":"vertical","justifyContent":"center"}} -->' . "\n";
$header .= '<header class="wp-block-group alignfull ab-header has-base-background-color has-background" style="padding-top:var(--wp--preset--spacing--30);padding-bottom:var(--wp--preset--spacing--30)">';
$header .= '<!-- wp:site-logo {"width":220,"shouldSyncIcon":false,"align":"center","className":"ab-logo"} /-->' . "\n";
$header .= '<!-- wp:navigation ' . ab_json( array( 'ref' => (int) $nav_primary, 'overlayMenu' => 'mobile', 'icon' => 'menu', 'ariaLabel' => 'Primary', 'className' => 'ab-nav', 'layout' => array( 'type' => 'flex', 'justifyContent' => 'center', 'flexWrap' => 'wrap' ) ) ) . ' /-->' . "\n";
$header .= '</header>' . "\n" . '<!-- /wp:group -->';

$footer  = '<!-- wp:group {"tagName":"footer","align":"full","className":"ab-footer","metadata":{"name":"Footer"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|40"},"margin":{"top":"0"}}},"backgroundColor":"surface","layout":{"type":"constrained","wideSize":"1280px"}} -->' . "\n";
$footer .= '<footer class="wp-block-group alignfull ab-footer has-surface-background-color has-background" style="margin-top:0;padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--40)">';
$footer .= '<!-- wp:columns {"align":"wide"} --><div class="wp-block-columns alignwide">';
$footer .= '<!-- wp:column {"width":"34%"} --><div class="wp-block-column" style="flex-basis:34%">';
$footer .= '<!-- wp:site-logo {"width":180,"shouldSyncIcon":false,"className":"ab-logo"} /-->';
$footer .= ab_p( 'Artificially Real. On Point Fashion For All Timelines.', array( 'fontSize' => 'small' ) );
$footer .= '</div><!-- /wp:column -->';
$footer .= '<!-- wp:column --><div class="wp-block-column">' . ab_h( 'Explore', 5 ) . '<!-- wp:navigation ' . ab_json( array( 'ref' => (int) $nav_footer_explore, 'overlayMenu' => 'never', 'ariaLabel' => 'Explore', 'layout' => array( 'type' => 'flex', 'orientation' => 'vertical' ) ) ) . ' /--></div><!-- /wp:column -->';
$footer .= '<!-- wp:column --><div class="wp-block-column">' . ab_h( 'Shopping District', 5 ) . '<!-- wp:navigation ' . ab_json( array( 'ref' => (int) $nav_footer_shop, 'overlayMenu' => 'never', 'ariaLabel' => 'Shopping District', 'layout' => array( 'type' => 'flex', 'orientation' => 'vertical' ) ) ) . ' /--></div><!-- /wp:column -->';
$footer .= '<!-- wp:column --><div class="wp-block-column">' . ab_h( 'Follow', 5 );
$footer .= '<!-- wp:social-links {"iconColor":"contrast","iconColorValue":"#e6e6e6","className":"is-style-logos-only"} --><ul class="wp-block-social-links has-icon-color is-style-logos-only">';
foreach ( array(
	array( 'x', 'https://x.com/ArtificialBlack' ),
	array( 'instagram', 'https://www.instagram.com/codename.artificial.black/' ),
	array( 'facebook', 'https://www.facebook.com/codename.artificial.black' ),
	array( 'youtube', 'https://www.youtube.com/@artificial_black' ),
	array( 'tiktok', 'https://www.tiktok.com/@artificialblack' ),
	array( 'soundcloud', 'https://soundcloud.com/artificial_black' ),
	array( 'threads', 'https://www.threads.com/@codename.artificial.black' ),
	array( 'tumblr', 'https://www.tumblr.com/multiversalrecordz' ),
) as $s ) {
	$footer .= '<!-- wp:social-link ' . ab_json( array( 'url' => $s[1], 'service' => $s[0] ) ) . ' /-->';
}
$footer .= '</ul><!-- /wp:social-links --></div><!-- /wp:column -->';
$footer .= '</div><!-- /wp:columns -->';
$footer .= '<!-- wp:separator {"className":"ab-neon-rule","align":"wide"} --><hr class="wp-block-separator alignwide has-alpha-channel-opacity ab-neon-rule"/><!-- /wp:separator -->';
$footer .= ab_p( '© ' . gmdate( 'Y' ) . ' artificial.black · Elements were developed originally by, or are significantly influenced by, artificial intelligence.', array( 'align' => 'center', 'fontSize' => 'small', 'className' => 'ab-muted' ) );
$footer .= '</footer>' . "\n" . '<!-- /wp:group -->';

ab_save_part( 'header', $header, 'header' );
ab_save_part( 'footer', $footer, 'footer' );

/* ---------- templates: full-width content, no sticky search bar ---------- */
function ab_save_template( $slug, $content, $title ) {
	$theme    = get_stylesheet();
	$existing = get_posts( array( 'post_type' => 'wp_template', 'name' => $slug, 'post_status' => 'any', 'numberposts' => 1, 'tax_query' => array( array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => $theme ) ) ) );
	$arr = array( 'post_type' => 'wp_template', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content );
	if ( $existing ) { $arr['ID'] = $existing[0]->ID; $id = wp_update_post( $arr ); }
	else { $id = wp_insert_post( $arr ); }
	wp_set_object_terms( $id, $theme, 'wp_theme' );
	return $id;
}
$front_tpl = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n\n" . '<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"0"},"blockGap":"0"}},"layout":{"type":"default"}} -->' . "\n" . '<main class="wp-block-group" style="margin-top:0"><!-- wp:post-content {"align":"full","layout":{"type":"default"}} /--></main>' . "\n" . '<!-- /wp:group -->' . "\n\n" . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
$page_tpl  = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n\n" . '<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"0"},"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|70"}}},"layout":{"type":"constrained"}} -->' . "\n" . '<main class="wp-block-group" style="margin-top:0;padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--70)"><!-- wp:post-title {"level":1,"align":"wide","className":"ab-page-title"} /-->' . "\n\n" . '<!-- wp:post-content {"align":"wide","layout":{"type":"constrained"}} /--></main>' . "\n" . '<!-- /wp:group -->' . "\n\n" . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
$no_title_tpl = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' . "\n\n" . '<!-- wp:group {"tagName":"main","style":{"spacing":{"margin":{"top":"0"},"blockGap":"0"}},"layout":{"type":"default"}} -->' . "\n" . '<main class="wp-block-group" style="margin-top:0"><!-- wp:post-content {"align":"full","layout":{"type":"default"}} /--></main>' . "\n" . '<!-- /wp:group -->' . "\n\n" . '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
ab_save_template( 'front-page', $front_tpl, 'Front Page' );
ab_save_template( 'page', $page_tpl, 'Pages' );
ab_save_template( 'page-no-title', $no_title_tpl, 'Page (no title)' );

/* ---------- Global Styles: shop.artificial.black palette and type ---------- */
$gs = array(
	'version'                     => 3,
	'isGlobalStylesUserThemeJSON' => true,
	'settings'                    => array(
		'color'      => array(
			'palette' => array(
				array( 'slug' => 'base', 'name' => 'Black (shop background)', 'color' => '#000000' ),
				array( 'slug' => 'contrast', 'name' => 'Light grey (shop text)', 'color' => '#e6e6e6' ),
				array( 'slug' => 'accent-1', 'name' => 'Neon pink', 'color' => '#ff0090' ),
				array( 'slug' => 'neon-green', 'name' => 'Neon green', 'color' => '#25ff00' ),
				array( 'slug' => 'accent-3', 'name' => 'White', 'color' => '#ffffff' ),
				array( 'slug' => 'surface', 'name' => 'Charcoal (shop panels)', 'color' => '#232323' ),
				array( 'slug' => 'muted', 'name' => 'Muted grey', 'color' => '#a4a4a4' ),
				array( 'slug' => 'soft', 'name' => 'Soft grey', 'color' => '#dedede' ),
			),
		),
		'typography' => array(
			'fontFamilies' => array(
				array(
					'slug'       => 'montserrat',
					'name'       => 'Montserrat',
					'fontFamily' => '"Montserrat", sans-serif',
					'fontFace'   => array( array( 'fontFamily' => 'Montserrat', 'fontStyle' => 'normal', 'fontWeight' => '100 900', 'fontDisplay' => 'swap', 'src' => array( 'https://fonts.gstatic.com/s/montserrat/v31/JTUSjIg1_i6t8kCHKm459Wlhyw.woff2' ) ) ),
				),
				array(
					'slug'       => 'anonymous-pro',
					'name'       => 'Anonymous Pro',
					'fontFamily' => '"Anonymous Pro", monospace',
					'fontFace'   => array( array( 'fontFamily' => 'Anonymous Pro', 'fontStyle' => 'normal', 'fontWeight' => '700', 'fontDisplay' => 'swap', 'src' => array( 'https://fonts.gstatic.com/s/anonymouspro/v22/rP2cp2a15UIB7Un-bOeISG3pFuAT4C7c7Q.woff2' ) ) ),
				),
				array(
					'slug'       => 'host-grotesk',
					'name'       => 'Host Grotesk',
					'fontFamily' => '"Host Grotesk", sans-serif',
					'fontFace'   => array( array( 'fontFamily' => 'Host Grotesk', 'fontStyle' => 'italic', 'fontWeight' => '600', 'fontDisplay' => 'swap', 'src' => array( 'https://fonts.gstatic.com/s/hostgrotesk/v5/co3SmWBnlCJ3U42vbbfdwMjZoULo4bgYM-BIrC-N-FKT-Rd8.woff2' ) ) ),
				),
			),
			'fontSizes'    => array(
				array( 'slug' => 'small', 'name' => 'Small', 'size' => '0.875rem', 'fluid' => false ),
				array( 'slug' => 'medium', 'name' => 'Medium', 'size' => '1rem', 'fluid' => false ),
				array( 'slug' => 'large', 'name' => 'Large', 'size' => '1.25rem', 'fluid' => false ),
				array( 'slug' => 'x-large', 'name' => 'X-Large', 'size' => '2rem', 'fluid' => array( 'min' => '1.5rem', 'max' => '2rem' ) ),
				array( 'slug' => 'xx-large', 'name' => 'XX-Large', 'size' => '3rem', 'fluid' => array( 'min' => '2rem', 'max' => '3rem' ) ),
				array( 'slug' => 'display', 'name' => 'Display', 'size' => '4.5rem', 'fluid' => array( 'min' => '2.5rem', 'max' => '4.5rem' ) ),
			),
		),
		'layout'     => array( 'contentSize' => '760px', 'wideSize' => '1280px' ),
	),
	'styles'                      => array(
		'color'      => array( 'background' => 'var(--wp--preset--color--base)', 'text' => 'var(--wp--preset--color--contrast)' ),
		'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--montserrat)', 'fontSize' => 'var(--wp--preset--font-size--medium)', 'fontWeight' => '700', 'lineHeight' => '1.6' ),
		'elements'   => array(
			'heading' => array( 'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--montserrat)', 'fontWeight' => '800', 'textTransform' => 'uppercase', 'lineHeight' => '1.1', 'letterSpacing' => '0.01em' ), 'color' => array( 'text' => 'var(--wp--preset--color--accent-3)' ) ),
			'h1'      => array( 'typography' => array( 'fontSize' => 'var(--wp--preset--font-size--display)', 'letterSpacing' => '-0.01em' ) ),
			'h2'      => array( 'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--anonymous-pro)', 'fontWeight' => '700', 'fontSize' => 'var(--wp--preset--font-size--xx-large)', 'letterSpacing' => '0.02em' ) ),
			'h3'      => array( 'typography' => array( 'fontSize' => 'var(--wp--preset--font-size--large)' ) ),
			'h5'      => array( 'typography' => array( 'fontSize' => 'var(--wp--preset--font-size--small)', 'letterSpacing' => '0.08em' ), 'color' => array( 'text' => 'var(--wp--preset--color--neon-green)' ) ),
			'link'    => array( 'color' => array( 'text' => 'var(--wp--preset--color--neon-green)' ), ':hover' => array( 'color' => array( 'text' => 'var(--wp--preset--color--accent-1)' ) ) ),
			'button'  => array(
				'color'      => array( 'background' => 'var(--wp--preset--color--base)', 'text' => 'var(--wp--preset--color--neon-green)' ),
				'border'     => array( 'color' => 'var(--wp--preset--color--neon-green)', 'width' => '2px', 'style' => 'solid', 'radius' => '4px' ),
				'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--montserrat)', 'fontWeight' => '700', 'textTransform' => 'uppercase', 'letterSpacing' => '0.06em', 'fontSize' => 'var(--wp--preset--font-size--small)' ),
				':hover'     => array( 'color' => array( 'background' => 'var(--wp--preset--color--neon-green)', 'text' => 'var(--wp--preset--color--base)' ) ),
			),
		),
		'blocks'     => array(
			'core/button'     => array(
				'variations' => array(
					'outline' => array(
						'color'  => array( 'background' => 'transparent', 'text' => 'var(--wp--preset--color--soft)' ),
						'border' => array( 'color' => 'var(--wp--preset--color--accent-1)', 'width' => '2px', 'style' => 'solid', 'radius' => '4px' ),
						':hover' => array( 'color' => array( 'background' => 'var(--wp--preset--color--accent-1)', 'text' => 'var(--wp--preset--color--base)' ) ),
					),
				),
			),
			'core/navigation' => array( 'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--montserrat)', 'fontWeight' => '800', 'textTransform' => 'uppercase', 'letterSpacing' => '0.08em', 'fontSize' => 'var(--wp--preset--font-size--small)' ) ),
			'core/site-title' => array( 'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--montserrat)', 'fontWeight' => '800', 'textTransform' => 'uppercase' ) ),
			'core/separator'  => array( 'color' => array( 'text' => 'var(--wp--preset--color--surface)' ) ),
			'core/post-title' => array( 'typography' => array( 'fontFamily' => 'var(--wp--preset--font-family--montserrat)', 'fontWeight' => '800', 'textTransform' => 'uppercase' ) ),
		),
		'css'        => implode( "\n", array(
			'.ab-eyebrow { font-family: var(--wp--preset--font-family--anonymous-pro); color: var(--wp--preset--color--neon-green); text-transform: uppercase; letter-spacing: 0.18em; }',
			'.ab-hero .ab-hero-title { text-shadow: 0 0 18px rgba(37,255,0,0.45), 0 0 42px rgba(255,0,144,0.35); }',
			'.ab-hero .ab-lead { max-width: 720px; margin-left: auto; margin-right: auto; color: var(--wp--preset--color--soft); }',
			'.ab-card { border: 1px solid #3a3a3a; border-radius: 4px; padding: var(--wp--preset--spacing--30); transition: border-color .2s ease, box-shadow .2s ease; }',
			'.ab-card:hover { border-color: var(--wp--preset--color--neon-green); box-shadow: 0 0 18px rgba(37,255,0,0.25); }',
			'.ab-card h3 { font-size: 1rem; }',
			'.ab-card h3 a { color: var(--wp--preset--color--accent-3); text-decoration: none; }',
			'.ab-card .ab-card-image img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 2px; }',
			'.ab-price { color: var(--wp--preset--color--neon-green); font-family: var(--wp--preset--font-family--anonymous-pro); }',
			'.ab-muted, .ab-muted a { color: var(--wp--preset--color--muted); }',
			'.plugin-slot { border: 2px dashed var(--wp--preset--color--accent-1); border-radius: 4px; padding: 1rem 1.25rem; color: var(--wp--preset--color--soft); max-width: 760px; margin-left: auto; margin-right: auto; }',
			'.ab-neon-rule { border-color: var(--wp--preset--color--accent-1) !important; opacity: 0.6; }',
			'.ab-release img { border-radius: 4px; box-shadow: 0 0 32px rgba(255,0,144,0.25); }',
			'.ab-header { border-bottom: 1px solid #232323; }',
			'.ab-page-title { margin-bottom: var(--wp--preset--spacing--50); }',
			'.ab-release-title { color: var(--wp--preset--color--neon-green); }',
		) ),
	),
);
$gs_id  = 0;
$gs_all = get_posts( array( 'post_type' => 'wp_global_styles', 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC' ) );
foreach ( $gs_all as $gsp ) {
	if ( 'wp-global-styles-' . get_stylesheet() === $gsp->post_name || has_term( get_stylesheet(), 'wp_theme', $gsp ) ) { $gs_id = $gsp->ID; break; }
}
$gs_json = wp_slash( wp_json_encode( $gs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
if ( $gs_id ) {
	wp_update_post( array( 'ID' => $gs_id, 'post_content' => $gs_json ) );
} else {
	$gs_id = wp_insert_post( array( 'post_type' => 'wp_global_styles', 'post_status' => 'publish', 'post_name' => 'wp-global-styles-' . get_stylesheet(), 'post_title' => 'Custom Styles', 'post_content' => $gs_json ), true );
}
if ( $gs_id && ! is_wp_error( $gs_id ) ) {
	wp_set_object_terms( $gs_id, get_stylesheet(), 'wp_theme' );
}
wp_clean_theme_json_cache();

/* v2 storytelling hub */
if ( file_exists( '/wordpress/wp-content/ab-assets/v2.php' ) ) {
	require '/wordpress/wp-content/ab-assets/v2.php';
}

// Make sure /%postname%/ rules include posts, so character and Pulse News posts open.
flush_rewrite_rules( false );
