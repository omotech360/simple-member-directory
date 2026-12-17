<?php
/**
 * Read-only REST endpoint: GET /wp-json/smd/v1/members
 *
 * Lets a JavaScript front end (Angular, React or plain JS) query the
 * directory with the same filters as the shortcode.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMD_Rest {

	public function hooks() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes() {
		register_rest_route(
			'smd/v1',
			'/members',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_members' ),
				'permission_callback' => '__return_true', // Public data only: is_public = 1 is enforced in the query.
				'args'                => array(
					'search'     => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => '',
					),
					'city'       => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => '',
					),
					'specialism' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => '',
					),
					'page'       => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page'   => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 50,
						'default' => 12,
					),
				),
			)
		);
	}

	public function list_members( WP_REST_Request $request ) {
		$result = SMD_Index::search(
			array(
				'search'     => $request['search'],
				'city'       => $request['city'],
				'specialism' => $request['specialism'],
				'page'       => $request['page'],
				'per_page'   => $request['per_page'],
			)
		);

		$items = array_map(
			function ( $row ) {
				return array(
					'id'         => (int) $row->post_id,
					'name'       => $row->display_name,
					'company'    => $row->company,
					'city'       => $row->city,
					'specialism' => $row->specialism,
					'url'        => get_permalink( $row->post_id ),
				);
			},
			$result['items']
		);

		$response = rest_ensure_response( $items );
		$response->header( 'X-WP-Total', (string) $result['total'] );
		$response->header( 'X-WP-TotalPages', (string) ceil( $result['total'] / $request['per_page'] ) );

		return $response;
	}
}
