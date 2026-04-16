<?php
namespace JetX\Booking;

use Exception;

class Google_API {
    private $client_id;
    private $client_secret;
    private $redirect_uri;
    
    public function __construct() {
        $this->client_id = get_option( 'jetx_google_client_id' );
        $this->client_secret = get_option( 'jetx_google_client_secret' );
        $this->redirect_uri = admin_url( 'admin.php?page=jetx-booking' );
    }

    private function get_access_token() {
        $token = get_option( 'jetx_google_token' );
        if ( ! $token ) return false;
        
        $token_data = json_decode( $token, true );
        
        $expires_in = isset($token_data['expires_in']) ? (int)$token_data['expires_in'] : 3600;
        $created = isset($token_data['created']) ? (int)$token_data['created'] : 0;
        
        if ( time() >= ($created + $expires_in - 300) ) {
            if ( isset($token_data['refresh_token']) ) {
                $refreshed = $this->refresh_token( $token_data['refresh_token'] );
                if ( $refreshed ) {
                    $token_data['access_token'] = $refreshed['access_token'];
                    $token_data['created'] = time();
                    $token_data['expires_in'] = $refreshed['expires_in'];
                    update_option( 'jetx_google_token', json_encode( $token_data ) );
                    return $token_data['access_token'];
                }
            }
        }
        
        return $token_data['access_token'] ?? false;
    }

    private function refresh_token( $refresh_token ) {
        $response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
            'body' => array(
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'refresh_token' => $refresh_token,
                'grant_type' => 'refresh_token',
            ),
        ) );

        if ( is_wp_error( $response ) ) return false;

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        return isset( $data['access_token'] ) ? $data : false;
    }

    public function get_auth_url() {
        $params = array(
            'client_id'     => $this->client_id,
            'redirect_uri'  => $this->redirect_uri,
            'response_type' => 'code',
            'scope'         => 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/calendar.readonly',
            'access_type'   => 'offline',
            'prompt'        => 'consent select_account',
        );
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query( $params );
    }

    public function handle_oauth_callback( $code ) {
        if ( empty( $code ) ) {
            set_transient( 'jetx_booking_oauth_error', 'OAuth code is empty', 60 );
            return;
        }

        $response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
            'body' => array(
                'client_id'     => $this->client_id,
                'client_secret' => $this->client_secret,
                'code'          => $code,
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => $this->redirect_uri,
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            set_transient( 'jetx_booking_oauth_error', $response->get_error_message(), 60 );
            return;
        }

        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );

        if ( isset( $data['error'] ) ) {
            set_transient( 'jetx_booking_oauth_error', $data['error_description'] ?? $data['error'], 60 );
            return;
        }

        $data['created'] = time();
        update_option( 'jetx_google_token', json_encode( $data ) );
        set_transient( 'jetx_booking_oauth_success', 'Successfully authorized with Google!', 60 );
    }

    public function check_freebusy( $start_time, $end_time ) {
        if ( ! get_option( 'jetx_google_token' ) ) {
            return array();
        }

        $access_token = $this->get_access_token();
        if ( ! $access_token ) return array();

        $body = json_encode( array(
            'timeMin' => $start_time,
            'timeMax' => $end_time,
            'items'   => array( array( 'id' => 'primary' ) ),
        ) );

        $response = wp_remote_post( 'https://www.googleapis.com/calendar/v3/freeBusy', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type'  => 'application/json',
            ),
            'body' => $body,
        ) );

        if ( is_wp_error( $response ) ) return array();

        $data = json_decode( wp_remote_retrieve_body( $response ), true );
        
        $busy_times = array();
        if ( isset( $data['calendars']['primary']['busy'] ) ) {
            foreach ( $data['calendars']['primary']['busy'] as $block ) {
                $mock_block = new class($block['start'], $block['end']) {
                    private $s, $e;
                    public function __construct($s, $e) { $this->s = $s; $this->e = $e; }
                    public function getStart() { return $this->s; }
                    public function getEnd() { return $this->e; }
                };
                $busy_times[] = $mock_block;
            }
        }

        return $busy_times;
    }

    public function create_booking_event( $data ) {
        $access_token = $this->get_access_token();
        if ( ! $access_token ) {
            throw new Exception( 'Not connected to Google Calendar.' );
        }

        $body = json_encode( array(
            'summary' => 'JetX Booking: ' . $data['name'],
            'description' => 'Booking for ' . $data['email'] . ' - ' . $data['service'],
            'start' => array(
                'dateTime' => $data['start_time'],
                'timeZone' => $data['timezone'],
            ),
            'end' => array(
                'dateTime' => $data['end_time'],
                'timeZone' => $data['timezone'],
            ),
            'attendees' => array(
                array( 'email' => $data['email'] )
            ),
            'conferenceData' => array(
                'createRequest' => array(
                    'requestId' => uniqid(),
                    'conferenceSolutionKey' => array(
                        'type' => 'hangoutsMeet',
                    ),
                ),
            ),
        ) );

        $response = wp_remote_post( 'https://www.googleapis.com/calendar/v3/calendars/primary/events?conferenceDataVersion=1', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type'  => 'application/json',
            ),
            'body' => $body,
        ) );

        if ( is_wp_error( $response ) ) {
            throw new Exception( 'Error communicating with Google Calendar.' );
        }

        $response_data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( isset( $response_data['error'] ) ) {
            throw new Exception( $response_data['error']['message'] ?? 'Failed to create event.' );
        }

        return new class($response_data['htmlLink'] ?? '') {
            private $link;
            public function __construct($link) { $this->link = $link; }
            public function getHtmlLink() { return $this->link; }
        };
    }
}
