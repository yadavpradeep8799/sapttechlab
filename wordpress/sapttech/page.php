<?php
get_header();
while ( have_posts() ) {
	the_post();
	if ( sapttech_is_designed() ) {
		the_content();
	} else {
		sapttech_hero( get_the_title(), has_excerpt() ? get_the_excerpt() : '' );
		echo '<section><div class="w"><div class="prose">';
		the_content();
		echo '</div></div></section>';
	}
}
get_footer();
