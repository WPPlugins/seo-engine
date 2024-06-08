<?php

class Meow_MWSEO_Sitemap
{
  private $core = null;

  public function __construct( $core )
  {
    $this->core = $core;

    if ( $this->core->get_option( 'seo_engine_sitemap_on_update', true ) ) {
      add_action( 'save_post', array( $this, 'create_sitemap_callback' ), 10, 3 );
      add_filter( 'robots_txt', array( $this, 'add_sitemap_to_robots' ), 10, 1 );
    }
  }

  // Add sitemap to robots.txt
  public function add_sitemap_to_robots( $output )
  {
    // Remove existing Sitemap line
    $output = preg_replace( "/Sitemap: .*/", "", $output );

    // Append new Sitemap line
    $output .= "Sitemap: " . $this->core->get_option( 'sitemap_path' ) . "\n";
    return $output;
  }

  // Callback function to create sitemap on post save
  public function create_sitemap_callback( $post_id, $post, $update )
  {
    if ( wp_is_post_revision( $post_id ) || $post->post_status != 'publish' ) {
      return;
    }
    $this->core->log( '🗺️ Sitemap was generated automatically.' );
    $this->create_sitemap();
  }

  // Function to generate the sitemap
  public function create_sitemap()
  {
    $postsForSitemap = get_posts( array(
      'numberposts' => -1,
      'orderby' => 'modified',
      'post_type' => array( 'post', 'page' ),
      'order' => 'DESC'
    ) );

    $sitemap = '<?xml version="1.0" encoding="UTF-8"?>
    <?xml-stylesheet type="text/xsl" href="' . SEOENGINE_URL . 'classes/sitemap-style.xsl"?>
    <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

    foreach ( $postsForSitemap as $post ) {
      setup_postdata( $post );
      $postdate = explode( " ", $post->post_modified );
      $sitemap .= "
      <url>
        <loc>" . get_permalink( $post->ID ) . "</loc>
        <priority>1</priority>
        <lastmod>" . $postdate[0] . "</lastmod>
        <changefreq>daily</changefreq>
      </url>";
    }

    $sitemap .= '
    </urlset>';

    $fp = fopen( ABSPATH . "sitemap.xml", 'w' );
    fwrite( $fp, $sitemap );
    fclose( $fp );

    $this->core->update_option( 'sitemap_path', realpath( ABSPATH . "sitemap.xml" ) );

    return realpath( ABSPATH . "sitemap.xml" );
  }
}
