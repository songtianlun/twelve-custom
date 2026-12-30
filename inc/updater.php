<?php
/**
 * Offers new GitHub releases as regular theme updates in wp-admin.
 *
 * @package Twelve_Custom
 */

require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

const TWELVE_CUSTOM_REPOSITORY = 'https://github.com/songtianlun/twelve-custom/';

/**
 * Cleans up a mirror address entered by the user.
 *
 * The result takes the place of "https://github.com/". A bare domain is taken
 * as an Xget instance, which serves GitHub under /gh/.
 *
 * @param string $url Address as entered.
 * @return string|false Address with a trailing slash, '' for no mirror, false if invalid.
 */
function twelve_custom_sanitize_mirror( $url ) {
	$url = trim( $url );
	if ( '' === $url ) {
		return '';
	}

	// Only https: whatever the mirror returns gets installed.
	$url   = esc_url_raw( $url, array( 'https' ) );
	$parts = $url ? wp_parse_url( $url ) : false;
	if ( empty( $parts['host'] ) || 'https' !== $parts['scheme'] || isset( $parts['user'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		return false;
	}

	$url = trailingslashit( $url );
	return '' === trim( $parts['path'] ?? '', '/' ) ? $url . 'gh/' : $url;
}

/**
 * Rewrites a github.com address to the configured mirror.
 *
 * @param string $url Address on github.com.
 * @return string Address on the mirror, or '' if no mirror is set.
 */
function twelve_custom_mirror_url( $url ) {
	$mirror = get_site_option( 'twelve_custom_github_mirror', '' );
	return $mirror ? $mirror . substr( $url, strlen( 'https://github.com/' ) ) : '';
}

/**
 * Downloads this theme's update through the mirror.
 *
 * Only the download is mirrored. Checking for updates needs api.github.com,
 * which mirrors such as Xget do not serve.
 *
 * Returning the original value lets WordPress download from GitHub as usual.
 *
 * @param bool|string|WP_Error $reply    Result of an earlier filter, false by default.
 * @param string               $package  Address of the zip.
 * @param WP_Upgrader          $upgrader Upgrader in use.
 * @return bool|string|WP_Error Path of the downloaded file, or the original value.
 */
function twelve_custom_download_from_mirror( $reply, $package, $upgrader ) {
	if ( false !== $reply || ! is_string( $package ) || 0 !== strpos( $package, TWELVE_CUSTOM_REPOSITORY . 'releases/download/' ) ) {
		return $reply;
	}

	$url = twelve_custom_mirror_url( $package );
	if ( ! $url ) {
		return $reply;
	}

	$upgrader->skin->feedback( '正在通过镜像下载：%s', esc_html( $url ) );
	$file = download_url( $url );
	if ( is_wp_error( $file ) ) {
		$error = $file->get_error_message();
	} elseif ( "PK\x03\x04" !== file_get_contents( $file, false, null, 0, 4 ) ) {
		// A wrong address often answers with some web page instead of an error.
		wp_delete_file( $file );
		$error = '返回的内容不是 zip 文件';
	} else {
		return $file;
	}

	$upgrader->skin->feedback( '镜像下载失败（%s），改为直连 GitHub。', esc_html( $error ) );
	return $reply;
}
add_filter( 'upgrader_pre_download', 'twelve_custom_download_from_mirror', 10, 3 );

/**
 * Returns the update checker, creating it on first use.
 *
 * @return \YahnisElsts\PluginUpdateChecker\v6p0\Vcs\ThemeUpdateChecker
 */
function twelve_custom_updater() {
	static $updater = null;

	if ( null === $updater ) {
		$updater = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
			TWELVE_CUSTOM_REPOSITORY,
			get_template_directory() . '/functions.php',
			'twelve-custom'
		);

		// Install the packaged zip attached to the release, not GitHub's source archive.
		$updater->getVcsApi()->enableReleaseAssets( '/^twelve-custom\.zip$/' );

		// Only published releases count: never fall back to bare tags or a branch.
		$updater->addFilter(
			'vcs_update_detection_strategies',
			static function ( $strategies ) {
				return array_intersect_key( $strategies, array( 'latest_release' => true ) );
			}
		);

		// The default of 3 seconds is too short for servers with a slow route to GitHub.
		$updater->addFilter(
			'request_update_options',
			static function ( $options ) {
				$options['timeout'] = 15;
				return $options;
			}
		);
	}

	return $updater;
}
twelve_custom_updater();

require __DIR__ . '/rollback.php';
if ( is_admin() ) {
	require __DIR__ . '/update-page.php';
}
