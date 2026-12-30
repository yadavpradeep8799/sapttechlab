<?php
/**
 * Menus. Edit them under Appearance > Menus.
 * Top level: links. Second level: dropdown links, or column headings when they have links below them.
 * CSS class "dp-services", "dp-technologies", "dp-industries" or "dp-cloud" on a top item picks the dropdown layout.
 * CSS class "icon-react" on a link shows images/tech/react.svg. A description shows under the link.
 */
defined( 'ABSPATH' ) || exit;

function sapttech_menu_tree( $location ) {
	$loc   = get_nav_menu_locations();
	$items = empty( $loc[ $location ] ) ? array() : (array) wp_get_nav_menu_items( $loc[ $location ] );
	$tree  = array();
	foreach ( array_filter( $items ) as $i ) {
		$tree[ (int) $i->menu_item_parent ][] = $i;
	}
	return $tree;
}
function sapttech_path( $url ) {
	return trailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
}
/** Is this link the current page, or (for blog and case studies) the list it belongs to? */
function sapttech_is_current( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( is_404() || wp_parse_url( $url, PHP_URL_FRAGMENT ) || ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) ) {
		return false;
	}
	$p    = sapttech_path( $url );
	$here = sapttech_path( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/' );
	return $p === $here || ( sapttech_path( home_url( '/' ) ) !== $p && in_array( basename( $p ), array( 'blog', 'case-study' ), true ) && 0 === strpos( $here, $p ) );
}
function sapttech_menu_link( $i ) {
	$icon = '';
	foreach ( (array) $i->classes as $c ) {
		if ( preg_match( '/^icon-([a-z0-9-]+)$/', $c, $m ) && file_exists( get_theme_file_path( "images/tech/$m[1].svg" ) ) ) {
			$icon = '<i><img src="' . esc_url( get_theme_file_uri( "images/tech/$m[1].svg" ) ) . '" alt=""></i>';
		}
	}
	$text = $i->description ? '<strong>' . esc_html( $i->title ) . '</strong><span>' . esc_html( $i->description ) . '</span>' : $icon . esc_html( $i->title );
	return '<a href="' . esc_url( $i->url ) . '"' . ( sapttech_is_current( $i->url ) ? ' aria-current="page"' : '' ) . ( $i->target ? ' target="_blank" rel="noopener"' : '' ) . '>' . $text . '</a>';
}
function sapttech_main_menu() {
	$tree = sapttech_menu_tree( 'main' );
	$html = '';
	foreach ( isset( $tree[0] ) ? $tree[0] : array() as $top ) {
		if ( empty( $tree[ $top->ID ] ) ) {
			$html .= sapttech_menu_link( $top );
			continue;
		}
		$body = '';
		foreach ( $tree[ $top->ID ] as $kid ) {
			if ( empty( $tree[ $kid->ID ] ) ) {
				$body .= sapttech_menu_link( $kid );
				continue;
			}
			$links = implode( '', array_map( 'sapttech_menu_link', $tree[ $kid->ID ] ) );
			$wide  = in_array( 'dl-loc', (array) $kid->classes, true );
			$body .= '<div' . ( $wide ? ' class="dl-loc"' : '' ) . '><b>' . esc_html( $kid->title ) . '</b>' . ( $wide ? "<div>$links</div>" : $links ) . '</div>';
		}
		$layout = implode( ' ', array_map( 'sanitize_html_class', preg_grep( '/^dp-/', (array) $top->classes ) ) );
		$id     = 'dd-' . $top->ID;
		$html  .= '<div class="dd"><button type="button" class="dt' . ( strpos( $body, 'aria-current' ) ? ' on' : '' ) . '" aria-expanded="false" aria-controls="' . $id . '">' . esc_html( $top->title ) . '<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></button><div class="dp ' . ( $layout ? $layout : 'dp-auto' ) . '" id="' . $id . '">' . $body . '</div></div>';
	}
	return $html;
}
function sapttech_footer_menu( $location ) {
	$tree = sapttech_menu_tree( $location );
	echo '<ul>';
	foreach ( isset( $tree[0] ) ? $tree[0] : array() as $i ) {
		echo '<li><a href="' . esc_url( $i->url ) . '">' . esc_html( $i->title ) . '</a></li>';
	}
	echo '</ul>';
}
