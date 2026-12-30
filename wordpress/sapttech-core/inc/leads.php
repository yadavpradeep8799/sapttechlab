<?php
/** Contact form and the Leads screen. */
defined( 'ABSPATH' ) || exit;

function sapttech_lead_statuses() {
	return array( 'new' => 'New', 'contacted' => 'Contacted', 'won' => 'Won', 'lost' => 'Lost' );
}

add_action( 'init', function () {
	$cap = 'edit_others_posts'; // Editors and administrators.
	register_post_type( 'sapttech_lead', array(
		'labels'          => array( 'name' => 'Leads', 'singular_name' => 'Lead', 'edit_item' => 'Lead', 'all_items' => 'All Leads', 'search_items' => 'Search Leads', 'not_found' => 'No leads yet.' ),
		'public'          => false,
		'show_ui'         => true,
		'show_in_rest'    => false,
		'menu_icon'       => 'dashicons-email-alt',
		'menu_position'   => 3,
		'supports'        => false,
		'map_meta_cap'    => false,
		'capabilities'    => array(
			'edit_post' => $cap, 'read_post' => $cap, 'delete_post' => $cap, 'edit_posts' => $cap, 'edit_others_posts' => $cap,
			'publish_posts' => $cap, 'read_private_posts' => $cap, 'delete_posts' => $cap, 'delete_others_posts' => $cap,
			'delete_private_posts' => $cap, 'delete_published_posts' => $cap, 'edit_private_posts' => $cap, 'edit_published_posts' => $cap,
			'create_posts' => 'do_not_allow',
		),
	) );
} );

function sapttech_form( $service = '' ) {
	$opts = '';
	foreach ( array_filter( array_map( 'trim', explode( "\n", sapttech_get( 'services' ) ) ) ) as $s ) {
		$opts .= '<option' . selected( $s, $service, false ) . '>' . esc_html( $s ) . '</option>';
	}
	$state = isset( $_GET['lead'] ) ? sanitize_key( $_GET['lead'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$note  = 'sent' === $state ? sapttech_lead_message( true ) : ( 'error' === $state ? sapttech_lead_message( false ) : '' );
	ob_start(); ?>
<form class="form" id="contact-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
<input type="hidden" name="action" value="sapttech_lead"><input type="hidden" name="page" value="<?php echo esc_attr( wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/', PHP_URL_PATH ) ); ?>">
<label class="hp" aria-hidden="true">Leave this empty<input name="website" type="text" tabindex="-1" autocomplete="off"></label>
<label>Name<input name="name" type="text" maxlength="100" placeholder="Your full name" autocomplete="name" required></label>
<label>Phone<input name="phone" type="tel" maxlength="30" placeholder="+91" autocomplete="tel" required></label>
<label class="f">Email<input name="email" type="email" maxlength="150" placeholder="you@company.com" autocomplete="email" required></label>
<label class="f">What do you need?<select name="service" required><option value="" disabled<?php echo $service ? '' : ' selected'; ?>>Choose a service</option><?php echo $opts; // phpcs:ignore ?></select></label>
<label class="f">Project details<textarea class="t" name="details" maxlength="5000" placeholder="What are you trying to build or improve?"></textarea></label>
<button class="btn f" type="submit">Send project details</button><p class="f note" role="status"<?php echo $note ? '' : ' hidden'; ?>><?php echo esc_html( $note ); ?></p></form>
	<?php
	return str_replace( array( "\n", "\t" ), '', ob_get_clean() );
}
add_shortcode( 'sapttech_form', function ( $atts ) {
	$atts = shortcode_atts( array( 'service' => (string) get_post_meta( get_the_ID(), '_sapttech_service', true ) ), $atts );
	return sapttech_form( $atts['service'] );
} );

function sapttech_lead_message( $ok ) {
	return $ok ? 'Thank you. We have your details and will get back to you soon.' : 'We could not send this. Please check your details and try again, or call us on ' . sapttech_get( 'phone' ) . '.';
}

add_action( 'admin_post_nopriv_sapttech_lead', 'sapttech_handle_lead' );
add_action( 'admin_post_sapttech_lead', 'sapttech_handle_lead' );

// No nonce on purpose: visitors are not logged in, and a cached page would serve an expired one.
function sapttech_handle_lead() {
	$post = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification
	$get  = function ( $k, $max ) use ( $post ) {
		return isset( $post[ $k ] ) && is_string( $post[ $k ] ) ? mb_substr( trim( $post[ $k ] ), 0, $max ) : '';
	};
	$lead = array(
		'name'    => sanitize_text_field( $get( 'name', 100 ) ),
		'phone'   => sanitize_text_field( $get( 'phone', 30 ) ),
		'email'   => sanitize_email( $get( 'email', 150 ) ),
		'service' => sanitize_text_field( $get( 'service', 100 ) ),
		'details' => sanitize_textarea_field( $get( 'details', 5000 ) ),
		'page'    => esc_url_raw( $get( 'page', 200 ) ),
	);
	$page = '/' . ltrim( (string) wp_parse_url( $lead['page'], PHP_URL_PATH ), '/' );
	$lead['page'] = $page;

	if ( '' !== $get( 'website', 200 ) ) {
		sapttech_lead_reply( true, $page ); // A bot filled the hidden field: say thanks, save nothing.
	}
	$digits = strlen( preg_replace( '/\D/', '', $lead['phone'] ) );
	if ( '' === $lead['name'] || ! is_email( $lead['email'] ) || $digits < 6 || $digits > 15 ) {
		sapttech_lead_reply( false, $page, 400 );
	}
	// At most 5 leads in 10 minutes from one visitor.
	$key  = 'sapttech_l_' . substr( wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '' ), 0, 20 );
	$sent = (int) get_transient( $key );
	if ( $sent >= 5 ) {
		sapttech_lead_reply( false, $page, 429 );
	}
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'sapttech_lead', 'post_status' => 'private', 'post_title' => $lead['name'] ) ) );
	if ( ! $id || is_wp_error( $id ) ) {
		sapttech_lead_reply( false, $page, 500 );
	}
	set_transient( $key, $sent + 1, 10 * MINUTE_IN_SECONDS );
	foreach ( $lead as $k => $v ) {
		update_post_meta( $id, '_lead_' . $k, wp_slash( $v ) );
	}
	update_post_meta( $id, '_lead_status', 'new' );

	$body = "New enquiry from the website\n\nName: {$lead['name']}\nPhone: {$lead['phone']}\nEmail: {$lead['email']}\nService: {$lead['service']}\nPage: " . home_url( $page ) . "\n\n{$lead['details']}\n\nOpen in WordPress: " . admin_url( 'post.php?post=' . $id . '&action=edit' );
	$to   = array_filter( array_map( 'trim', explode( ',', sapttech_get( 'lead_email' ) ) ) );
	$ok   = $to && wp_mail( $to, 'New website lead: ' . $lead['name'], $body, array( 'Reply-To: ' . $lead['email'] ) );
	update_post_meta( $id, '_lead_mailed', $ok ? 'yes' : 'no' );
	sapttech_lead_reply( true, $page );
}

function sapttech_lead_reply( $ok, $page, $code = 200 ) {
	if ( ! empty( $_POST['ajax'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_send_json( array( 'ok' => $ok, 'message' => sapttech_lead_message( $ok ) ), $ok ? 200 : $code );
	}
	wp_safe_redirect( add_query_arg( 'lead', $ok ? 'sent' : 'error', home_url( $page ) ) . '#contact' );
	exit;
}

/* ---- Admin ---- */

add_filter( 'manage_sapttech_lead_posts_columns', function () {
	return array( 'cb' => '<input type="checkbox">', 'title' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'service' => 'Service', 'page' => 'From page', 'status' => 'Status', 'mailed' => 'Email alert', 'date' => 'Date' );
} );
add_action( 'manage_sapttech_lead_posts_custom_column', function ( $col, $id ) {
	$v = (string) get_post_meta( $id, '_lead_' . $col, true );
	if ( 'phone' === $col ) {
		echo '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $v ) ) . '">' . esc_html( $v ) . '</a>';
	} elseif ( 'email' === $col ) {
		echo '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
	} elseif ( 'status' === $col ) {
		$s = sapttech_lead_statuses();
		echo 'new' === $v ? '<strong>New</strong>' : esc_html( isset( $s[ $v ] ) ? $s[ $v ] : $v );
	} elseif ( 'mailed' === $col ) {
		echo 'yes' === $v ? 'Sent' : 'Not sent';
	} else {
		echo esc_html( $v );
	}
}, 10, 2 );
add_filter( 'display_post_states', function ( $states, $post ) {
	return 'sapttech_lead' === $post->post_type ? array() : $states;
}, 10, 2 );
add_filter( 'post_row_actions', function ( $a, $post ) {
	if ( 'sapttech_lead' === $post->post_type ) {
		unset( $a['inline hide-if-no-js'], $a['view'] );
	}
	return $a;
}, 10, 2 );
add_filter( 'bulk_actions-edit-sapttech_lead', function ( $a ) {
	unset( $a['edit'] );
	return $a;
} );

add_action( 'admin_menu', function () {
	global $menu;
	$n = count( get_posts( array( 'post_type' => 'sapttech_lead', 'post_status' => 'private', 'numberposts' => 100, 'fields' => 'ids', 'meta_key' => '_lead_status', 'meta_value' => 'new' ) ) );
	foreach ( (array) $menu as $i => $m ) {
		if ( $n && 'edit.php?post_type=sapttech_lead' === $m[2] ) {
			$menu[ $i ][0] .= ' <span class="awaiting-mod"><span>' . (int) $n . '</span></span>'; // phpcs:ignore
		}
	}
}, 99 );

add_action( 'add_meta_boxes_sapttech_lead', function () {
	remove_meta_box( 'submitdiv', 'sapttech_lead', 'side' );
	remove_meta_box( 'slugdiv', 'sapttech_lead', 'normal' );
	add_meta_box( 'sapttech-lead', 'Enquiry', 'sapttech_lead_box', 'sapttech_lead', 'normal', 'high' );
} );
function sapttech_lead_box( $post ) {
	wp_nonce_field( 'sapttech_lead_save', 'sapttech_lead_nonce' );
	$m = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_lead_' . $k, true );
	};
	echo '<table class="form-table"><tr><th>Name</th><td>' . esc_html( $m( 'name' ) ) . '</td></tr>';
	echo '<tr><th>Phone</th><td><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $m( 'phone' ) ) ) . '">' . esc_html( $m( 'phone' ) ) . '</a></td></tr>';
	echo '<tr><th>Email</th><td><a href="mailto:' . esc_attr( $m( 'email' ) ) . '">' . esc_html( $m( 'email' ) ) . '</a></td></tr>';
	foreach ( array( 'service' => 'Service', 'page' => 'From page' ) as $k => $l ) {
		echo '<tr><th>' . esc_html( $l ) . '</th><td>' . esc_html( $m( $k ) ) . '</td></tr>';
	}
	echo '<tr><th>Received</th><td>' . esc_html( get_the_date( 'j F Y, g:i a', $post ) ) . '</td></tr>';
	echo '<tr><th>Project details</th><td>' . nl2br( esc_html( $m( 'details' ) ) ) . '</td></tr>';
	echo '<tr><th><label for="lead_status">Status</label></th><td><select id="lead_status" name="lead_status">';
	foreach ( sapttech_lead_statuses() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $k, $m( 'status' ), false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></td></tr><tr><th><label for="lead_notes">Your notes</label></th><td><textarea class="large-text" rows="4" id="lead_notes" name="lead_notes">' . esc_textarea( $m( 'notes' ) ) . '</textarea></td></tr></table>';
	echo '<input type="hidden" name="post_status" value="private">';
	submit_button( 'Save' );
}
add_action( 'save_post_sapttech_lead', function ( $id ) {
	if ( ! isset( $_POST['sapttech_lead_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sapttech_lead_nonce'] ), 'sapttech_lead_save' ) || ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$s = isset( $_POST['lead_status'] ) ? sanitize_key( $_POST['lead_status'] ) : 'new';
	if ( array_key_exists( $s, sapttech_lead_statuses() ) ) {
		update_post_meta( $id, '_lead_status', $s );
	}
	update_post_meta( $id, '_lead_notes', isset( $_POST['lead_notes'] ) ? sanitize_textarea_field( $_POST['lead_notes'] ) : '' );
} );

// Search leads by phone, email or details as well as name.
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'sapttech_lead' !== $q->get( 'post_type' ) || ! $q->get( 's' ) ) {
		return;
	}
	$or = array( 'relation' => 'OR' );
	foreach ( array( 'name', 'phone', 'email', 'service', 'details' ) as $k ) {
		$or[] = array( 'key' => '_lead_' . $k, 'value' => $q->get( 's' ), 'compare' => 'LIKE' );
	}
	$q->set( 'meta_query', $or );
	$q->set( 's', '' );
} );

// Download as CSV.
add_action( 'manage_posts_extra_tablenav', function ( $where ) {
	if ( 'top' === $where && 'sapttech_lead' === get_current_screen()->post_type ) {
		echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sapttech_leads_csv' ), 'sapttech_csv' ) ) . '">Download CSV</a>';
	}
} );
function sapttech_csv_cell( $v ) {
	$v = (string) $v;
	return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v; // Stops spreadsheets running it as a formula.
}
add_action( 'admin_post_sapttech_leads_csv', function () {
	check_admin_referer( 'sapttech_csv' );
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Not allowed.', '', 403 );
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="leads-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out  = fopen( 'php://output', 'w' );
	$cols = array( 'name', 'phone', 'email', 'service', 'details', 'page', 'status', 'notes' );
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, array_merge( array( 'date' ), $cols ), ',', '"', '' );
	foreach ( get_posts( array( 'post_type' => 'sapttech_lead', 'post_status' => 'private', 'numberposts' => -1 ) ) as $p ) {
		$row = array( $p->post_date );
		foreach ( $cols as $c ) {
			$row[] = sapttech_csv_cell( get_post_meta( $p->ID, '_lead_' . $c, true ) );
		}
		fputcsv( $out, $row, ',', '"', '' );
	}
	exit;
} );
