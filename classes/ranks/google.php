<?php

class Meow_Rank_SeoEngine_Rank_Google extends Meow_Rank_SeoEngine_Rank_Core {

    private $ready = false;

    private $cx = null;
    private $key = null;
    private $search_depth = null;

    private $url = "https://customsearch.googleapis.com/customsearch/v1";

    public function __construct( $core )
    {
        parent::__construct( $core );
        $this->init();
    }

    public function init() {
        $this->core->log( "🚀 Google Rank initialized." );

        if ( !$this->check_api_settings() ) {
            $this->core->log( '⚠️ Google Rank not initialized.' );
            return;
        }

        $this->ready = true;

    }

    function check_api_settings() {
        $this->cx = get_option( 'seo_kiss_options' )[ 'seo_engine_google_programmable_search_engine' ] ?? '';
        $this->key = get_option( 'seo_kiss_options' )[ 'seo_engine_google_api_key' ] ?? '';
        $this->search_depth = (int)get_option( 'seo_kiss_options' )[ 'seo_engine_google_search_depth' ] ?? 3;

        if ( empty( $this->key ) ) { $this->core->log( '⚠️ Google API Key is missing.' ); return false; }
        if ( empty( $this->cx ) ) { $this->core->log( '⚠️ Google Programmable Search Engine ID is missing.' ); return false; }

        return true;
    }


    function search( $params ) {
		
        if ( !$this->ready ) {
            $this->core->log( '⚠️ Google Rank not ready.' );
            return false;
        }

        $search_data_items = array();

        $search_depth = array_key_exists( 'd__depth', $params ) ? $params['d__depth'] : $this->search_depth;
		for ($i = 0; $i < $search_depth; $i++) {
			$args = array(
				'key' => $this->key,
				'cx' => $this->cx,
				'q' => $params['q__search'], // Search term
				'cr' => $params['cr__country'],
				'hl' => $params['hl__interface_language'],
				'gl' => $params['gl__geolocation'],
				'exactTerms' => $params['exactTerms__exact_terms'],
				'excludeTerms' => $params['excludeTerms__exclude_terms'],
				'filter' => $params['filter__filter'] ? '1' : '0',
				'start' => $i * 10 + 1, // Start at the next set of results
			);

			$args = array_filter($args, function($value) { return !is_null($value) && $value !== ''; });
			$query_string = http_build_query($args);

			$full_url = $this->url . '?' . $query_string;
			$response = wp_remote_get($full_url);

			if ( is_wp_error( $response ) ) {
				$this->core->log( '❌ Request to Google Custom Search API failed: ' . $response->get_error_message() );
				return false;
			}

			$body = wp_remote_retrieve_body( $response );
			$data = json_decode( $body, true );

            // all the data['items'] should be added to the search_data_items
            if ( isset( $data['items'] ) ) {
                $search_data_items = array_merge( $search_data_items, $data['items'] );
            }

		}

        return $search_data_items;
	}

    function get_rank( $search ) {
        $data = $this->search( $search );

        $user_website = $search['siteSearch__site_search'];
		$top_competitors = array();
		$rank = 1;

        if ( !$data ) {
            return false;
        }

        foreach ( $data as $item ) {
            if ( strpos($item['link'], $user_website ) !== false) {
                // Found the user's website in the search results
                return array('rank' => $rank, 'item' => $item, 'top_competitors' => $top_competitors);
            }

            // Add the website to the top competitors if it's not already in the array and there are less than 3 competitors
            $website = parse_url($item['link'], PHP_URL_HOST);
            if (!in_array($website, $top_competitors) && count($top_competitors) < 3) {;
                array_push( $top_competitors, [
                    'name' => $website,
                    'url' => $item['link'],
                ]);
            }

            $rank++;
        }

        // User's website not found in the search results
		return array('rank' => null, 'message' => 'Website not found in search results.', 'top_competitors' => $top_competitors);
    }


}