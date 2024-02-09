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

	function check_title_duplicates($title, $id) {
		$duplicate_hashes = get_option( 'seo_kiss_title_hashes' );
		if ( empty( $duplicate_hashes ) ) {
			$duplicate_hashes = array();
		}
	
		$title_hash = md5( $title );
	
		if ( array_key_exists( $title_hash, $duplicate_hashes ) ) {
			if( $duplicate_hashes[ $title_hash ] == $id ) {
				return false;
			}
			else {
				//verify that the post still exists TODO : Fix, create a post with 2 same titles and delete one
				$post = get_post( $duplicate_hashes[ $title_hash ] );
				if( empty( $post ) ) {
					unset( $duplicate_hashes[ $title_hash ] );
					update_option( 'seo_kiss_title_hashes', $duplicate_hashes );
					return false;
				}
				
				return true;
			}
		}
		else {
			$duplicate_hashes[ $title_hash ] = $id;
			update_option( 'seo_kiss_title_hashes', $duplicate_hashes );
			return false;
		}
	}


	// Decides whether or not the post is SEO-friendly or not.
	function calculate_seo_score( $post ) {
		if ( get_post_meta( $post->ID, $this->meta_key_skip, true ) ) {
			return [ 'status' => 'skip', 'message' => 'Skipped.' ];
		}

		$number_of_tests = 0;
		$errors = [
			'messages' => array(),
			'codes' => array(),
		];
		$info_messages = [];

		//Check if the post have been updated in the last 3 months
		$number_of_tests++;
		if ( ( time() - strtotime( $post->post_modified ) ) > 7776000 ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'The post has not been updated in the last 3 months.' ],
				'codes' => [ ...$errors['codes'] ,  'post_not_updated' ],
			];
		}

		// Check if title is unique
		$number_of_tests++;
		$has_title = !empty( $post->post_title );

		if ( !$has_title ){
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'The post does not have a title.' ],
				'codes' => [ ...$errors['codes'] ,  'title_missing' ],
			];
		}
		else if ( $this->check_title_duplicates( $post->post_title, $post->ID ) ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'The title is not unique.' ],
				'codes' => [ ...$errors['codes'] ,  'title_not_unique' ],
			];
		}

		// Title for SEO should be between 10 and 70 chars.
		$number_of_tests++;
		$seo_title = $this->build_title( $post );
		$seo_title_length = strlen( $seo_title );
		if ( $seo_title_length < 10 || $seo_title_length > 80 ) {

			$errors = [
				'messages' => [ ...$errors['messages'] ,  'Title (for SEO) should be between 10 and 70 characters (80 max). Currently ' . $seo_title_length . ' characters.' ],
				'codes' => [ ...$errors['codes'] ,  'title_seo_length' ],
			];
		}


		// Excerpt should exist
		$number_of_tests++;
		if ( empty( $post->post_excerpt ) ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'Excerpt is missing.' ],
				'codes' => [ ...$errors['codes'] ,  'excerpt_missing' ],
			];
		}

		// Excerpt for SEO should be between 10 and 160 chars.
		$number_of_tests++;
		$seo_excerpt = $this->build_excerpt( $post );
		$seo_excerpt_length = strlen( $seo_excerpt );
		if ( $seo_excerpt_length < 10 || $seo_excerpt_length > 160 ) {
	
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'Excerpt (for SEO) should be between 10 and 160 characters (180 max). Currently ' . $seo_excerpt_length . ' characters.' ],
				'codes' => [ ...$errors['codes'] ,  'excerpt_seo_length' ],
			];
		}

		// Slug must be less than 64 characters.
		$number_of_tests++;
		if ( strlen( $post->post_name ) > 64 ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'Slug should be less than 64 characters (80 max). Currently ' . strlen( $post->post_name ) . ' characters.' ],
				'codes' => [ ...$errors['codes'] ,  'slug_length' ],
			];
		}

		// Slug must be less than 6 words.
		$number_of_tests++;
		$words = explode( '-', $post->post_name );
		if ( count( $words ) > 6 ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'Slug should be less than 5 words. Currently ' . count( $words ) . ' words.' ],
				'codes' => [ ...$errors['codes'] ,  'slug_words' ],
			];
		}


		// Check if the post is long enough.
		$number_of_tests++;
		if ( str_word_count( $post->post_content ) < 300 ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'The post is too short. It should be at least 300 words. Currently ' . str_word_count( $post->post_content ) . ' words.' ],
				'codes' => [ ...$errors['codes'] ,  'post_too_short' ],
			];
		}

		// Check if all images have alt text. check_images_alt_text
		$number_of_tests++;
		$alt_count = count( $this->check_images_alt_text( $post->post_content ) );
		if( $alt_count != 0  ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'You have ' . $alt_count . ' image' . ( $alt_count >= 2 ? 's' : '' ) . ' without alt text.' ],
				'codes' => [ ...$errors['codes'] ,  'images_missing_alt_text' ],
			];
		}

		// Check if the post includes a few internal and external links.
		$number_of_tests++;
		$links = $this->check_links( $post->post_content );
		if ( $links[ 'total' ] == 0 ) {
			$errors = [
				'messages' => [ ...$errors['messages'] ,  'The post should include a few internal and external links.' ],
				'codes' => [ ...$errors['codes'] ,  'links_missing' ],
			];
		}
		else {
			$info_messages[] = 'The post includes ' . $links[ 'internal' ] . ' internal and ' . $links[ 'external' ] . ' external links.';
		}

		// Check the readability score.
		$number_of_tests++;
		$readability = $this->calculate_readability( $post->post_content );
		if ( $readability != 0 ) {

			$readability_message = 'The post readability score is ' . $readability[ 'flesch_kincaid' ] . '%. This correponds to a ' . $readability[ 'grade' ] . ' level.';
			$readability_treshold = get_option( 'seo_kiss_options' )[ 'seo_kiss_readability_treshold' ] ?? 50;

			if( $readability[ 'flesch_kincaid' ] < $readability_treshold ){
				$errors = [
					'messages' => [ ...$errors['messages'] ,  $readability_message . ' It should be more than ' . $readability_treshold . '%.' ],
					'codes' => [ ...$errors['codes'] ,  'readability_score' ],
				];
			}
			else {
				$info_messages[] = $readability_message;
			}

		}

		// Many more to go...
		if( !empty( $errors['messages'] ) ) {
			$score = round( ( ( $number_of_tests - count( $errors['messages'] ) ) / $number_of_tests ) * 100 );
			$error_messages = implode( "\n\n• ", $errors['messages'] );
			return ['score' => $score ,'status' => 'error', 'message' => '• ' . $error_messages, 'codes' => $errors['codes'] ];
		}
		else {
			$info_messages = implode( "\n\n• ", $info_messages );
			return [ 'status' => 'ok', 'message' => 'The post is SEO-friendly. 😻 ' . $info_messages ];
		}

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

	// Mainly for English.
	function count_syllables( $word ) {
		$word = strtolower( trim( $word ) );
		if ( strlen( $word ) <= 3 ) { return 1; }

		$word = preg_replace( '/[^a-z]/is', '', $word );
		$vowels = [ 'a', 'e', 'i', 'o', 'u', 'y' ];
		$syllables = 0;
		$was_vowel = false;

		for ( $i = 0; $i < strlen( $word ); $i++ ) {
			$is_vowel = in_array( $word[$i], $vowels );
			if ( $is_vowel && !$was_vowel ){ $syllables++; }
			$was_vowel = $is_vowel;
		}

		$tail = substr( $word, -2 );

		if ( $tail == 'es' || $tail == 'ed' ){ $syllables--;}
		if ( strlen( $word  > 2 && substr( $word, -2 ) ) == 'le' ){ $syllables++; }
		if ( $syllables == 0) $syllables = 1;

		return $syllables;
	}
	
	function calculate_readability( $content ) {
		$content = wp_kses_post( $content );
		$word_count = str_word_count( $content );
		$readability = [
			'flesch_kincaid' => 0,
			'grade' => 'unknown',
		];
	
		if ( $word_count == 0 ) {
			return 0;
		}
	
		$sentences = preg_split( '/(?<=[.?!])\s+/', $content, -1, PREG_SPLIT_NO_EMPTY );
		$sentence_count = count( $sentences );
	
		$syllables = 0;
		$words = explode( ' ', $content );
		foreach ( $words as $word ) {
			$syllables += $this->count_syllables( $word );
		}
	
		$flesch_kincaid = round( 206.835 - ( 1.015 * ( $word_count / $sentence_count ) ) - ( 84.6 * ( $syllables / $word_count ) ), 2 );
		$flesch_kincaid = min( max( $flesch_kincaid, 0 ), 100 );

		$readability[ 'flesch_kincaid' ] = $flesch_kincaid;

		switch( $readability[ 'flesch_kincaid' ] ){
			case ( $readability[ 'flesch_kincaid' ] < 10 ):
				$readability[ 'grade' ] = 'Professional (Extremely difficult to read. Best understood by university graduates)';
				break;
			case ( $readability[ 'flesch_kincaid' ] < 30 ):
				$readability['grade'] = 'College graduate (Very difficult to read. Best understood by university graduates)';
				break;
			case ( $readability[ 'flesch_kincaid' ] < 50 ):
				$readability['grade'] = 'College student (Difficult to read)';
				break;
			case ( $readability[ 'flesch_kincaid' ] < 60 ):
				$readability['grade'] = '10th to 12th grade (Fairly difficult to read)';
				break;
			case ( $readability[ 'flesch_kincaid' ] < 70 ):
				$readability[ 'grade' ] = '8th & 9th grade (Plain English. Easily understood by 13- to 15-year-old students)';
				break;
			case ( $readability['flesch_kincaid'] < 80 ):
				$readability[ 'grade' ] = '7th grade (Fairly easy to read)';
				break;
			case ( $readability[ 'flesch_kincaid' ] < 90 ):
				$readability[ 'grade' ] = '6th grade (Easy to read. Conversational English for consumers)';
				break;
			case ( $readability[ 'flesch_kincaid' ] <= 100 ):
				$readability[ 'grade' ] = '5th grade (Very easy to read. Easily understood by an average 11-year-old student)';
				break;
		}

		return $readability;
	}

	function get_images_from_content( $content ) {
		$images = array();
		if ( preg_match_all( '/<img[^>]+>/i', $content, $matches ) ) {
			foreach ( $matches[0] as $image ) {
				if ( preg_match( '/src="([^"]+)"/i', $image, $src ) ) {
					$images[] = array(
						'src' => $src[ 1 ],
						'alt' => preg_match( '/alt="([^"]+)"/i', $image, $alt ) ? $alt[ 1 ] : '',
					);
				}
			}
		}
		return $images;
	}

	function check_images_alt_text( $content ) {
		$images = $this->get_images_from_content( $content );
		$missing_alt_text = array();

		foreach ( $images as $image ) {
			if ( empty( $image[ 'alt' ] ) ) {
				$missing_alt_text[] = $image[ 'src' ];
			}
		}

		return $missing_alt_text;
	}


	function check_links( $content ){

		$links = array();
		$external_links = array();
		$internal_links = array();

		if ( preg_match_all( '/<a[^>]+>/i', $content, $matches ) ) {
			foreach ( $matches[0] as $link ) {
				if ( preg_match( '/href="http[s]?:\/\/([^"]+)"/i', $link, $href ) ) {
					$external_links[] = $href[ 1 ];
				}elseif ( preg_match( '/href="([^"]+)"/i', $link, $href ) ) {
					$internal_links[] = $href[ 1 ];
				}
			}
		}

		//TODO: Display the links somewhere, for now just the count

		$links[ 'external' ] = count( $external_links );
		$links[ 'internal' ] = count( $internal_links );
		$links[ 'total' ] = $links[ 'external' ] + $links[ 'internal' ];

		return $links;
	}


	function scrap_bing_request( $search ){
		$url = "https://www.bing.com/search?q=" . $search;
		$response = wp_remote_get( $url );

		// Scraping
		$dom = new DOMDocument();
		@$dom->loadHTML( $response['body'] );
		$finder = new DomXPath( $dom );

		$titles = [];
		$nodes = $finder->query( "//li[@class='b_algo']//h2" );
		foreach ( $nodes as $node ) {
			$titles[] = $node->nodeValue;
		}

		$excerpts = [];
		$nodes = $finder->query( "//li[@class='b_algo']//div[@class='b_caption']" );
		foreach ( $nodes as $node ) {

			$spans = $node->getElementsByTagName('span');
			foreach ($spans as $span) {
				$span->parentNode->removeChild($span);
			}

			$excerpts[] = $node->nodeValue;
		}

		$slugs = [];
		$nodes = $finder->query( "//li[@class='b_algo']//cite" );
		foreach ( $nodes as $node ) {
			$slug = substr($node->nodeValue, strrpos($node->nodeValue, '/') + 1);
			$slug = str_replace( '...', '', $slug);
			$slugs[] = $slug;
		}

		global $mwai;
		$prompt = "Given the search term: \"" . $search . "\", the following are the top results on Bing. Titles : \"" . implode( ', ', $titles ) . "\". Excerpts : \"" . implode( ', ', $excerpts ) . "\". Slugs : \"" . implode( ', ', $slugs ) . "\". Create only one of each new, SEO-friendly title, excerpt and slug based on the top results. Return a response in the following format: \"title: <title>, excerpt: <excerpt>, slug: <slug>\".";
		
		$ai_suggestion = $mwai->simpleTextQuery( $prompt, [ 'max_tokens' => 150 ] );

		return $ai_suggestion;
	}

	function prompt_ai_for_field($post, $field){

		$originalContent = strip_tags(substr($post->post_content, 0, 400));
		$prompt = "";

		switch ($field){
			case 'title':
				$prompt = "Given the original title: \"" . $post->post_title . "\" and the beginning of the post: \"" .  $originalContent . "\", formulate a new, captivating, SEO-optimized title.";
				break;
			case 'excerpt':
				$prompt = "Given the original excerpt: \"" .  strip_tags($post->post_excerpt) . "\" and the beginning of the post: \"" .  $originalContent . "\", write a concise, engaging and SEO-friendly excerpt.";
				break;
			case 'seo_title':
				$prompt = "For the website \"" . get_bloginfo( 'name' ) . "\". Given the original SEO title: \"" . get_post_meta( $post->ID, $this->core->meta_key_seo_title, true ) . "\" and the beginning of the post: \"" .  $originalContent . "\", create a new, SEO-optimized title that will attract more clicks The format should be \"<short_title_keywords> | <site name>\".";
				break;
			case 'seo_excerpt':
				$prompt = "For the website \"" . get_bloginfo( 'name' ) . "\". Given the original SEO excerpt: \"" . get_post_meta( $post->ID, $this->core->meta_key_seo_excerpt, true ) . "\" and the beginning of the post: \"" .  $originalContent . "\", write a new, SEO-friendly excerpt that will entice readers to click. The most important keywords should be at the beginning of the excerpt.";
				break;
			case 'slug':
				$prompt = "Given the original slug: \"" . $post->post_name . "\" and the beginning of the post: \"" .  $originalContent . "\", create a new, SEO-friendly slug that will help your post rank higher in search engines. (5 words or less)";
				break;
			default :
				$prompt = "As an AI cat named Nyao, create a witty pun incorporating both cats and SEO.";
				break;
		}

		global $mwai;
		$ai_suggestion = $mwai->simpleTextQuery( $prompt, [ 'max_tokens' => 150 ] );

		return $ai_suggestion;
	}

	function quick_fix( $post, $errors ){
		//For the error codes refer to this notion page : https://www.notion.so/meowarts/Error-codes-table-220cc0999fdd4e56943a6957de4be854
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