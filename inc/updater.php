<?php
/**
 * Offers new GitHub releases as regular theme updates in wp-admin.
 *
 * @package Twelve_Custom
 */

require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

/**
 * Returns the update checker, creating it on first use.
 *
 * @return \YahnisElsts\PluginUpdateChecker\v6p0\Vcs\ThemeUpdateChecker
 */
function twelve_custom_updater() {
	static $updater = null;

	if ( null === $updater ) {
		$updater = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
			'https://github.com/songtianlun/twelve-custom/',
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

if ( is_admin() ) {
	require __DIR__ . '/update-page.php';
}
