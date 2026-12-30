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
function sapttech_case_feature( $id, $style = '' ) {
	return '<div class="feat"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . '><div><h3>' . esc_html( get_the_title( $id ) ) . '</h3><p>' . esc_html( get_the_excerpt( $id ) ) . '</p><a class="btn" href="' . esc_url( get_permalink( $id ) ) . '">View case study</a></div><div class="shot">' . sapttech_case_image( $id ) . '</div></div>';
}
function sapttech_case_card( $id ) {
	$t = get_the_title( $id );
	return '<div class="pj">' . sapttech_case_image( $id ) . '<div><h3>' . esc_html( $t ) . '</h3><p>' . esc_html( get_the_excerpt( $id ) ) . '</p><a class="lk" href="' . esc_url( get_permalink( $id ) ) . '" aria-label="' . esc_attr( 'View case study: ' . $t ) . '">View case study</a></div></div>';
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

/** [sapttech_case_studies count="3"] is the work section on the homepage. */
add_shortcode( 'sapttech_case_studies', function ( $atts ) {
	$atts = shortcode_atts( array( 'count' => 3 ), $atts );
	$ids  = get_posts( array( 'post_type' => 'case_study', 'numberposts' => max( 1, (int) $atts['count'] ), 'orderby' => sapttech_case_order(), 'fields' => 'ids' ) );
	return '<div class="w"><div class="hd"><h2>' . esc_html( sapttech_get( 'work_heading' ) ) . '</h2><p>' . esc_html( sapttech_get( 'work_intro' ) ) . '</p></div>' . sapttech_case_list( $ids ) . '<div class="ct"><a class="btn bl" href="' . esc_url( get_post_type_archive_link( 'case_study' ) ) . '">See all case studies</a></div></div>';
} );
