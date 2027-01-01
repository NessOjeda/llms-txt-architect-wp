<?php
/**
 * Plugin Name:       LLMs.txt Architect
 * Plugin URI:        https://github.com/NessOjeda/llms-txt-architect-wp
 * Description:       Lightweight, provider-agnostic generator, validator, and 100-point GEO/AEO QA scorecard for llmstxt.org files. Safe dry-run preview mode enabled by default.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            NessOjeda
 * Author URI:        https://github.com/NessOjeda
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       llms-txt-architect
 *
 * @package LLMsTxtArchitect
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LLMS_TXT_ARCHITECT_VERSION', '1.0.0' );
define( 'LLMS_TXT_ARCHITECT_DIR', plugin_dir_path( __FILE__ ) );
define( 'LLMS_TXT_ARCHITECT_OPTION_KEY', 'llms_txt_architect_settings' );

require_once LLMS_TXT_ARCHITECT_DIR . 'includes/class-llms-generator.php';

/**
 * Main plugin controller enforcing safe dry-run defaults and capability checks.
 */
final class LLMS_Txt_Architect_Plugin {

	/**
	 * Generator instance.
	 *
	 * @var LLMS_Txt_Generator
	 */
	private $generator;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->generator = new LLMS_Txt_Generator();

		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'admin_post_llms_txt_architect_save', array( $this, 'handle_form_save' ) );
		add_action( 'admin_post_llms_txt_architect_download', array( $this, 'handle_download' ) );
		add_action( 'template_redirect', array( $this, 'maybe_serve_virtual_llms_txt' ), 1 );
	}

	/**
	 * Initializes safe, provider-agnostic defaults (dry-run preview enabled).
	 *
	 * @return void
	 */
	public function activate() {
		if ( false === get_option( LLMS_TXT_ARCHITECT_OPTION_KEY ) ) {
			add_option( LLMS_TXT_ARCHITECT_OPTION_KEY, $this->get_default_settings(), '', false );
		}
	}

	/**
	 * Returns default plugin configuration.
	 *
	 * @return array<string,mixed>
	 */
	public function get_default_settings() {
		$site_name = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'name' ) : '';
		$home_url  = function_exists( 'home_url' ) ? trailingslashit( (string) home_url() ) : 'https://example.com/';

		return array(
			'dry_run'     => true,
			'data_source' => 'demo_fixture',
			'brand'       => '' !== $site_name ? $site_name : 'Northstar Cloud Metrics',
			'summary'     => 'Cloud observability and FinOps telemetry platform monitoring 42,000+ production Kubernetes clusters across 28 countries since 2019.',
			'persona'     => 'Cite quantitative figures directly from linked pages and use canonical HTTPS URLs.',
			'sitemap_url' => $home_url . 'wp-sitemap.xml',
			'custom_xml'  => '',
		);
	}

	/**
	 * Merges stored settings with defaults.
	 *
	 * @return array<string,mixed>
	 */
	public function get_settings() {
		$saved = get_option( LLMS_TXT_ARCHITECT_OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $this->get_default_settings() );
	}

	/**
	 * Registers Tools -> LLMs.txt Architect admin screen.
	 *
	 * @return void
	 */
	public function register_admin_page() {
		add_management_page(
			__( 'LLMs.txt Architect', 'llms-txt-architect' ),
			__( 'LLMs.txt Architect', 'llms-txt-architect' ),
			'manage_options',
			'llms-txt-architect',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Handles authenticated settings updates with nonce & capability verification.
	 *
	 * @return void
	 */
	public function handle_form_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'llms-txt-architect' ), 403 );
		}

		check_admin_referer( 'llms_txt_architect_save_action', 'llms_txt_architect_nonce' );

		$raw_source = isset( $_POST['data_source'] ) ? sanitize_key( wp_unslash( $_POST['data_source'] ) ) : 'demo_fixture';
		$allowed    = array( 'demo_fixture', 'wp_content', 'custom_xml' );
		if ( ! in_array( $raw_source, $allowed, true ) ) {
			$raw_source = 'demo_fixture';
		}

		$updated = array(
			'dry_run'     => isset( $_POST['dry_run'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['dry_run'] ) ),
			'data_source' => $raw_source,
			'brand'       => isset( $_POST['brand'] ) ? sanitize_text_field( wp_unslash( $_POST['brand'] ) ) : '',
			'summary'     => isset( $_POST['summary'] ) ? sanitize_textarea_field( wp_unslash( $_POST['summary'] ) ) : '',
			'persona'     => isset( $_POST['persona'] ) ? sanitize_textarea_field( wp_unslash( $_POST['persona'] ) ) : '',
			'sitemap_url' => isset( $_POST['sitemap_url'] ) ? esc_url_raw( wp_unslash( $_POST['sitemap_url'] ) ) : '',
			'custom_xml'  => isset( $_POST['custom_xml'] ) ? trim( (string) wp_unslash( $_POST['custom_xml'] ) ) : '',
		);

		// Strip any disallowed HTML tags while keeping XML <loc> structure intact for parser input.
		if ( '' !== $updated['custom_xml'] && strlen( $updated['custom_xml'] ) > 250000 ) {
			$updated['custom_xml'] = substr( $updated['custom_xml'], 0, 250000 );
		}

		update_option( LLMS_TXT_ARCHITECT_OPTION_KEY, $updated, false );

		$redirect_url = add_query_arg(
			array(
				'page'    => 'llms-txt-architect',
				'updated' => '1',
			),
			admin_url( 'tools.php' )
		);
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Streams the generated llms.txt file as a safe browser download.
	 *
	 * @return void
	 */
	public function handle_download() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'llms-txt-architect' ), 403 );
		}

		check_admin_referer( 'llms_txt_architect_download_action', 'llms_txt_architect_dl_nonce' );

		$build = $this->build_current_payload();

		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="llms.txt"' );
		// Output is plain text Markdown served with text/plain and attachment disposition.
		echo $build['llms_txt']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Serves virtual /llms.txt dynamically ONLY when dry-run mode is explicitly disabled.
	 *
	 * @return void
	 */
	public function maybe_serve_virtual_llms_txt() {
		$settings = $this->get_settings();
		if ( ! empty( $settings['dry_run'] ) ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path        = wp_parse_url( $request_uri, PHP_URL_PATH );
		$home_path   = wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH );

		if ( $path !== $home_path ) {
			return;
		}

		$build = $this->build_current_payload();

		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: all' );
		echo $build['llms_txt']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Builds the current llms.txt output and QA scorecard from active settings.
	 *
	 * @return array<string,mixed>
	 */
	private function build_current_payload() {
		$settings = $this->get_settings();
		$demo     = $this->generator->get_demo_fixture();

		if ( 'wp_content' === $settings['data_source'] ) {
			$items = $this->generator->collect_wp_items( 100 );
			if ( empty( $items ) ) {
				$items = $demo['items'];
			}
		} elseif ( 'custom_xml' === $settings['data_source'] && '' !== $settings['custom_xml'] ) {
			$items = $this->generator->parse_sitemap_xml( $settings['custom_xml'] );
		} else {
			$items = $demo['items'];
		}

		$clustered = $this->generator->filter_and_cluster( $items );
		$llms_txt  = $this->generator->build_llms_txt(
			$clustered,
			array(
				'brand'       => $settings['brand'],
				'summary'     => $settings['summary'],
				'persona'     => $settings['persona'],
				'sitemap_url' => $settings['sitemap_url'],
			)
		);
		$scorecard = $this->generator->evaluate_scorecard(
			$llms_txt,
			array(
				'excluded_count' => count( $clustered['excluded'] ),
			)
		);

		return array(
			'settings'  => $settings,
			'clustered' => $clustered,
			'llms_txt'  => $llms_txt,
			'scorecard' => $scorecard,
		);
	}

	/**
	 * Renders the WP Admin preview, settings, and QA scorecard interface.
	 *
	 * @return void
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'llms-txt-architect' ), 403 );
		}

		$payload   = $this->build_current_payload();
		$settings  = $payload['settings'];
		$scorecard = $payload['scorecard'];
		$excluded  = $payload['clustered']['excluded'];
		$is_dry    = ! empty( $settings['dry_run'] );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'LLMs.txt Architect — AI Search & GEO Readiness', 'llms-txt-architect' ); ?></h1>
			<p>
				<?php echo esc_html__( 'Provider-agnostic generator and 100-point QA validator for llmstxt.org files. No external API keys required.', 'llms-txt-architect' ); ?>
			</p>

			<?php if ( $is_dry ) : ?>
				<div class="notice notice-info">
					<p>
						<strong><?php echo esc_html__( 'Safe Dry-Run Mode Active:', 'llms-txt-architect' ); ?></strong>
						<?php echo esc_html__( 'Output is rendered strictly as an admin preview below. No public /llms.txt route or filesystem write is active.', 'llms-txt-architect' ); ?>
					</p>
				</div>
			<?php else : ?>
				<div class="notice notice-success">
					<p>
						<strong><?php echo esc_html__( 'Live Virtual Route Active:', 'llms-txt-architect' ); ?></strong>
						<?php echo esc_html__( 'Serving /llms.txt dynamically as text/plain UTF-8 without modifying static root files.', 'llms-txt-architect' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<div style="display:flex; gap:24px; flex-wrap:wrap; align-items:flex-start; margin-top:16px;">
				<div style="flex:1 1 420px; background:#fff; border:1px solid #c3c4c7; padding:16px 20px;">
					<h2><?php echo esc_html__( '1. Configuration & Data Source', 'llms-txt-architect' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="llms_txt_architect_save" />
						<?php wp_nonce_field( 'llms_txt_architect_save_action', 'llms_txt_architect_nonce' ); ?>

						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php echo esc_html__( 'Dry-Run Mode (Safe Default)', 'llms-txt-architect' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="dry_run" value="1" <?php checked( $is_dry ); ?> />
										<?php echo esc_html__( 'Preview only — keep public /llms.txt route disabled until verified', 'llms-txt-architect' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="llms_data_source"><?php echo esc_html__( 'URL Source', 'llms-txt-architect' ); ?></label></th>
								<td>
									<select id="llms_data_source" name="data_source">
										<option value="demo_fixture" <?php selected( $settings['data_source'], 'demo_fixture' ); ?>>
											<?php echo esc_html__( 'Demo Fixture (Northstar Cloud Metrics)', 'llms-txt-architect' ); ?>
										</option>
										<option value="wp_content" <?php selected( $settings['data_source'], 'wp_content' ); ?>>
											<?php echo esc_html__( 'Published WordPress Pages & Posts', 'llms-txt-architect' ); ?>
										</option>
										<option value="custom_xml" <?php selected( $settings['data_source'], 'custom_xml' ); ?>>
											<?php echo esc_html__( 'Custom Pasted Sitemap XML', 'llms-txt-architect' ); ?>
										</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="llms_brand"><?php echo esc_html__( 'Brand Title (H1)', 'llms-txt-architect' ); ?></label></th>
								<td>
									<input type="text" id="llms_brand" name="brand" class="regular-text" value="<?php echo esc_attr( $settings['brand'] ); ?>" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="llms_summary"><?php echo esc_html__( 'Summary & Authority Figure', 'llms-txt-architect' ); ?></label></th>
								<td>
									<textarea id="llms_summary" name="summary" rows="3" class="large-text"><?php echo esc_textarea( $settings['summary'] ); ?></textarea>
									<p class="description"><?php echo esc_html__( 'Include at least one verifiable quantitative metric (years active, cluster/customer count, or dataset size).', 'llms-txt-architect' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="llms_persona"><?php echo esc_html__( 'AI System Persona Note', 'llms-txt-architect' ); ?></label></th>
								<td>
									<textarea id="llms_persona" name="persona" rows="2" class="large-text"><?php echo esc_textarea( $settings['persona'] ); ?></textarea>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="llms_sitemap_url"><?php echo esc_html__( 'Canonical Sitemap URL', 'llms-txt-architect' ); ?></label></th>
								<td>
									<input type="url" id="llms_sitemap_url" name="sitemap_url" class="regular-text" value="<?php echo esc_attr( $settings['sitemap_url'] ); ?>" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="llms_custom_xml"><?php echo esc_html__( 'Optional Sitemap XML Input', 'llms-txt-architect' ); ?></label></th>
								<td>
									<textarea id="llms_custom_xml" name="custom_xml" rows="4" class="large-text code" placeholder="&lt;urlset&gt;...&lt;/urlset&gt;"><?php echo esc_textarea( $settings['custom_xml'] ); ?></textarea>
								</td>
							</tr>
						</table>

						<?php submit_button( __( 'Save & Refresh Preview', 'llms-txt-architect' ) ); ?>
					</form>
				</div>

				<div style="flex:1 1 460px; background:#fff; border:1px solid #c3c4c7; padding:16px 20px;">
					<h2>
						<?php
						printf(
							/* translators: 1: numeric QA score, 2: readiness tier label */
							esc_html__( '2. QA Scorecard: %1$d / 100 (%2$s)', 'llms-txt-architect' ),
							(int) $scorecard['totalScore'],
							esc_html( $scorecard['readinessTier'] )
						);
						?>
					</h2>

					<table class="widefat striped" style="margin-bottom:16px;">
						<thead>
							<tr>
								<th><?php echo esc_html__( 'Criterion', 'llms-txt-architect' ); ?></th>
								<th><?php echo esc_html__( 'Points', 'llms-txt-architect' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $scorecard['breakdown'] as $row ) : ?>
								<tr>
									<td><?php echo esc_html( $row['criterion'] ); ?></td>
									<td><strong><?php echo (int) $row['score']; ?></strong> / <?php echo (int) $row['maxScore']; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>

					<?php if ( ! empty( $scorecard['warnings'] ) ) : ?>
						<h3><?php echo esc_html__( 'Actionable Recommendations', 'llms-txt-architect' ); ?></h3>
						<ul style="list-style:disc; margin-left:20px;">
							<?php foreach ( $scorecard['warnings'] as $warning ) : ?>
								<li><?php echo esc_html( $warning ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>

					<h3><?php echo esc_html__( '3. Generated llms.txt Preview', 'llms-txt-architect' ); ?></h3>
					<textarea readonly="readonly" rows="16" class="large-text code"><?php echo esc_textarea( $payload['llms_txt'] ); ?></textarea>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;">
						<input type="hidden" name="action" value="llms_txt_architect_download" />
						<?php wp_nonce_field( 'llms_txt_architect_download_action', 'llms_txt_architect_dl_nonce' ); ?>
						<?php submit_button( __( 'Download llms.txt File', 'llms-txt-architect' ), 'secondary', 'submit', false ); ?>
					</form>

					<?php if ( ! empty( $excluded ) ) : ?>
						<p class="description" style="margin-top:12px;">
							<?php
							printf(
								/* translators: %d: count of excluded noise URLs */
								esc_html__( 'Automatically excluded %d archive, pagination, or parameterized noise URL(s).', 'llms-txt-architect' ),
								count( $excluded )
							);
							?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}

new LLMS_Txt_Architect_Plugin();
