<?php
get_header();
sapttech_hero( sapttech_get( 'cases_heading' ), sapttech_get( 'cases_intro' ) );
echo '<section class="tn tight"><div class="w">' . sapttech_case_list( wp_list_pluck( $wp_query->posts, 'ID' ) ) . '</div></section>'; // phpcs:ignore
get_footer();
