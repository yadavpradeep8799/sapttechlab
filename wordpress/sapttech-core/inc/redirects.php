<?php
/** Addresses from the old website that have no page of their own now. */
defined( 'ABSPATH' ) || exit;

// Keeps /blog/page/2/ from being read as an article called "page".
add_action( 'init', function () {
	add_rewrite_rule( '^blog/page/([0-9]+)/?$', 'index.php?pagename=blog&paged=$matches[1]', 'top' );
} );

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' );
	$to   = '';
	if ( $path ) {
		// Older article addresses without /blog/, or with a category in them.
		$post = get_page_by_path( basename( $path ), OBJECT, 'post' );
		$to   = $post && 'publish' === $post->post_status ? wp_make_link_relative( get_permalink( $post ) ) : '';
	}
	if ( $to ) {
		wp_safe_redirect( home_url( $to ), 301 );
		exit;
	}
}, 1 );
