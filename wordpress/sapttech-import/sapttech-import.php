<?php
/**
 * Plugin Name: SaptTech Import
 * Description: Fills a new site with the SaptTech Labs pages, case studies, articles and menus. Run it once under Tools > SaptTech Import, then delete this plugin.
 * Version: 1.0.0
 * Requires PHP: 7.4
 */
defined( 'ABSPATH' ) || exit;

/** Anything that already exists at the same address is left as it is, so running this again is safe. */
class SaptTech_Import {
	private $media = array();
	public $done   = array( 'pages' => 0, 'case studies' => 0, 'articles' => 0, 'images' => 0, 'already there' => 0 );

	private function data( $f ) {
		return json_decode( file_get_contents( __DIR__ . "/data/$f.json" ), true );
	}

	private function attach( $file, $alt = '' ) {
		if ( isset( $this->media[ $file ] ) ) {
			return $this->media[ $file ];
		}
		$src = __DIR__ . '/data/media/' . basename( $file );
		if ( ! $file || ! is_file( $src ) ) {
			return 0;
		}
		$old = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_sapttech_file', 'meta_value' => $file, 'numberposts' => 1, 'fields' => 'ids' ) );
		if ( $old ) {
			return $this->media[ $file ] = $old[0];
		}
		$up = wp_upload_bits( basename( $file ), null, file_get_contents( $src ) );
		if ( ! empty( $up['error'] ) ) {
			throw new RuntimeException( "$file: {$up['error']}" );
		}
		$id = wp_insert_attachment( array( 'post_title' => $alt ? $alt : pathinfo( $file, PATHINFO_FILENAME ), 'post_mime_type' => wp_check_filetype( $up['file'] )['type'] ), $up['file'] );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		update_post_meta( $id, '_sapttech_file', $file );
		++$this->done['images'];
		return $this->media[ $file ] = $id;
	}

	private function add( $type, $p, $label ) {
		$up  = 0;
		if ( ! empty( $p['parent'] ) ) {
			$up = get_page_by_path( $p['parent'] );
			$up = $up ? $up->ID : 0;
		}
		$old = array( 'post_type' => $type, 'name' => $p['slug'], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' );
		if ( 'page' === $type ) {
			$old['post_parent'] = $up;
		}
		$old = get_posts( $old );
		// A new WordPress comes with a sample privacy policy draft. Fill that one in.
		$sample = $old && 'draft' === get_post_status( $old[0] ) && (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $old[0];
		if ( $old && ! $sample ) {
			++$this->done['already there'];
			return $old[0];
		}
		$content = preg_replace_callback( '/\{\{media:([^}]+)\}\}/', function ( $m ) {
			$id = $this->attach( $m[1] );
			return $id ? wp_make_link_relative( wp_get_attachment_url( $id ) ) : '';
		}, $p['content'] );
		$post = array(
			'post_type' => $type, 'post_status' => 'publish', 'post_name' => $p['slug'], 'post_title' => $p['title'], 'post_content' => $content,
			'post_excerpt' => isset( $p['excerpt'] ) ? $p['excerpt'] : '', 'menu_order' => isset( $p['order'] ) ? $p['order'] : 0,
			'post_parent' => $up, 'comment_status' => 'closed', 'ping_status' => 'closed',
			'post_author' => get_current_user_id() ? get_current_user_id() : (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0],
		);
		if ( $sample ) {
			$post['ID'] = $old[0];
		}
		if ( isset( $p['date'] ) ) {
			$post['post_date'] = str_replace( 'T', ' ', $p['date'] );
		}
		$id = $sample ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $p['slug'] . ': ' . $id->get_error_message() );
		}
		foreach ( array( 'seo_title', 'desc', 'service', 'cta_heading', 'cta_label', 'url' ) as $k ) {
			if ( ! empty( $p[ $k ] ) ) {
				update_post_meta( $id, '_sapttech_' . $k, wp_slash( $p[ $k ] ) );
			}
		}
		if ( isset( $p['cta'] ) && ! $p['cta'] ) {
			update_post_meta( $id, '_sapttech_hide_cta', '1' );
		}
		if ( ! empty( $p['image'] ) ) {
			set_post_thumbnail( $id, $this->attach( $p['image'], isset( $p['alt'] ) ? $p['alt'] : $p['title'] ) );
		}
		if ( 'post' === $type ) {
			$cats = array();
			foreach ( $p['cats'] as $c ) {
				$t      = term_exists( $c, 'category' );
				$t      = $t ? $t : wp_insert_term( $c, 'category' );
				$cats[] = (int) $t['term_id'];
			}
			wp_set_post_categories( $id, $cats );
			wp_set_post_tags( $id, $p['tags'] );
		}
		++$this->done[ $label ];
		return $id;
	}

	private function menu_items( $menu, $items, $parent = 0 ) {
		foreach ( $items as $i ) {
			$url = 0 === strpos( $i['url'], '/' ) ? home_url( $i['url'] ) : $i['url'];
			$id  = wp_update_nav_menu_item( $menu, 0, array(
				'menu-item-title' => wp_slash( $i['title'] ), 'menu-item-url' => $url, 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent,
				'menu-item-classes' => isset( $i['cls'] ) ? $i['cls'] : '', 'menu-item-description' => isset( $i['desc'] ) ? wp_slash( $i['desc'] ) : '',
			) );
			if ( ! empty( $i['kids'] ) ) {
				$this->menu_items( $menu, $i['kids'], $id );
			}
		}
	}

	public function run() {
		if ( ! post_type_exists( 'case_study' ) ) {
			throw new RuntimeException( 'Activate the SaptTech Core plugin first.' );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_raise_memory_limit( 'image' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 );
		}
		if ( ! get_option( 'timezone_string' ) && ! (float) get_option( 'gmt_offset' ) ) {
			update_option( 'timezone_string', 'Asia/Kolkata' ); // Article dates are in Indian time.
		}
		kses_remove_filters();
		$d   = $this->data( 'content' );
		$ids = array();
		foreach ( $d['pages'] as $p ) {
			$id = $this->add( 'page', $p, 'pages' );
			if ( empty( $p['parent'] ) ) {
				$ids[ $p['slug'] ] = $id;
			}
		}
		foreach ( $d['cases'] as $p ) {
			$this->add( 'case_study', $p, 'case studies' );
		}
		foreach ( $d['posts'] as $p ) {
			$this->add( 'post', $p, 'articles' );
		}
		// The sample article of a new WordPress, if nobody has changed it.
		$sample = get_page_by_path( 'hello-world', OBJECT, 'post' );
		if ( $sample && false !== strpos( $sample->post_content, 'Welcome to WordPress. This is your first post.' ) ) {
			wp_trash_post( $sample->ID );
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
		update_option( 'page_for_posts', $ids['blog'] );
		update_option( 'posts_per_page', 13 );
		$loc = get_theme_mod( 'nav_menu_locations', array() );
		foreach ( $this->data( 'menus' ) as $key => $items ) {
			$name = array( 'main' => 'Main menu', 'footer_company' => 'Footer Company', 'footer_solutions' => 'Footer Solutions' )[ $key ];
			if ( ! wp_get_nav_menu_object( $name ) ) {
				$menu = wp_create_nav_menu( $name );
				$this->menu_items( $menu, $items );
				$loc[ $key ] = $menu;
			}
		}
		set_theme_mod( 'nav_menu_locations', $loc );
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/blog/%postname%/' );
		flush_rewrite_rules();
		return $this->done;
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'sapttech import', function () {
		try {
			WP_CLI::success( wp_json_encode( ( new SaptTech_Import() )->run() ) );
		} catch ( Exception $e ) {
			WP_CLI::error( $e->getMessage() );
		}
	} );
}

add_action( 'admin_menu', function () {
	add_management_page( 'SaptTech Import', 'SaptTech Import', 'manage_options', 'sapttech-import', function () {
		echo '<div class="wrap"><h1>SaptTech Import</h1>';
		if ( isset( $_POST['go'] ) && check_admin_referer( 'sapttech_import' ) ) {
			try {
				$r = ( new SaptTech_Import() )->run();
				echo '<div class="notice notice-success"><p>Done. ';
				foreach ( $r as $k => $n ) {
					echo esc_html( "$n $k. " );
				}
				echo 'You can now delete this plugin.</p></div>';
			} catch ( Exception $e ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
			}
		}
		echo '<p>Adds the pages, case studies, articles, images and menus. It also sets the homepage, blog page and permalinks.</p><p><strong>Use this on a new WordPress site.</strong> Existing content with the same address is not changed. If it stops on a slow server, run it again and it continues.</p><form method="post">';
		wp_nonce_field( 'sapttech_import' );
		submit_button( 'Start import', 'primary', 'go' );
		echo '</form></div>';
	} );
} );
