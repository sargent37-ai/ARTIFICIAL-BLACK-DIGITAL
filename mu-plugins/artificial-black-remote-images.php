<?php
/**
 * Plugin Name: artificial.black remote images
 * Description: Shows images from their original public URLs in this WordPress draft. Images uploaded to this site continue to work normally.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function ab_remote_image( $id ) {
 if ( ! $id || ! is_numeric( $id ) ) { return null; }
 $data = get_post_meta( (int) $id, '_ab_remote_image', true );
 return is_array( $data ) && ! empty( $data['url'] ) ? $data : null;
}
add_filter( 'wp_get_attachment_url', function ( $url, $id ) {
 $data = ab_remote_image( $id );
 return $data ? $data['url'] : $url;
}, 10, 2 );
add_filter( 'image_downsize', function ( $out, $id, $size ) {
 $data = ab_remote_image( $id );
 if ( ! $data ) { return $out; }
 list( $w, $h ) = image_constrain_size_for_editor( $data['width'], $data['height'], $size );
 return array( $data['url'], (int) $w, (int) $h, false );
}, 10, 3 );
add_filter( 'wp_calculate_image_srcset', function ( $sources, $size, $image_src, $meta, $id ) {
 return ab_remote_image( $id ) ? false : $sources;
}, 10, 5 );

