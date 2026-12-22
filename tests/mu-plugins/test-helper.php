<?php
// Test harness only, never part of the plugin: stand-in shortcodes and a way to make a page.
// Load it only in a throwaway WordPress, because the route needs no sign-in.

add_action( 'init', function () {
	foreach ( array( 'test_row', 'test_col', 'test_link', 'test_icon' ) as $tag ) {
		add_shortcode( $tag, '__return_empty_string' );
	}
} );

add_action( 'rest_api_init', function () {
	register_rest_route( 'test/v1', '/page', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $request ) {
			$id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Test page',
				'post_content' => wp_slash( (string) $request->get_param( 'content' ) ),
			) );
			return array( 'id' => $id );
		},
	) );
} );
