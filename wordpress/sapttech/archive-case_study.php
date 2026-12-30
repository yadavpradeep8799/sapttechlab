<?php
get_header();
sapttech_hero( sapttech_get( 'cases_heading' ), sapttech_get( 'cases_intro' ), sapttech_get( 'cases_button' ) ? '<div class="bs"><a class="btn" href="#contact">' . esc_html( sapttech_get( 'cases_button' ) ) . '</a></div>' : '' );
echo '<section class="tn" style="padding-top:0"><div class="w">' . sapttech_case_list( wp_list_pluck( $wp_query->posts, 'ID' ) ) . '</div></section>'; // phpcs:ignore
get_footer();
