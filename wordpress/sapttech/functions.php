<?php
/** SaptTech Labs theme. */
defined( 'ABSPATH' ) || exit;

// The theme needs the SaptTech Core plugin for its settings, form and case studies.
if ( ! function_exists( 'sapttech_get' ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>The SaptTech Labs theme needs the <strong>SaptTech Core</strong> plugin. Please activate it under Plugins.</p></div>';
	} );
	if ( ! is_admin() && ! ( defined( 'WP_CLI' ) && WP_CLI ) && 'wp-login.php' !== $GLOBALS['pagenow'] ) {
		wp_die( 'This website is being set up. Please check back soon.', '', array( 'response' => 503 ) );
	}
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'css/style.css', 'css/pages.css', 'css/editor.css' ) );
	register_nav_menus( array( 'main' => 'Main menu', 'footer_company' => 'Footer: Company', 'footer_solutions' => 'Footer: Solutions' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	foreach ( array( 'style', 'pages', 'wp', 'fit' ) as $f ) {
		wp_enqueue_style( 'sapttech-' . $f, get_theme_file_uri( "css/$f.css" ), array(), filemtime( get_theme_file_path( "css/$f.css" ) ) );
	}
	wp_enqueue_script( 'sapttech', get_theme_file_uri( 'js/main.js' ), array(), filemtime( get_theme_file_path( 'js/main.js' ) ), true );
	wp_enqueue_script( 'sapttech-fit', get_theme_file_uri( 'js/fit.js' ), array( 'sapttech' ), filemtime( get_theme_file_path( 'js/fit.js' ) ), true );
	wp_dequeue_style( 'classic-theme-styles' );
} );
add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_theme_file_uri( 'images/favicon.png' ) ) . '">' . "\n";
	}
} );

function sapttech_logo() {
	$id = get_theme_mod( 'custom_logo' );
	$u  = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
	return $u ? $u : get_theme_file_uri( 'images/logo.png' );
}
function sapttech_hide_cta() {
	return is_404() || ( is_singular() && '1' === get_post_meta( get_queried_object_id(), '_sapttech_hide_cta', true ) );
}
/** Heading of the contact section: the page's own, or the one from Site details with its text. */
function sapttech_cta_text() {
	$id    = is_singular() ? get_queried_object_id() : 0;
	$own   = $id ? get_post_meta( $id, '_sapttech_cta_heading', true ) : '';
	$label = $id ? get_post_meta( $id, '_sapttech_cta_label', true ) : '';
	$text  = $own ? '' : sapttech_get( 'cta_text' );
	return ( $label ? '<p class="ey">' . esc_html( $label ) . '</p>' : '' ) . '<h2>' . esc_html( $own ? $own : sapttech_get( 'cta_heading' ) ) . '</h2>' . ( $text ? "\n" . '<p class="m">' . esc_html( $text ) . '</p>' : '' );
}
/** The contact section on this page, or the contact page when there is none. */
function sapttech_contact_link() {
	return ! sapttech_hide_cta() || is_page( 'contact-us' ) ? '#contact' : home_url( '/contact-us/' );
}

/** Pages built from full-width sections bring their own hero. Plain ones get it from the title. */
function sapttech_is_designed( $post = null ) {
	return false !== strpos( get_post( $post )->post_content, 'class="pg"' ) || is_front_page();
}
function sapttech_hero( $title, $intro = '', $extra = '', $class = '' ) {
	echo '<div class="pg' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '"><svg aria-hidden="true" viewBox="0 0 1440 700" preserveAspectRatio="xMaxYMin slice" fill="none" stroke="#EAE8E3" stroke-width="76"><path d="M860 150H1400V620H1010V900M330 760V520H-60"/></svg><div class="w"><div class="solo">' . ( 'post' === $class ? $extra : '' ) . '<h1>' . esc_html( $title ) . '</h1>' . ( $intro ? '<p class="sub">' . esc_html( $intro ) . '</p>' : '' ) . ( 'post' === $class ? '' : $extra ) . '</div></div></div>'; // phpcs:ignore
}
function sapttech_time( $id ) {
	return '<time datetime="' . esc_attr( get_the_date( 'Y-m-d', $id ) ) . '">' . esc_html( get_the_date( 'j F Y', $id ) ) . '</time>';
}
function sapttech_post_card( $id ) {
	return '<a href="' . esc_url( get_permalink( $id ) ) . '">' . get_the_post_thumbnail( $id, 'medium_large', array( 'alt' => '' ) ) . sapttech_time( $id ) . '<h3>' . esc_html( get_the_title( $id ) ) . '</h3></a>';
}

require __DIR__ . '/parts/menu.php';

// The hand-made sections already use the right punctuation and markup.
add_filter( 'run_wptexturize', '__return_false' );
add_filter( 'excerpt_length', function () { return 28; } );
add_filter( 'excerpt_more', function () { return '…'; } );
