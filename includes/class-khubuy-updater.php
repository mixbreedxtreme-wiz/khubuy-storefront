<?php
/**
 * Native 1-click WordPress Plugin Updater backed by GitHub Releases.
 * Checks https://api.github.com/repos/mixbreedxtreme-wiz/khubuy-storefront/releases/latest
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Khubuy_Updater {

	const GITHUB_REPO    = 'mixbreedxtreme-wiz/khubuy-storefront';
	const PLUGIN_SLUG    = 'khubuy-storefront';
	const TRANSIENT_KEY  = 'khubuy_sf_gh_latest_release';
	const CACHE_SECONDS  = 1800; // 30 minutes

	private static $plugin_file = '';

	public static function init( $plugin_file ) {
		self::$plugin_file = plugin_basename( $plugin_file );

		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_for_update' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_source_folder_name' ), 10, 4 );
		add_filter( 'plugin_action_links_' . self::$plugin_file, array( __CLASS__, 'action_links' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_manual_check' ) );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'purge_cache_after_upgrade' ), 10, 2 );
	}

	/**
	 * Add "Settings" and "Check for Updates" links on WP Admin -> Plugins.
	 */
	public static function action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=khubuy-storefront' );
		$check_url    = wp_nonce_url( admin_url( 'plugins.php?khubuy_check_updates=1' ), 'khubuy_check_updates' );

		array_unshift(
			$links,
			'<a href="' . esc_url( $settings_url ) . '">Settings</a>',
			'<a href="' . esc_url( $check_url ) . '" style="color:#EA580C;font-weight:600;">Check for Updates</a>'
		);
		return $links;
	}

	/**
	 * Handle manual "Check for Updates" click on Plugins page.
	 */
	public static function handle_manual_check() {
		if ( empty( $_GET['khubuy_check_updates'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		check_admin_referer( 'khubuy_check_updates' );
		delete_transient( self::TRANSIENT_KEY );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		wp_safe_redirect( admin_url( 'plugins.php?khubuy_checked=1' ) );
		exit;
	}

	/**
	 * Fetch latest release info from GitHub API (cached).
	 */
	private static function get_latest_release( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) && ! empty( $cached['version'] ) ) {
				return $cached;
			}
		}

		$url      = 'https://api.github.com/repos/' . self::GITHUB_REPO . '/releases/latest';
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'Khubuy-Storefront-WordPress-Updater',
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['tag_name'] ) ) {
			return false;
		}

		$version = ltrim( (string) $body['tag_name'], 'vV' );
		$package = ! empty( $body['zipball_url'] ) ? (string) $body['zipball_url'] : '';

		// Prefer the exact khubuy-storefront.zip release asset if uploaded.
		if ( ! empty( $body['assets'] ) && is_array( $body['assets'] ) ) {
			foreach ( $body['assets'] as $asset ) {
				if ( ! empty( $asset['browser_download_url'] ) && '.zip' === substr( (string) $asset['name'], -4 ) ) {
					$package = (string) $asset['browser_download_url'];
					break;
				}
			}
		}

		$data = array(
			'version'      => $version,
			'package'      => $package,
			'url'          => ! empty( $body['html_url'] ) ? (string) $body['html_url'] : 'https://github.com/' . self::GITHUB_REPO,
			'published_at' => ! empty( $body['published_at'] ) ? (string) $body['published_at'] : '',
			'notes'        => ! empty( $body['body'] ) ? (string) $body['body'] : 'Latest Khubuy Storefront release.',
		);

		set_transient( self::TRANSIENT_KEY, $data, self::CACHE_SECONDS );
		return $data;
	}

	/**
	 * Inject update info into WordPress's native update_plugins transient.
	 */
	public static function check_for_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$force   = isset( $_GET['force-check'] );
		$release = self::get_latest_release( $force );
		if ( ! $release || empty( $release['version'] ) || empty( $release['package'] ) ) {
			return $transient;
		}

		$current = defined( 'KHUBUY_SF_VERSION' ) ? KHUBUY_SF_VERSION : '1.0.0';

		$item = (object) array(
			'id'           => 'https://github.com/' . self::GITHUB_REPO,
			'slug'         => self::PLUGIN_SLUG,
			'plugin'       => self::$plugin_file,
			'new_version'  => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'tested'       => get_bloginfo( 'version' ),
			'requires_php' => '7.4',
		);

		if ( version_compare( $release['version'], $current, '>' ) ) {
			$transient->response[ self::$plugin_file ] = $item;
			unset( $transient->no_update[ self::$plugin_file ] );
		} else {
			$transient->no_update[ self::$plugin_file ] = $item;
			unset( $transient->response[ self::$plugin_file ] );
		}

		return $transient;
	}

	/**
	 * Provide release changelog in WordPress "View version details" modal.
	 */
	public static function plugin_info( $res, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::PLUGIN_SLUG !== $args->slug ) {
			return $res;
		}

		$release = self::get_latest_release( false );
		if ( ! $release ) {
			return $res;
		}

		return (object) array(
			'name'          => 'Khubuy Storefront',
			'slug'          => self::PLUGIN_SLUG,
			'version'       => $release['version'],
			'author'        => '<a href="https://khubuy.co.za">Khubuy</a>',
			'homepage'      => 'https://khubuy.co.za',
			'download_link' => $release['package'],
			'last_updated'  => $release['published_at'],
			'sections'      => array(
				'description' => 'Complete Khubuy Brand Identity storefront UI/UX for WooCommerce — sticky header, live search, All Departments mega-menu, Flash Deals, product cards, Quick View, Wishlist, and SA checkout enhancements.',
				'changelog'   => nl2br( esc_html( $release['notes'] ) ),
			),
		);
	}

	/**
	 * Ensure extracted GitHub folder always normalizes to khubuy-storefront/.
	 */
	public static function fix_source_folder_name( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( empty( $hook_extra['plugin'] ) || self::$plugin_file !== $hook_extra['plugin'] ) {
			return $source;
		}

		$expected = trailingslashit( $remote_source ) . self::PLUGIN_SLUG . '/';
		if ( trailingslashit( $source ) === $expected ) {
			return $source;
		}

		if ( $wp_filesystem && $wp_filesystem->move( $source, $expected, true ) ) {
			return $expected;
		}

		return $source;
	}

	/**
	 * Clear cached release check right after an upgrade finishes.
	 */
	public static function purge_cache_after_upgrade( $upgrader, $options ) {
		if ( isset( $options['type'] ) && 'plugin' === $options['type'] ) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}
}
