<?php
/**
 * Member custom post type, profile fields and index syncing.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMD_Post_Type {

	const POST_TYPE = 'smd_member';
	const NONCE     = 'smd_member_meta';

	private $fields = array(
		'_smd_company'    => 'Company',
		'_smd_city'       => 'City',
		'_smd_specialism' => 'Specialism',
		'_smd_website'    => 'Website',
	);

	public function hooks() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save' ), 10, 2 );
		add_action( 'transition_post_status', array( $this, 'on_status_change' ), 10, 3 );
		add_action( 'before_delete_post', array( $this, 'on_delete' ) );
	}

	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Members', 'simple-member-directory' ),
					'singular_name' => __( 'Member', 'simple-member-directory' ),
					'add_new_item'  => __( 'Add New Member', 'simple-member-directory' ),
					'edit_item'     => __( 'Edit Member', 'simple-member-directory' ),
				),
				'public'       => true,
				'has_archive'  => true,
				'rewrite'      => array( 'slug' => 'members' ),
				'menu_icon'    => 'dashicons-groups',
				'supports'     => array( 'title', 'editor', 'thumbnail' ),
				'show_in_rest' => true,
			)
		);
	}

	public function add_meta_box() {
		add_meta_box(
			'smd_member_details',
			__( 'Member Details', 'simple-member-directory' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );

		echo '<table class="form-table">';
		foreach ( $this->fields as $key => $label ) {
			$value = get_post_meta( $post->ID, $key, true );
			$type  = '_smd_website' === $key ? 'url' : 'text';
			printf(
				'<tr><th><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="%1$s" value="%4$s" class="regular-text" /></td></tr>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $type ),
				esc_attr( $value )
			);
		}

		$is_public = get_post_meta( $post->ID, '_smd_is_public', true ) !== '0';
		printf(
			'<tr><th>%s</th><td><label><input type="checkbox" name="_smd_is_public" value="1" %s /> %s</label></td></tr>',
			esc_html__( 'Visibility', 'simple-member-directory' ),
			checked( $is_public, true, false ),
			esc_html__( 'Show in the public directory', 'simple-member-directory' )
		);
		echo '</table>';
	}

	public function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE . '_nonce' ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ), self::NONCE ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( array_keys( $this->fields ) as $key ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$raw   = wp_unslash( $_POST[ $key ] );
			$value = '_smd_website' === $key ? esc_url_raw( $raw ) : sanitize_text_field( $raw );
			update_post_meta( $post_id, $key, $value );
		}

		update_post_meta( $post_id, '_smd_is_public', isset( $_POST['_smd_is_public'] ) ? '1' : '0' );

		SMD_Index::sync( $post_id );
		SMD_Index::flush_cache();
	}

	public function on_status_change( $new_status, $old_status, $post ) {
		if ( self::POST_TYPE === $post->post_type && $new_status !== $old_status ) {
			SMD_Index::sync( $post->ID );
			SMD_Index::flush_cache();
		}
	}

	public function on_delete( $post_id ) {
		if ( get_post_type( $post_id ) === self::POST_TYPE ) {
			SMD_Index::remove( $post_id );
			SMD_Index::flush_cache();
		}
	}
}
