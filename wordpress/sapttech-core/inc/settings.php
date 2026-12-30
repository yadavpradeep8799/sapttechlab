<?php
/** Site details: one place for phone, email, address and social links. */
defined( 'ABSPATH' ) || exit;

function sapttech_fields() {
	return array(
		'phone'          => array( 'Phone', '+91-7303139390', 'text' ),
		'whatsapp'       => array( 'WhatsApp number', '+91-7303139390', 'text' ),
		'email'          => array( 'Email shown on the site', 'info@sapttechlabs.com', 'email' ),
		'lead_email'     => array( 'Send new leads to', 'info@sapttechlabs.com', 'emails' ),
		'address'        => array( 'Address', '3rd Floor, Plot A-110, Majestic Omnia, Sector 4, Noida, Uttar Pradesh 201301', 'textarea' ),
		'facebook'       => array( 'Facebook link', 'https://www.facebook.com/profile.php?id=100064648586910', 'url' ),
		'linkedin'       => array( 'LinkedIn link', 'https://www.linkedin.com/company/sapttech-labs-llp/', 'url' ),
		'instagram'      => array( 'Instagram link', 'https://www.instagram.com/sapttechlabs/', 'url' ),
		'footer_text'    => array( 'Footer text', 'SaptTech Labs is a digital marketing and web/app development company. We offer SEM and Performance Marketing, Social Media Marketing & Website/App Design & Development Services.', 'textarea' ),
		'cta_heading'    => array( 'Contact section heading', 'Have A Project? Let’s Talk', 'text' ),
		'cta_text'       => array( 'Contact section text', 'Let’s build something extraordinary together.', 'textarea' ),
		'services'       => array( 'Services in the contact form (one per line)', "Web & App Development\nDigital Marketing & Growth\nDesign & Branding\nBusiness Technology", 'textarea' ),
		'blog_heading'   => array( 'Blog page heading', 'Blog', 'text' ),
		'blog_intro'     => array( 'Blog page intro', '', 'textarea' ),
		'cases_heading'  => array( 'Case studies page heading', 'Our Success Stories', 'text' ),
		'cases_intro'    => array( 'Case studies page intro', 'Accelerating Traffic and Revenue Through Data Intelligence', 'textarea' ),
		'cases_button'   => array( 'Case studies page button', 'Get Free Proposal', 'text' ),
		'cases_title'    => array( 'Case studies page title in Google', 'Client Success Stories | SaptTech Labs Case Studies', 'text' ),
		'cases_desc'     => array( 'Case studies page description in Google', 'From web and app development to performance-driven marketing, our case studies reveal how SaptTech Labs helps brands achieve real digital success.', 'textarea' ),
		'work_heading'   => array( 'Homepage work heading', 'Work That Speaks.', 'text' ),
		'work_intro'     => array( 'Homepage work intro', 'Technology and digital marketing under one roof, so what we build is also built to be found.', 'textarea' ),
		'work_more'      => array( 'Homepage work: last tile', 'There Is Still More To See', 'text' ),
	);
}

/** Read one setting, or a derived value: phone_link, whatsapp_link. */
function sapttech_get( $key ) {
	if ( 'phone_link' === $key ) {
		return preg_replace( '/[^0-9+]/', '', sapttech_get( 'phone' ) );
	}
	if ( 'whatsapp_link' === $key ) {
		return 'https://wa.me/' . preg_replace( '/\D/', '', sapttech_get( 'whatsapp' ) );
	}
	$saved  = get_option( 'sapttech_settings', array() );
	$fields = sapttech_fields();
	return isset( $saved[ $key ] ) ? $saved[ $key ] : ( isset( $fields[ $key ] ) ? $fields[ $key ][1] : '' );
}

/** Pages can use {{phone}}, {{phone_link}}, {{whatsapp}}, {{email}} and {{address}}. */
function sapttech_tokens( $text ) {
	if ( false === strpos( $text, '{{' ) ) {
		return $text;
	}
	return strtr( $text, array(
		'{{phone}}'      => esc_html( sapttech_get( 'phone' ) ),
		'{{phone_link}}' => esc_attr( sapttech_get( 'phone_link' ) ),
		'{{whatsapp}}'   => esc_url( sapttech_get( 'whatsapp_link' ) ),
		'{{email}}'      => esc_html( sapttech_get( 'email' ) ),
		'{{address}}'    => esc_html( sapttech_get( 'address' ) ),
	) );
}
add_filter( 'the_content', 'sapttech_tokens', 20 );

add_action( 'admin_menu', function () {
	add_menu_page( 'Site details', 'Site details', 'manage_options', 'sapttech-settings', 'sapttech_settings_page', 'dashicons-id-alt', 27 );
} );

add_action( 'admin_init', function () {
	register_setting( 'sapttech', 'sapttech_settings', array( 'sanitize_callback' => 'sapttech_sanitize_settings' ) );
} );

function sapttech_sanitize_settings( $in ) {
	$out = array();
	foreach ( sapttech_fields() as $key => $f ) {
		$v = isset( $in[ $key ] ) ? (string) $in[ $key ] : $f[1];
		if ( 'url' === $f[2] ) {
			$v = esc_url_raw( $v );
		} elseif ( 'email' === $f[2] ) {
			$v = sanitize_email( $v );
		} elseif ( 'emails' === $f[2] ) {
			$v = implode( ', ', array_filter( array_map( 'sanitize_email', explode( ',', $v ) ) ) );
		} elseif ( 'textarea' === $f[2] ) {
			$v = sanitize_textarea_field( $v );
		} else {
			$v = sanitize_text_field( $v );
		}
		$out[ $key ] = $v;
	}
	return $out;
}

function sapttech_settings_page() {
	echo '<div class="wrap"><h1>Site details</h1><p>Changes here show on every page of the website.</p>';
	settings_errors();
	echo '<form method="post" action="options.php">';
	settings_fields( 'sapttech' );
	echo '<table class="form-table" role="presentation">';
	foreach ( sapttech_fields() as $key => $f ) {
		$name = 'sapttech_settings[' . $key . ']';
		echo '<tr><th scope="row"><label for="st-' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . '</label></th><td>';
		if ( 'textarea' === $f[2] ) {
			echo '<textarea class="large-text" rows="' . ( 'services' === $key ? 5 : 2 ) . '" id="st-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( sapttech_get( $key ) ) . '</textarea>';
		} else {
			echo '<input class="regular-text" type="text" id="st-' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( sapttech_get( $key ) ) . '">';
		}
		if ( 'lead_email' === $key ) {
			echo '<p class="description">Separate several addresses with commas. Every lead is also saved under Leads.</p>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
	submit_button();
	echo '</form></div>';
}
