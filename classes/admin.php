<?php
class Meow_SeoKissAdmin extends MeowCommon_Admin {

	public $core;
	private $option_name = 'seo_kiss_options';

	public function __construct() {
		parent::__construct( SEOKISS_PREFIX, SEOKISS_ENTRY, SEOKISS_DOMAIN, class_exists( 'MeowPro_SeoKissCore' ) );
		if ( is_admin() ) {
			add_action( 'admin_menu', array( $this, 'app_menu' ) );

			// Load the scripts only if they are needed by the current screen
			$page = isset( $_GET["page"] ) ? sanitize_text_field( $_GET["page"] ) : null;
			$is_seo_kiss_screen = in_array( $page, [ 'seokiss_settings', 'seo_kiss_dashboard' ] );
			$is_meowapps_dashboard = $page === 'meowapps-main-menu';
			if ( $is_meowapps_dashboard || $is_seo_kiss_screen ) {
				add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
			}
		}
	}

	function admin_enqueue_scripts() {

		// Load the scripts
		$physical_file = SEOKISS_PATH . '/app/index.js';
		$cache_buster = file_exists( $physical_file ) ? filemtime( $physical_file ) : SEOKISS_VERSION;
		wp_register_script( 'seo_kiss_seo-vendor', SEOKISS_URL . 'app/vendor.js',
			['wp-element', 'wp-i18n'], $cache_buster
		);
		wp_register_script( 'seo_kiss_seo', SEOKISS_URL . 'app/index.js',
			['seo_kiss_seo-vendor', 'wp-i18n'], $cache_buster
		);
		wp_set_script_translations( 'seo_kiss_seo', 'seo-kiss' );
		wp_enqueue_script('seo_kiss_seo' );

		// Load the fonts
		wp_register_style( 'meow-neko-ui-lato-font', '//fonts.googleapis.com/css2?family=Lato:wght@100;300;400;700;900&display=swap');
		wp_enqueue_style( 'meow-neko-ui-lato-font' );

		// Localize and options
		wp_localize_script( 'seo_kiss_seo', 'seo_kiss_seo', array_merge( [
			'api_url' => rest_url( 'seo-kiss/v1' ),
			'rest_url' => rest_url(),
			'plugin_url' => SEOKISS_URL,
			'prefix' => SEOKISS_PREFIX,
			'domain' => SEOKISS_DOMAIN,
			'is_pro' => class_exists( 'MeowPro_SeoKissCore' ),
			'is_registered' => !!$this->is_registered(),
			'rest_nonce' => wp_create_nonce( 'wp_rest' ),
			'fabicon_url' => get_site_icon_url(),
			'site_name' => get_bloginfo('name'),
		], $this->get_all_options() ) );
	}

	function is_registered() {
		return apply_filters( SEOKISS_PREFIX . '_meowapps_is_registered', false, SEOKISS_PREFIX );
	}

	function app_menu() {
		add_submenu_page( 'meowapps-main-menu', 'AI-SEO KISS', 'AI-SEO KISS', 'manage_options',
			'seokiss_settings', array( $this, 'admin_settings' ) );
	}

	function admin_settings() {
		echo '<div id="SEOKISS-admin-settings"></div>';
	}

	function list_options() {
		return array(
			//POST TYPEX
			'seo_kiss_default_post_type' => 'post',
			'seo_kiss_posts_limit' => 10,
			'seo_kiss_select_post_types' => ['post', 'page'],

			//PREFERENCES
			'seo_kiss_readability_treshold' => 50,

			//AI PARAMETERS
			'seo_kiss_ai_quick_fix' => false,
			'seo_kiss_ai_magic_wand' => false,
			'seo_kiss_ai_web_scraping' => false,
		);
	}

	function get_plugin_option_name() {
		return $this->option_name;
	}

	function get_all_options() {

		$current_options[$this->option_name] = get_option( $this->option_name, null );

		if ( empty( $current_options[$this->option_name] ) ) {
			$this->upgrage_to_global_option();
			$current_options[$this->option_name] = get_option( $this->option_name, null );
		}

		return $current_options;
	}

	function upgrage_to_global_option() {
		$options = $this->list_options();
		$current_options = [];
		foreach ( $options as $option => $default ) {
			$current_options[$option] = get_option( $option, $default );
			delete_option( $option );
		}
		update_option( $this->option_name , $current_options );
	}
}

?>