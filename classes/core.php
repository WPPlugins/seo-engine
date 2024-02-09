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
		add_filter( 'pre_get_document_title', [ $this, 'render_title' ], 99, 1 );
		add_action( 'wp_head', [ $this, 'render_description' ], 99, 0 );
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

		// Title for SEO should be between 10 and 70 chars.
		$seo_title = $this->build_title( $post );
		$seo_title_length = strlen( $seo_title );
		if ( $seo_title_length < 10 || $seo_title_length > 80 ) {
			return [ 'status' => 'error', 'message' => 'Title (for SEO) should be between 10 and 70 characters (80 max).' ];
		}

		// Title for SEO should exist and be between 10 and 60 chars.
		$seo_excerpt = $this->build_excerpt( $post );
		if ( empty( $seo_excerpt ) ) {
			return [
				'status' => 'error', 
				'message' => 'Description (for SEO) is missing.'
			];
		}
		if ( strlen( $seo_excerpt ) < 10 || strlen( $seo_excerpt ) > 180 ) {
			return [ 
				'status' => 'warning',
				'message' => 'Description (for SEO) should be between 10 and 160 characters (180 max).'
			];
		}

		// Slug must be less than 64 characters.
		if ( strlen( $post->post_name ) > 64 ) {
			return [ 
				'status' => 'warning',
				'message' => 'Slug should be absolutely less than 64 characters.'
			];
		}

		// Slug must be less than 6 words.
		$words = explode( '-', $post->post_name );
		if ( count( $words ) > 6 ) {
			return [ 
				'status' => 'warning',
				'message' => 'Slug should be less than 5 words (6 max).'
			];
		}

		// Must have an excerpt.
		if ( empty( $post->post_excerpt ) ) {
			return [ 'status' => 'warning', 'message' => 'The excerpt is missing.' ];
		}

		// Many more to go...
		return [ 'status' => 'ok' ];
	}

	function build_excerpt( $post, $excerpt = "" ) {
		if ( is_category() ) {
			$excerpt = category_description();
		}
		else if ( is_tag() ) {
			$excerpt = tag_description();
		}
		else if ( is_author() ) {
			$excerpt = get_the_author_meta( 'description' );
		}
		else if ( is_search() ) {
			$excerpt = get_search_query();
		}
		else if ( is_404() ) {
			$excerpt = '404';
		}
		else if ( is_home() ) {
			$excerpt = get_the_excerpt( get_option( 'page_for_posts' ) );
		}
		else if ( is_archive() ) {
			$excerpt = get_the_archive_description();
		}
		else if ( !empty( $post ) ) {
			$seo_excerpt = get_post_meta( $post->ID, $this->meta_key_seo_excerpt, true );
			$excerpt = !empty( $seo_excerpt ) ? $seo_excerpt : get_the_excerpt( $post->ID );
		}
		$excerpt = html_entity_decode( $excerpt );
		return $excerpt;
	}

	function build_title( $post, $title = "" ) {
		$override = false;
		if ( is_category() ) {
			$title = single_cat_title( '', false );
		}
		else if ( is_tag() ) {
			$title = single_tag_title( '', false );
		}
		else if ( is_author() ) {
			$title = get_the_author();
		}
		else if ( is_search() ) {
			$title = get_search_query();
		}
		else if ( is_404() ) {
			$title = '404';
		}
		else if ( is_home() ) {
			$title = get_the_title( get_option( 'page_for_posts' ) );
		}
		else if ( is_archive() ) {
			$title = get_the_archive_title();
		}
		else if ( !empty( $post ) ) {
			$seo_title = get_post_meta( $post->ID, $this->meta_key_seo_title, true );
			if ( !empty( $seo_title ) ) {
				$override = true;
				$title = $seo_title;
			}
			else {
				$title = get_the_title( $post->ID );
			}
		}
		$title = trim( strip_tags( $title ) );
		if ( !$override ) {
			$title = $title . " | " . trim( get_bloginfo( 'name' ) );
		}
		$title = html_entity_decode( $title );
		return $title;
	}

	function render_title( $title ) {
		global $post;
		$title = $this->build_title( $post, $title );
		return esc_html( $title );
	}

	function render_description() {
		global $post;
		$excerpt = $this->build_excerpt( $post );
		$excerpt = trim( strip_tags( $excerpt ) );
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