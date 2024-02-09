<?php
/*
Plugin Name: SEO Kiss (Keep It Simple Stupid SEO)
Plugin URI: https://meowapps.com
Description: SEO can be easy! This will help you to optimize your content for SEO, while keeping everything clean and fast.
Version: 0.0.1
Author: Jordy Meow
Author URI: https://jordymeow.com
Text Domain: seo-kiss

Dual licensed under the MIT and GPL licenses:
http://www.opensource.org/licenses/mit-license.php
http://www.gnu.org/licenses/gpl.html
*/

define( 'SEOKISS_VERSION', '0.0.1' );
define( 'SEOKISS_PREFIX', 'seokiss' );
define( 'SEOKISS_DOMAIN', 'seo-kiss' );
define( 'SEOKISS_ENTRY', __FILE__ );
define( 'SEOKISS_PATH', dirname( __FILE__ ) );
define( 'SEOKISS_URL', plugin_dir_url( __FILE__ ) );

require_once( 'classes/init.php' );

?>
