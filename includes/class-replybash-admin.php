<?php
/**
 * Settings › ReplyBash: Connection, Where the chat shows, Logged-in users, Help.
 *
 * Connect sends the admin to the ReplyBash app with a random state (kept 15 minutes for that admin);
 * the app sends them back here with the agent's public key and the same state.
 */

defined( 'ABSPATH' ) || exit;

class ReplyBash_Admin {
	const PAGE      = 'replybash';
	const STATE_TTL = 15 * MINUTE_IN_SECONDS;
	// Logged-in users waits for Identity verification to show in the ReplyBash dashboard (Embed).
	const SHOW_IDENTIFY = false;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'finish_connect' ) );
		add_action( 'admin_post_replybash_connect', array( __CLASS__, 'start_connect' ) );
		add_action( 'admin_post_replybash_manual_key', array( __CLASS__, 'save_manual_key' ) );
		add_action( 'admin_post_replybash_disconnect', array( __CLASS__, 'disconnect' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'setup_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( REPLYBASH_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'options-general.php' ) );
	}

	public static function app_url( $path = '' ) {
		return untrailingslashit( REPLYBASH_APP_URL ) . $path;
	}

	public static function menu() {
		add_options_page( __( 'ReplyBash', 'replybash' ), __( 'ReplyBash', 'replybash' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	public static function register() {
		register_setting(
			'replybash',
			ReplyBash_Options::SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'ReplyBash_Options', 'sanitize' ),
				'default'           => ReplyBash_Options::defaults(),
			)
		);
	}

	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE === $hook ) {
			wp_enqueue_style( 'replybash-admin', plugins_url( 'assets/admin.css', REPLYBASH_FILE ), array(), REPLYBASH_VERSION );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Settings', 'replybash' ) . '</a>' );
		return $links;
	}

	// Right after activation (and until connected) the Plugins screen points to the settings page.
	public static function setup_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'manage_options' ) || ReplyBash_Options::connection()['key'] ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'ReplyBash is almost ready: connect your agent to show the chat on your site.', 'replybash' ),
			esc_url( self::page_url() ),
			esc_html__( 'Connect now', 'replybash' )
		);
	}

	private static function check( $nonce_action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'replybash' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	// The notice waits in a transient, not in the address: WordPress keeps the address when the settings
	// are saved, and would show "Connected" again.
	private static function back( $notice ) {
		set_transient( 'replybash_notice_' . get_current_user_id(), $notice, MINUTE_IN_SECONDS );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	public static function start_connect() {
		self::check( 'replybash_connect' );
		$state = wp_generate_password( 32, false, false );
		set_transient( 'replybash_state_' . get_current_user_id(), $state, self::STATE_TTL );
		$url = add_query_arg(
			array(
				'site'   => rawurlencode( home_url() ),
				'return' => rawurlencode( self::page_url() ),
				'state'  => $state,
			),
			self::app_url( '/connect/wordpress' )
		);
		// The app is on another host; allow just that one for this redirect.
		$host = wp_parse_url( REPLYBASH_APP_URL, PHP_URL_HOST );
		add_filter(
			'allowed_redirect_hosts',
			function ( $hosts ) use ( $host ) {
				$hosts[] = $host;
				return $hosts;
			}
		);
		wp_safe_redirect( $url );
		exit;
	}

	// The app's redirect back: ?page=replybash&replybash_key=…&replybash_state=…
	public static function finish_connect() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the state below is this flow's nonce.
		if ( ! isset( $_GET['page'], $_GET['replybash_state'] ) || self::PAGE !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$transient = 'replybash_state_' . get_current_user_id();
		$expected  = get_transient( $transient );
		$state     = sanitize_text_field( wp_unslash( $_GET['replybash_state'] ) );
		$key       = ReplyBash_Options::clean_key( isset( $_GET['replybash_key'] ) ? sanitize_text_field( wp_unslash( $_GET['replybash_key'] ) ) : '' );
		$agent     = isset( $_GET['replybash_agent'] ) ? sanitize_text_field( wp_unslash( $_GET['replybash_agent'] ) ) : '';
		$workspace = isset( $_GET['replybash_workspace'] ) ? sanitize_text_field( wp_unslash( $_GET['replybash_workspace'] ) ) : '';
		// phpcs:enable
		if ( ! is_string( $expected ) || ! hash_equals( $expected, $state ) || '' === $key ) {
			self::back( 'bad_state' );
		}
		delete_transient( $transient );
		ReplyBash_Options::connect( $key, $agent, $workspace );
		self::back( 'connected' );
	}

	public static function save_manual_key() {
		self::check( 'replybash_manual_key' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- check() above verified the nonce.
		$key = ReplyBash_Options::clean_key( isset( $_POST['replybash_key'] ) ? sanitize_text_field( wp_unslash( $_POST['replybash_key'] ) ) : '' );
		if ( '' === $key ) {
			self::back( 'bad_key' );
		}
		ReplyBash_Options::connect( $key );
		self::back( 'key_saved' );
	}

	public static function disconnect() {
		self::check( 'replybash_disconnect' );
		ReplyBash_Options::disconnect();
		self::back( 'disconnected' );
	}

	private static function notice() {
		$transient = 'replybash_notice_' . get_current_user_id();
		$code      = get_transient( $transient );
		if ( ! is_string( $code ) ) {
			return;
		}
		delete_transient( $transient );
		$messages = array(
			'connected'    => array( 'success', __( 'Connected. The chat now shows on your site.', 'replybash' ) ),
			'key_saved'    => array( 'success', __( 'Key saved. If the chat doesn\'t show, add this site\'s domain under Embed › Allowed domains in ReplyBash.', 'replybash' ) ),
			'disconnected' => array( 'info', __( 'Disconnected. The chat no longer shows on your site.', 'replybash' ) ),
			'bad_key'      => array( 'error', __( 'That doesn\'t look like an agent key. Copy it from Embed in ReplyBash (it looks like acme_7Hq2k).', 'replybash' ) ),
			'bad_state'    => array( 'error', __( 'That connection link has expired or was meant for another admin. Click Connect again.', 'replybash' ) ),
		);
		if ( isset( $messages[ $code ] ) ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $code ][0] ), esc_html( $messages[ $code ][1] ) );
		}
	}

	private static function post_form( $action, $button, $class = 'button' ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="replybash-inline-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
			<?php wp_nonce_field( $action ); ?>
			<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $button ); ?></button>
		</form>
		<?php
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$c = ReplyBash_Options::connection();
		?>
		<div class="wrap replybash">
			<h1 class="replybash-title">
				<img class="replybash-mark" src="<?php echo esc_url( plugins_url( 'assets/mark.svg', REPLYBASH_FILE ) ); ?>" alt="" width="28" height="28">
				<?php esc_html_e( 'ReplyBash', 'replybash' ); ?>
			</h1>
			<?php self::notice(); ?>

			<?php if ( '' === $c['key'] ) : ?>
				<div class="replybash-card replybash-connect">
					<h2><?php esc_html_e( 'Connect your AI agent', 'replybash' ); ?></h2>
					<p><?php esc_html_e( 'Sign in to ReplyBash, pick your agent and approve. The chat then shows on every page of this site: no code to paste.', 'replybash' ); ?></p>
					<?php self::post_form( 'replybash_connect', __( 'Connect', 'replybash' ), 'button button-primary button-hero replybash-primary' ); ?>
					<p class="replybash-muted">
						<?php
						printf(
							/* translators: %s: link to sign up */
							esc_html__( 'No account yet? %s, then come back and click Connect.', 'replybash' ),
							'<a href="' . esc_url( self::app_url( '/signup' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Create one free', 'replybash' ) . '</a>'
						);
						?>
					</p>
					<details class="replybash-manual">
						<summary><?php esc_html_e( 'Enter the key manually', 'replybash' ); ?></summary>
						<p class="replybash-muted"><?php esc_html_e( 'For agencies and sites ReplyBash can\'t send you back to. Copy the key from Embed, then add this site\'s domain under Allowed domains there.', 'replybash' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="replybash_manual_key">
							<?php wp_nonce_field( 'replybash_manual_key' ); ?>
							<label class="screen-reader-text" for="replybash_key"><?php esc_html_e( 'Agent key', 'replybash' ); ?></label>
							<input type="text" id="replybash_key" name="replybash_key" class="regular-text code" placeholder="acme_7Hq2k" autocomplete="off" spellcheck="false">
							<button type="submit" class="button"><?php esc_html_e( 'Save key', 'replybash' ); ?></button>
						</form>
					</details>
				</div>
			<?php else : ?>
				<div class="replybash-card replybash-connected">
					<div>
						<p class="replybash-status"><span class="replybash-dot" aria-hidden="true"></span>
							<?php
							if ( $c['agent'] ) {
								/* translators: 1: agent name, 2: workspace name */
								echo esc_html( $c['workspace'] ? sprintf( __( 'Connected to %1$s · %2$s', 'replybash' ), $c['agent'], $c['workspace'] ) : sprintf( __( 'Connected to %s', 'replybash' ), $c['agent'] ) );
							} else {
								esc_html_e( 'Connected', 'replybash' );
							}
							?>
						</p>
						<p class="replybash-muted">
							<?php esc_html_e( 'Agent key', 'replybash' ); ?> <code><?php echo esc_html( $c['key'] ); ?></code>
							· <?php esc_html_e( 'Colour, greeting and starter questions are set in ReplyBash.', 'replybash' ); ?>
						</p>
					</div>
					<div class="replybash-actions">
						<a class="button button-primary replybash-primary" href="<?php echo esc_url( self::app_url( '/app/embed' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open dashboard', 'replybash' ); ?></a>
						<?php self::post_form( 'replybash_connect', __( 'Change', 'replybash' ) ); ?>
						<?php self::post_form( 'replybash_disconnect', __( 'Disconnect', 'replybash' ), 'button-link button-link-delete' ); ?>
					</div>
				</div>
				<?php self::settings_form(); ?>
			<?php endif; ?>

			<div class="replybash-card">
				<h2><?php esc_html_e( 'Help', 'replybash' ); ?></h2>
				<ul class="replybash-links">
					<li><a href="<?php echo esc_url( self::app_url( '/docs/quickstart' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Quickstart', 'replybash' ); ?></a></li>
					<li><a href="<?php echo esc_url( self::app_url( '/docs/javascript-api' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'JavaScript API: open the chat from your own buttons', 'replybash' ); ?></a></li>
					<li><a href="mailto:support@replybash.com"><?php esc_html_e( 'Contact support', 'replybash' ); ?></a></li>
				</ul>
			</div>
		</div>
		<?php
	}

	private static function settings_form() {
		$s    = ReplyBash_Options::settings();
		$name = ReplyBash_Options::SETTINGS;
		?>
		<form method="post" action="options.php" class="replybash-card">
			<?php settings_fields( 'replybash' ); ?>
			<h2><?php esc_html_e( 'Where the chat shows', 'replybash' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Show the chat', 'replybash' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Show the chat button on this site', 'replybash' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Pages', 'replybash' ); ?></th>
					<td>
						<fieldset>
							<?php
							$modes = array(
								'all'    => __( 'Every page', 'replybash' ),
								'except' => __( 'Every page except these', 'replybash' ),
								'only'   => __( 'Only these pages', 'replybash' ),
							);
							foreach ( $modes as $value => $label ) :
								?>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[pages_mode]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $s['pages_mode'], $value ); ?>> <?php echo esc_html( $label ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
						<textarea name="<?php echo esc_attr( $name ); ?>[pages]" rows="4" class="large-text code" placeholder="/checkout&#10;/blog/*"><?php echo esc_textarea( $s['pages'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One page per line, like /checkout. End with * to include everything under it: /blog/* is the blog and every post in it.', 'replybash' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Your team', 'replybash' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[hide_staff]" value="1" <?php checked( $s['hide_staff'] ); ?>> <?php esc_html_e( 'Hide the chat from logged-in staff (anyone who can edit posts)', 'replybash' ); ?></label></td>
				</tr>
			</table>

			<?php if ( self::SHOW_IDENTIFY ) : ?>
			<h2><?php esc_html_e( 'Logged-in users', 'replybash' ); ?></h2>
			<p class="replybash-muted"><?php esc_html_e( 'For membership and shop sites: the agent knows who it is talking to, and the chat shows as Verified in your inbox, on every device.', 'replybash' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Identify users', 'replybash' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[identify]" value="1" <?php checked( $s['identify'] ); ?>> <?php esc_html_e( 'Tell the agent the name and email of logged-in users', 'replybash' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="replybash_secret"><?php esc_html_e( 'Identity secret', 'replybash' ); ?></label></th>
					<td>
						<input type="password" id="replybash_secret" name="<?php echo esc_attr( $name ); ?>[identity_secret]" class="regular-text code" autocomplete="new-password" placeholder="<?php echo esc_attr( $s['identity_secret'] ? __( 'Saved. Paste a new one to replace it.', 'replybash' ) : '' ); ?>">
						<p class="description">
							<?php
							printf(
								/* translators: %s: link to Embed */
								esc_html__( 'Turn on Identity verification in %s and paste the secret here. It stays on your server.', 'replybash' ),
								'<a href="' . esc_url( self::app_url( '/app/embed' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Embed', 'replybash' ) . '</a>'
							);
							?>
						</p>
					</td>
				</tr>
			</table>
			<?php endif; ?>
			<?php submit_button(); ?>
		</form>
		<?php
	}
}
