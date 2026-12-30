<?php
/** Case studies: their own menu in the admin, listed at /case-study/. */
defined( 'ABSPATH' ) || exit;

function sapttech_register_case_studies() {
	register_post_type( 'case_study', array(
		'labels'        => array(
			'name'               => 'Case Studies',
			'singular_name'      => 'Case Study',
			'add_new'            => 'Add Case Study',
			'add_new_item'       => 'Add Case Study',
			'edit_item'          => 'Edit Case Study',
			'all_items'          => 'All Case Studies',
			'search_items'       => 'Search Case Studies',
			'not_found'          => 'No case studies found.',
			'featured_image'     => 'Project image',
			'set_featured_image' => 'Set project image',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-portfolio',
		'menu_position' => 6,
		'has_archive'   => 'case-study',
		'rewrite'       => array( 'slug' => 'case-study', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions', 'custom-fields' ),
	) );
}
add_action( 'init', 'sapttech_register_case_studies' );

/** Order: the "Order" number first (lowest on top), then newest. */
function sapttech_case_order() {
	return array( 'menu_order' => 'ASC', 'date' => 'DESC' );
}
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'case_study' ) ) {
		$q->set( 'orderby', sapttech_case_order() );
		$q->set( 'posts_per_page', -1 );
	}
} );

function sapttech_case_image( $id ) {
	return get_the_post_thumbnail( $id, 'large', array( 'class' => 'shotimg', 'alt' => get_the_title( $id ) . ' project' ) );
}
/** Where a card goes: the case study page, or another website when one is set in the page options. */
function sapttech_case_link( $id ) {
	$url = get_post_meta( $id, '_sapttech_url', true );
	return $url ? array( $url, 'Visit Website' ) : array( get_permalink( $id ), 'View Case Study' );
}
/** The excerpt as paragraphs, one per line. Lists show the first line only. */
function sapttech_case_text( $id, $full ) {
	$lines = array_filter( array_map( 'trim', explode( "\n", get_the_excerpt( $id ) ) ) );
	return implode( '', array_map( function ( $l ) {
		return '<p>' . esc_html( $l ) . '</p>';
	}, $full ? $lines : array_slice( $lines, 0, 1 ) ) );
}
// A case study that only points to another website has no page of its own.
add_action( 'template_redirect', function () {
	$url = is_singular( 'case_study' ) && ! is_preview() ? get_post_meta( get_queried_object_id(), '_sapttech_url', true ) : '';
	if ( $url ) {
		wp_redirect( esc_url_raw( $url ), 302 ); // phpcs:ignore WordPress.Security.SafeRedirect
		exit;
	}
} );
function sapttech_case_feature( $id, $style = '', $full = false ) {
	list( $url, $label ) = sapttech_case_link( $id );
	return '<div class="feat"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '><div><h3>' . esc_html( get_the_title( $id ) ) . '</h3>' . sapttech_case_text( $id, $full ) . '<a class="btn" href="' . esc_url( $url ) . '">' . $label . '</a></div><div class="shot">' . sapttech_case_image( $id ) . '</div></div>';
}
function sapttech_case_card( $id, $full = false ) {
	$t = get_the_title( $id );
	list( $url, $label ) = sapttech_case_link( $id );
	return '<div class="pj">' . sapttech_case_image( $id ) . '<div><h3>' . esc_html( $t ) . '</h3>' . sapttech_case_text( $id, $full ) . '<a class="lk" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label . ': ' . $t ) . '">' . $label . '</a></div></div>';
}
/** First one large, the rest in pairs. A last one without a partner is large too. */
function sapttech_case_list( $ids ) {
	if ( ! $ids ) {
		return '';
	}
	$html = sapttech_case_feature( array_shift( $ids ) );
	$last = count( $ids ) % 2 ? array_pop( $ids ) : 0;
	if ( $ids ) {
		$html .= '<div class="two">' . implode( '', array_map( 'sapttech_case_card', $ids ) ) . '</div>';
	}
	return $html . ( $last ? sapttech_case_feature( $last, 'margin:24px 0 0' ) : '' );
}

/** [sapttech_case_studies count="4"] is the work section on the homepage. */
add_shortcode( 'sapttech_case_studies', function ( $atts ) {
	$atts = shortcode_atts( array( 'count' => 4 ), $atts );
	$ids  = get_posts( array( 'post_type' => 'case_study', 'numberposts' => max( 1, (int) $atts['count'] ), 'orderby' => sapttech_case_order(), 'fields' => 'ids' ) );
	if ( ! $ids ) {
		return '';
	}
	$all  = esc_url( get_post_type_archive_link( 'case_study' ) );
	$html = sapttech_case_feature( array_shift( $ids ), '', true );
	$more = count( $ids ) % 2 ? '<div class="more"><h3>' . esc_html( sapttech_get( 'work_more' ) ) . '</h3><a class="btn" href="' . $all . '">See All Case Studies</a></div>' : '';
	if ( $ids ) {
		$html .= '<div class="two">' . implode( '', array_map( function ( $id ) {
			return sapttech_case_card( $id, true );
		}, $ids ) ) . $more . '</div>';
	}
	return '<div class="w"><div class="hd"><div><h2>' . esc_html( sapttech_get( 'work_heading' ) ) . '</h2></div><p>' . esc_html( sapttech_get( 'work_intro' ) ) . '</p></div>' . $html . ( $more ? '' : '<div class="ct"><a class="btn bl" href="' . $all . '">See All Case Studies</a></div>' ) . '</div>';
} );
