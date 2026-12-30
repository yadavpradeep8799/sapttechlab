<?php
/** Blog, categories, tags and search results. */
get_header();
$ids   = wp_list_pluck( $wp_query->posts, 'ID' );
$lead  = is_home() && ! is_paged() && $ids ? array_shift( $ids ) : 0;
$title = is_home() ? sapttech_get( 'blog_heading' ) : ( is_search() ? 'Results for “' . get_search_query( false ) . '”' : wp_strip_all_tags( get_the_archive_title() ) );
?>
<div class="pg"><svg aria-hidden="true" viewBox="0 0 1440 700" preserveAspectRatio="xMaxYMin slice" fill="none" stroke="#EAE8E3" stroke-width="76"><path d="M860 150H1400V620H1010V900M330 760V520H-60"/></svg><div class="w"><div class="solo"><h1><?php echo esc_html( $title ); ?></h1>
<?php if ( is_home() && sapttech_get( 'blog_intro' ) ) : ?><p class="sub"><?php echo esc_html( sapttech_get( 'blog_intro' ) ); ?></p><?php endif; ?>
<?php get_search_form(); ?></div>
<?php if ( $lead ) : ?><a class="bl1" href="<?php echo esc_url( get_permalink( $lead ) ); ?>"><?php echo get_the_post_thumbnail( $lead, 'large', array( 'alt' => '' ) ); ?><div><?php echo sapttech_time( $lead ); // phpcs:ignore ?><h2><?php echo esc_html( get_the_title( $lead ) ); ?></h2><span class="lk">Read More</span></div></a><?php endif; ?>
</div></div>
<section><div class="w"><?php
if ( $ids ) {
	echo '<div class="bg">' . implode( '', array_map( 'sapttech_post_card', $ids ) ) . '</div>'; // phpcs:ignore
} elseif ( ! $lead ) {
	echo '<p>Nothing found. Try another search.</p>';
}
the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => 'Newer', 'next_text' => 'Older' ) );
?></div></section>
<?php
get_footer();
