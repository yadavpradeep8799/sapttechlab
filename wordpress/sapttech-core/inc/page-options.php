<?php
/** Search title, search description and contact section options for pages, posts and case studies. */
defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes', function ( $type ) {
	if ( in_array( $type, array( 'page', 'post', 'case_study' ), true ) ) {
		add_meta_box( 'sapttech-page', 'SaptTech page options', 'sapttech_page_box', $type, 'normal' );
	}
} );
function sapttech_page_box( $post ) {
	wp_nonce_field( 'sapttech_page', 'sapttech_page_nonce' );
	$m = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_sapttech_' . $k, true );
	};
	echo '<p><label><strong>Title in Google</strong><br><input class="widefat" name="sapttech_seo_title" value="' . esc_attr( $m( 'seo_title' ) ) . '"></label></p>';
	echo '<p><label><strong>Description in Google</strong><br><textarea class="widefat" rows="2" name="sapttech_desc">' . esc_textarea( $m( 'desc' ) ) . '</textarea></label></p>';
	echo '<p><label><strong>Service selected in the contact form</strong><br><select name="sapttech_service"><option value="">None</option>';
	foreach ( array_filter( array_map( 'trim', explode( "\n", sapttech_get( 'services' ) ) ) ) as $s ) {
		echo '<option' . selected( $s, $m( 'service' ), false ) . '>' . esc_html( $s ) . '</option>';
	}
	echo '</select></label></p><p><label><input type="checkbox" name="sapttech_hide_cta" value="1"' . checked( '1', $m( 'hide_cta' ), false ) . '> Hide the contact section at the bottom</label></p>';
}
add_action( 'save_post', function ( $id ) {
	if ( ! isset( $_POST['sapttech_page_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sapttech_page_nonce'] ), 'sapttech_page' ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( array( 'seo_title', 'desc', 'service', 'hide_cta' ) as $k ) {
		update_post_meta( $id, '_sapttech_' . $k, isset( $_POST[ 'sapttech_' . $k ] ) ? sanitize_text_field( $_POST[ 'sapttech_' . $k ] ) : '' );
	}
} );

/** An SEO plugin takes over titles and descriptions when one is active. */
function sapttech_has_seo_plugin() {
	return defined( 'AIOSEO_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
}
add_filter( 'document_title_parts', function ( $p ) {
	if ( sapttech_has_seo_plugin() ) {
		return $p;
	}
	if ( is_post_type_archive( 'case_study' ) ) {
		$p['title'] = 'Case Studies';
	}
	$t = is_singular() ? get_post_meta( get_queried_object_id(), '_sapttech_seo_title', true ) : '';
	if ( $t ) {
		$p['title'] = $t;
		if ( is_front_page() ) {
			unset( $p['tagline'], $p['site'] );
		}
	}
	return $p;
} );
add_action( 'wp_head', function () {
	if ( sapttech_has_seo_plugin() ) {
		return;
	}
	$d = '';
	if ( is_singular() ) {
		$id = get_queried_object_id();
		$d  = get_post_meta( $id, '_sapttech_desc', true );
		$d  = $d ? $d : ( is_singular( array( 'post', 'case_study' ) ) ? get_the_excerpt( $id ) : '' );
	} elseif ( is_home() ) {
		$d = sapttech_get( 'blog_intro' );
	} elseif ( is_post_type_archive( 'case_study' ) ) {
		$d = sapttech_get( 'cases_intro' );
	}
	if ( $d ) {
		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $d ) ) . '">' . "\n";
	}
	if ( is_singular() ) {
		echo '<meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '">' . "\n";
		if ( has_post_thumbnail() ) {
			echo '<meta property="og:image" content="' . esc_url( get_the_post_thumbnail_url( null, 'large' ) ) . '">' . "\n";
		}
	}
}, 5 );
