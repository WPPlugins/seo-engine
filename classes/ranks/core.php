<?php

class Meow_Rank_SeoEngine_Rank_Core {

    protected $core = null;

    private $interval = null;
    private $track_points = null;

    public function __construct( $core )
    {
        $this->core = $core;
        $this->init();	
    }

    protected function init() {
        $this->interval =     (int) $this->core->get_option( 'seo_engine_google_interval_hours', 24 );
        $this->track_points = (int) $this->core->get_option( 'seo_engine_google_track_points', 60 );
    }

    public function add_search( $params ) {
        $searches = get_option( 'seo_engine_searches', [] );

		if ( $params['force_update'] ){

            // We set the force update to true, so next time we fetch the ranks, we will update them no matter the interval
			$searches[ $params['id'] ]['force_update'] = true;

			update_option( 'seo_engine_searches', $searches );

			return $searches[ $params['id'] ];
		}

        if ( $params['id'] == '' ){
			$params['id'] = uniqid();
		}
		

		if ( $params['use_wordpress'] ){
			$locale = get_locale();

			$params['cr__country'] = substr($locale, 3, 2);
			$params['hl__interface_language'] = substr($locale, 0, 2);
			$params['gl__geolocation'] = 'country' . substr($locale, 3, 2);
		}

		$searches[ $params['id'] ] = [
			...$params, //Type should be set by the frontend
			'created_at' => date('Y-m-d H:i:s'),
			'updated_at' => date('Y-m-d H:i:s'),
			'rank' => null,
			'last_ranks' => [], 
		];

		update_option( 'seo_engine_searches', $searches );

        return $searches[ $params['id'] ];
    }

    public function delete_search( $id ) {
        $searches = get_option( 'seo_engine_searches', [] );

		unset( $searches[ $id ] );

		update_option( 'seo_engine_searches', $searches );

        return $searches;
    }


    public function get_updated_searches( ) {
        $searches = get_option( 'seo_engine_searches', [] );

        foreach ( $searches as $key => $search ) {
			if ( strtotime( $search['updated_at'] ) > strtotime( '-' . $this->interval . ' hours' )
			&& $search['rank'] !== null // when search is created, rank is null
			&& $search['force_update'] !== true // if force update is true, we will update the rank
			) {
				continue;
			}
            
            if( !array_key_exists( 'type', $search ) ) {
                $searches[ $key ]['type'] = 'google';
                $this->core->log( "⚠️ Search type was empty on {$search['id']}, set to default (google)." );
            }

            switch ( $search['type'] ) {
                case 'google':
                    $google_rank = new Meow_Rank_SeoEngine_Rank_Google( $this->core );
                    $result = $google_rank->get_rank( $search );
                    break;
                default:
                    $this->core->log( "⚠️ Unknown search type ({$search['type']}) on {$search['id']}." );
                    $result = false;
                    break;
            }

			
			if ( $result === false ) {
				continue;
			}
			
			$date = date('Y-m-d H:i:s');

			$searches[ $key ]['force_update'] = false;

			$searches[ $key ]['last_ranks'][] = [
				'rank' => $search['rank'] ?? $result['rank'], // if rank is null, it means the search is created
				'timestamp' => $date,
			];
			$searches[ $key ]['last_ranks'] = array_slice($searches[ $key ]['last_ranks'], -$this->track_points);
			$searches[ $key ]['rank'] = $result['rank'];
			
			$searches[ $key ]['updated_at'] = $date;
			$searches[ $key ]['message'] = array_key_exists( 'message', $result ) ? $result['message'] : null;

			$searches[ $key ]['top_competitors'] = $result['top_competitors'];
		}

		update_option( 'seo_engine_searches', $searches );

        return $searches;

    }


    

    protected function check_api_settings() {
        throw new Exception( 'check_api_settings() method not implemented' );
    }

    protected function search( $params ) {
        throw new Exception( 'search() method not implemented' );
    }

    protected function get_rank( $search ) {
        throw new Exception( 'get_rank() method not implemented' );
    }

}