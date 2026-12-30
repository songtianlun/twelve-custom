<?php
/**
 * Offers new GitHub releases as regular theme updates in wp-admin.
 *
 * @package Twelve_Custom
 */

require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

$twelve_custom_updater = \YahnisElsts\PluginUpdateChecker\v6\PucFactory::buildUpdateChecker(
	'https://github.com/songtianlun/twelve-custom/',
	get_template_directory() . '/functions.php',
	'twelve-custom'
);

// Install the packaged zip attached to the release, not GitHub's source archive.
$twelve_custom_updater->getVcsApi()->enableReleaseAssets( '/^twelve-custom\.zip$/' );

// Only published releases count: never fall back to bare tags or a branch.
$twelve_custom_updater->addFilter(
	'vcs_update_detection_strategies',
	static function ( $strategies ) {
		return array_intersect_key( $strategies, array( 'latest_release' => true ) );
	}
);
