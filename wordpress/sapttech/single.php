<?php
get_header();
while ( have_posts() ) {
	the_post();
	sapttech_hero( get_the_title(), '', sapttech_time( get_the_ID() ), 'post' );
	echo '<section><div class="w"><article>';
	the_post_thumbnail( 'full', array( 'class' => 'cover', 'loading' => 'eager' ) );
	echo '<div class="prose">';
	the_content();
	wp_link_pages();
	echo '</div></article></div></section>';
	$more = get_posts( array( 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ), 'fields' => 'ids' ) );
	if ( $more ) {
		echo '<section class="tight"><div class="w"><div class="sh"><h2>More articles</h2></div><div class="bg">' . implode( '', array_map( 'sapttech_post_card', $more ) ) . '</div></div></section>'; // phpcs:ignore
	}
}
get_footer();
