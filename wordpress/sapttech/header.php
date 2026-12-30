<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); $contact = sapttech_contact_link(); ?>
<header class="site"><div class="w"><div class="bar"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?> home"><img class="logo" src="<?php echo esc_url( sapttech_logo() ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></a><nav id="menu" aria-label="Main"><?php echo sapttech_main_menu(); // phpcs:ignore ?><a class="only-mobile" href="tel:<?php echo esc_attr( sapttech_get( 'phone_link' ) ); ?>"><?php echo esc_html( sapttech_get( 'phone' ) ); ?></a><a class="only-mobile" href="<?php echo esc_url( $contact ); ?>">Let’s talk</a></nav><div class="r"><a class="btn" href="<?php echo esc_url( $contact ); ?>">Let’s talk</a><button class="burger" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="menu"><svg class="lucide lucide-menu" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" > <path d="M4 5h16" /> <path d="M4 12h16" /> <path d="M4 19h16" /> </svg></button></div></div></div></header>

<main id="top">
