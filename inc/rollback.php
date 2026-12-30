<?php
/**
 * Keeps the last installed versions of the theme and can put them back.
 *
 * @package Twelve_Custom
 */

const TWELVE_CUSTOM_BACKUP_DIR   = WP_CONTENT_DIR . '/twelve-custom-backups';
const TWELVE_CUSTOM_BACKUP_LIMIT = 3;

/**
 * Lists the saved versions, most recently saved first.
 *
 * @return string[] Zip paths keyed by version.
 */
function twelve_custom_backups() {
	$times = array();
	foreach ( (array) glob( TWELVE_CUSTOM_BACKUP_DIR . '/twelve-custom-*.zip' ) as $file ) {
		$times[ $file ] = filemtime( $file );
	}
	arsort( $times );

	$backups = array();
	foreach ( array_keys( $times ) as $file ) {
		$backups[ substr( basename( $file, '.zip' ), strlen( 'twelve-custom-' ) ) ] = $file;
	}
	return $backups;
}

/**
 * Saves the installed version and drops the oldest ones.
 *
 * @return true|WP_Error
 */
function twelve_custom_create_backup() {
	$source  = get_template_directory();
	$headers = get_file_data( $source . '/style.css', array( 'Version' => 'Version' ) );
	$version = $headers['Version'];
	if ( ! preg_match( '/^\d[\w.\-]*$/', $version ) ) {
		return new WP_Error( 'twelve_custom_backup', '无法读取当前版本号' );
	}
	if ( ! wp_mkdir_p( TWELVE_CUSTOM_BACKUP_DIR ) || ! wp_is_writable( TWELVE_CUSTOM_BACKUP_DIR ) ) {
		return new WP_Error( 'twelve_custom_backup', '目录不可写：' . TWELVE_CUSTOM_BACKUP_DIR );
	}
	if ( ! file_exists( TWELVE_CUSTOM_BACKUP_DIR . '/index.php' ) ) {
		file_put_contents( TWELVE_CUSTOM_BACKUP_DIR . '/index.php', "<?php\n// Silence is golden.\n" );
	}

	// Written under another name first, so that a failure never leaves a broken backup.
	$file = TWELVE_CUSTOM_BACKUP_DIR . '/twelve-custom-' . $version . '.zip';
	$temp = $file . '.tmp';
	wp_delete_file( $temp );

	// PclZip comes with WordPress and does not need the zip extension.
	require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
	$zip = new PclZip( $temp );
	if ( ! $zip->create( $source, PCLZIP_OPT_REMOVE_PATH, $source, PCLZIP_OPT_ADD_PATH, get_template() ) || ! rename( $temp, $file ) ) {
		wp_delete_file( $temp );
		return new WP_Error( 'twelve_custom_backup', $zip->errorInfo( true ) );
	}

	clearstatcache();
	foreach ( array_slice( twelve_custom_backups(), TWELVE_CUSTOM_BACKUP_LIMIT ) as $old ) {
		wp_delete_file( $old );
	}
	return true;
}

/**
 * Saves the installed version right before it gets replaced.
 *
 * Covers manual and automatic updates, uploading a zip, and rolling back.
 *
 * @param string|WP_Error $source        Unpacked new version.
 * @param string          $remote_source Directory containing it.
 * @param WP_Upgrader     $upgrader      Upgrader in use.
 * @param array           $hook_extra    What is being installed.
 * @return string|WP_Error Unchanged source.
 */
function twelve_custom_backup_before_install( $source, $remote_source, $upgrader, $hook_extra = array() ) {
	if ( is_wp_error( $source ) || ! $upgrader instanceof Theme_Upgrader ) {
		return $source;
	}

	// Updates name the theme; uploads are recognized by their directory.
	$theme = $hook_extra['theme'] ?? basename( $source );
	if ( get_template() !== $theme ) {
		return $source;
	}

	$result = twelve_custom_create_backup();
	if ( is_wp_error( $result ) ) {
		$upgrader->skin->feedback( '当前版本备份失败，更新后将无法回滚到此版本：%s', esc_html( $result->get_error_message() ) );
	} else {
		$upgrader->skin->feedback( '已备份当前版本，可在「外观 → 主题更新」中回滚。' );
	}
	return $source;
}
add_filter( 'upgrader_source_selection', 'twelve_custom_backup_before_install', 20, 4 );

/**
 * Puts a saved version back.
 */
function twelve_custom_handle_rollback() {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( '你没有更新主题的权限。', 403 );
	}
	check_admin_referer( 'twelve_custom_rollback' );

	$version = isset( $_POST['version'] ) ? sanitize_text_field( wp_unslash( $_POST['version'] ) ) : '';
	$backups = twelve_custom_backups();
	if ( ! isset( $backups[ $version ] ) ) {
		wp_die( '找不到这个版本的备份。', 404 );
	}

	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
	$skin     = new WP_Ajax_Upgrader_Skin();
	$upgrader = new Theme_Upgrader( $skin );
	$result   = $upgrader->install( $backups[ $version ], array( 'overwrite_package' => true ) );

	if ( true !== $result ) {
		$error = is_wp_error( $result ) ? $result->get_error_message() : $skin->get_error_messages();
		set_transient( 'twelve_custom_rollback_error', $error ? $error : '无法写入主题目录。', HOUR_IN_SECONDS );
		twelve_custom_update_redirect( 'rollback_failed' );
	}

	// Otherwise the version just left would be installed again within hours.
	twelve_custom_set_auto_update( false );
	twelve_custom_update_redirect( 'rolled_back' );
}
add_action( 'admin_post_twelve_custom_rollback', 'twelve_custom_handle_rollback' );
