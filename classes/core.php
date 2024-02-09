<?php

class Meow_SeoKissCore
{
	public $admin = null;
	public $is_rest = false;
	public $site_url = null;

	public $meta_key_seo_title = '_kiss_seo_title';
	public $meta_key_seo_excerpt = '_kiss_seo_excerpt';
	public $meta_key_skip = '_seokiss_ignore';

	public function __construct() {
		$this->site_url = get_site_url();
		$this->is_rest = MeowCommon_Helpers::is_rest();
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	function init() {
		// Part of the core, settings and stuff
		$this->admin = new Meow_SeoKissAdmin();

		// Only for REST
		if ( $this->is_rest ) {
			new Meow_SeoKissRest( $this, $this->admin );
		}

		// Dashboard
		if ( is_admin() ) {
			new Meow_SeoKissUI( $this, $this->admin );
		}

		// Website
		//add_filter( 'wp_title', [ $this, 'render_title' ], 10, 2 );
		add_filter( 'pre_get_document_title', [ $this, 'render_title' ], 10, 1 );
		add_action( 'wp_head', [ $this, 'render_description' ], 10, 0 );
	}

	function get_post_types() {
		global $wpdb;
		return $wpdb->get_col( "SELECT DISTINCT post_type FROM $wpdb->posts" );
	}

	// Make post type list as [ 'post_type_value' => 'post_type_label' ]
	function make_post_type_list( $post_types ) {
		$list = [];
		foreach ( $post_types as $post_type ) {
			$posttype_obj = get_post_type_object( $post_type );
			if ( empty( $posttype_obj ) ) continue;
			$label = get_post_type_object( $post_type )->label;
			if ( !$label ) continue;

			$list[$post_type] = $label;
		}
		return $list;
	}

	// Decides whether or not the post is SEO-friendly or not.
	function calculate_seo_score( $post ) {
		if ( get_post_meta( $post->ID, $this->meta_key_skip, true ) ) {
			return [ 'status' => 'skip', 'message' => 'Skipped.' ];
		}

		// Must have a title.
		if ( empty( $post->post_title ) ) {
			return [ 'status' => 'error', 'message' => 'Title is required.' ];
		}

		// Title for SEO should be between 10 and 60 chars.
		$seo_title = $this->build_title( $post );
		if ( strlen( $seo_title ) < 10 || strlen( $seo_title ) > 60 ) {
			return [ 'status' => 'error', 'message' => 'Title (for SEO) should be between 10 and 60 characters.' ];
		}

		// Title for SEO should exist and be between 10 and 60 chars.
		$seo_excerpt = $this->build_excerpt( $post );
		if ( empty( $seo_excerpt ) ) {
			return [
				'status' => 'error', 
				'message' => 'Description (for SEO) is missing.'
			];
		}
		if ( strlen( $seo_excerpt ) < 10 || strlen( $seo_excerpt ) > 120 ) {
			return [ 
				'status' => 'warning',
				'message' => 'Description (for SEO) should be between 10 and 120 characters.'
			];
		}

		// Slug must be less than 16 characters.
		if ( strlen( $post->post_name ) > 24 ) {
			return [ 
				'status' => 'warning',
				'message' => 'Slug should be less than 24 characters.'
			];
		}

		// Must have an excerpt.
		if ( empty( $post->post_excerpt ) ) {
			return [ 'status' => 'warning', 'message' => 'The excerpt is missing.' ];
		}

		// Many more to go...
		return [ 'status' => 'ok' ];
	}

	function remove_block_gutenberg( $content, $blockname ) {
		$blockname = str_replace('/', '\/',preg_quote($blockname));
		return preg_replace('/\<\!\-\- ' . $blockname . '[^)]+\/' . $blockname . ' \-\-\>/', '', $content);
	}

	function build_excerpt( $post ) {
		// if ( get_post_meta( $post->ID, $this->meta_key_skip, true ) ) {
		// 	return null;
		// }

		$seo_excerpt = get_post_meta( $post->ID, $this->meta_key_seo_excerpt, true );
		if ( !empty( $seo_excerpt ) ) {
			return $seo_excerpt;
		}

		// Otherwise, let's use the excerpt, and if it doesn't exist, let's use the content.
		$excerpt = $post->post_excerpt;
		// if ( empty( $excerpt ) ) {
		// 	$excerpt = $post->post_content;
		// 	$excerpt = strip_shortcodes( $excerpt );
		// 	$excerpt = do_shortcode( $excerpt );
		// 	$excerpt = apply_filters( 'the_content', $excerpt );
		// 	$excerpt = str_replace( ']]>', ']]&gt;', $excerpt );
		// 	$excerpt = wp_trim_words( $excerpt, apply_filters( 'excerpt_length', 55 ),
		// 		apply_filters( 'excerpt_more', ' ' . '[&hellip;]' ) );
		// }
		return $excerpt;
	}

	function build_title( $post ) {
		// if ( get_post_meta( $post->ID, $this->meta_key_skip, true ) ) {
		// 	return null;
		// }

		$seo_title = get_post_meta( $post->ID, $this->meta_key_seo_title, true );

		// SEO Title ? Let's use it.
		if ( !empty( $seo_title ) ) {
			return $seo_title;
		}
		
		// Otherwise ? Title + website name.
		$title = trim( $post->post_title ) . " | " . trim( get_bloginfo( 'name' ) );
		return $title;
	}

	function render_title( $title ) {
		global $post;
		if ( is_feed() || empty( $post ) ) {
			return $title;
		}
		// if ( get_post_meta( $post->ID, $this->meta_key_skip, true ) ) {
		// 	return null;
		// }
		$title = $this->build_title( $post );
		return esc_html( $title );
	}

	function render_description() {
		global $post;
		if ( is_feed() || empty( $post ) ) {
			return;
		}
		// if ( get_post_meta( $post->ID, $this->meta_key_skip, true ) ) {
		// 	return null;
		// }
		$excerpt = $this->build_excerpt( $post );
		echo '<meta name="description" content="' . esc_html( $excerpt ) . '" />';
	}

	/**
	 *
	 * Roles & Access Rights
	 *
	 */
	function can_access_settings() {
		return apply_filters( 'seo_kiss_allow_setup', current_user_can( 'manage_options' ) );
	}

	function can_access_features() {
		return apply_filters( 'seo_kiss_allow_usage', current_user_can( 'administrator' ) );
	}
}

?>