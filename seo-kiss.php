<?php
/*
Plugin Name: AI-SEO KISS (Keep It Simple Stupid)
Plugin URI: https://meowapps.com
Description: SEO for AI-Driven Search. As AI takes the lead in search technology, AI-SEO KISS helps you adapt to this evolution by removing traditional SEO hassles and empowering you to create outstanding content for the AI era. Keep it simple stupid, for the win!
Version: 0.0.8
Author: Jordy Meow
Author URI: https://jordymeow.com
Text Domain: seo-kiss

Dual licensed under the MIT and GPL licenses:
http://www.opensource.org/licenses/mit-license.php
http://www.gnu.org/licenses/gpl.html
*/

define( 'SEOKISS_VERSION', '0.0.8' );
define( 'SEOKISS_PREFIX', 'seokiss' );
define( 'SEOKISS_DOMAIN', 'seo-kiss' );
define( 'SEOKISS_ENTRY', __FILE__ );
define( 'SEOKISS_PATH', dirname( __FILE__ ) );
define( 'SEOKISS_URL', plugin_dir_url( __FILE__ ) );

require_once( 'classes/init.php' );

?>
