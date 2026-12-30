<?php
if ( ! sapttech_hide_cta() ) {
	get_template_part( 'parts/contact' );
}
$social = array_filter( array( 'Facebook' => sapttech_get( 'facebook' ), 'LinkedIn' => sapttech_get( 'linkedin' ), 'Instagram' => sapttech_get( 'instagram' ) ) );
?>
</main>

<footer><div class="w"><div class="ft"><div><img class="logo" src="<?php echo esc_url( sapttech_logo() ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><p><?php echo esc_html( sapttech_get( 'footer_text' ) ); ?></p><div class="soc"><?php foreach ( $social as $n => $u ) { echo '<a href="' . esc_url( $u ) . '">' . esc_html( $n ) . '</a>'; } ?></div></div>
<div><h3>Company</h3><?php sapttech_footer_menu( 'footer_company' ); ?></div>
<div><h3>Solutions</h3><?php sapttech_footer_menu( 'footer_solutions' ); ?></div>
<div><h3>Contact</h3><ul><li><a href="mailto:<?php echo esc_attr( sapttech_get( 'email' ) ); ?>"><?php echo esc_html( sapttech_get( 'email' ) ); ?></a></li><li><a href="tel:<?php echo esc_attr( sapttech_get( 'phone_link' ) ); ?>"><?php echo esc_html( sapttech_get( 'phone' ) ); ?></a></li><li><?php echo esc_html( sapttech_get( 'address' ) ); ?></li></ul></div>
</div><div class="bt"><span>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></span><span class="lgk"><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a> <a href="<?php echo esc_url( home_url( '/terms-and-conditions/' ) ); ?>">Terms &amp; Conditions</a></span><a class="wa" href="<?php echo esc_url( sapttech_get( 'whatsapp_link' ) ); ?>"><svg class="lucide lucide-message-circle" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" > <path d="M2.992 16.342a2 2 0 0 1 .094 1.167l-1.065 3.29a1 1 0 0 0 1.236 1.168l3.413-.998a2 2 0 0 1 1.099.092 10 10 0 1 0-4.777-4.719" /> </svg>Chat on WhatsApp</a></div></div></footer>
<?php wp_footer(); ?>
</body>
</html>
