<?php
get_header();
sapttech_hero( 'We could not find that page', 'It may have moved. Try the homepage, or tell us what you were looking for.', '<div class="bs"><a class="btn" href="' . esc_url( home_url( '/' ) ) . '">Go to homepage</a><a class="btn wh" href="' . esc_url( home_url( '/contact-us/' ) ) . '">Contact us</a></div>' );
get_footer();
