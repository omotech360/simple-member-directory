<?php
/**
 * [member_directory] shortcode: search form, filters, results and pagination.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SMD_Shortcode {

	public function hooks() {
		add_shortcode( 'member_directory', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	public function register_assets() {
		wp_register_style( 'smd-directory', SMD_URL . 'assets/directory.css', array(), SMD_VERSION );
	}

	public function render( $atts ) {
		$atts = shortcode_atts( array( 'per_page' => 12 ), $atts, 'member_directory' );

		wp_enqueue_style( 'smd-directory' );

		// Read-only GET filters, sanitised before use.
		$search     = isset( $_GET['smd_q'] ) ? sanitize_text_field( wp_unslash( $_GET['smd_q'] ) ) : '';
		$city       = isset( $_GET['smd_city'] ) ? sanitize_text_field( wp_unslash( $_GET['smd_city'] ) ) : '';
		$specialism = isset( $_GET['smd_spec'] ) ? sanitize_text_field( wp_unslash( $_GET['smd_spec'] ) ) : '';
		$page       = isset( $_GET['smd_page'] ) ? max( 1, absint( $_GET['smd_page'] ) ) : 1;
		$per_page   = absint( $atts['per_page'] );

		$result = SMD_Index::search(
			array(
				'search'     => $search,
				'city'       => $city,
				'specialism' => $specialism,
				'page'       => $page,
				'per_page'   => $per_page,
			)
		);

		ob_start();
		?>
		<div class="smd-directory">
			<form class="smd-filters" method="get" role="search">
				<input type="search" name="smd_q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search by name or company', 'simple-member-directory' ); ?>" />
				<?php $this->select( 'smd_city', __( 'All cities', 'simple-member-directory' ), SMD_Index::distinct( 'city' ), $city ); ?>
				<?php $this->select( 'smd_spec', __( 'All specialisms', 'simple-member-directory' ), SMD_Index::distinct( 'specialism' ), $specialism ); ?>
				<button type="submit"><?php esc_html_e( 'Search', 'simple-member-directory' ); ?></button>
			</form>

			<p class="smd-count">
				<?php
				printf(
					/* translators: %d: number of members found */
					esc_html( _n( '%d member found', '%d members found', $result['total'], 'simple-member-directory' ) ),
					(int) $result['total']
				);
				?>
			</p>

			<ul class="smd-grid">
				<?php foreach ( $result['items'] as $member ) : ?>
					<li class="smd-card">
						<a href="<?php echo esc_url( get_permalink( $member->post_id ) ); ?>">
							<?php echo get_the_post_thumbnail( $member->post_id, 'thumbnail', array( 'loading' => 'lazy' ) ); ?>
							<strong><?php echo esc_html( $member->display_name ); ?></strong>
						</a>
						<?php if ( $member->company ) : ?>
							<span><?php echo esc_html( $member->company ); ?></span>
						<?php endif; ?>
						<span class="smd-meta"><?php echo esc_html( trim( $member->city . ' · ' . $member->specialism, ' ·' ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php $this->pagination( $result['total'], $per_page, $page ); ?>
		</div>
		<?php
		return ob_get_clean();
	}

	private function select( $name, $placeholder, array $options, $current ) {
		printf( '<select name="%s"><option value="">%s</option>', esc_attr( $name ), esc_html( $placeholder ) );
		foreach ( $options as $option ) {
			printf( '<option value="%1$s" %2$s>%1$s</option>', esc_attr( $option ), selected( $current, $option, false ) );
		}
		echo '</select>';
	}

	private function pagination( $total, $per_page, $current ) {
		$pages = (int) ceil( $total / max( 1, $per_page ) );
		if ( $pages < 2 ) {
			return;
		}

		echo '<nav class="smd-pagination">';
		echo wp_kses_post(
			paginate_links(
				array(
					'base'    => add_query_arg( 'smd_page', '%#%' ),
					'format'  => '',
					'current' => $current,
					'total'   => $pages,
				)
			)
		);
		echo '</nav>';
	}
}
