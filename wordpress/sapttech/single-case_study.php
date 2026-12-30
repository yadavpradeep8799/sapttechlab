<?php
get_header();
while ( have_posts() ) {
	the_post();
	if ( sapttech_is_designed() ) {
		the_content();
	} else {
		sapttech_hero( get_the_title(), get_the_excerpt() );
		echo '<section><div class="w">';
		the_post_thumbnail( 'full', array( 'class' => 'cover' ) );
		echo '<div class="prose">';
		the_content();
		echo '</div></div></section>';
	}
}
get_footer();
