<?php
/**
 * Appearance > 主题更新: manual update check, download mirror, auto-update switch and rollback.
 *
 * Installing is left to WordPress itself. The switch uses the same option as
 * the "enable auto-updates" link in the theme details, so both stay in sync.
 *
 * @package Twelve_Custom
 */

/**
 * Registers the page.
 */
function twelve_custom_update_menu() {
	add_theme_page( '主题更新', '主题更新', 'update_themes', 'twelve-custom-update', 'twelve_custom_update_page' );
}
add_action( 'admin_menu', 'twelve_custom_update_menu' );

/**
 * Returns to the page after a form was handled.
 *
 * @param string $notice Notice to show: checked, saved, mirror_invalid, rolled_back or rollback_failed.
 */
function twelve_custom_update_redirect( $notice ) {
	wp_safe_redirect( admin_url( 'themes.php?page=twelve-custom-update&notice=' . $notice ) );
	exit;
}

/**
 * Checks GitHub right away, regardless of when the last check was.
 */
function twelve_custom_handle_check() {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( '你没有更新主题的权限。', 403 );
	}
	check_admin_referer( 'twelve_custom_check' );

	$updater = twelve_custom_updater();
	$error   = '';
	if ( ! $updater->checkForUpdates() ) {
		$messages = array();
		foreach ( $updater->getLastRequestApiErrors() as $item ) {
			$messages[] = $item['error']->get_error_message();
		}
		$error = implode( ' ', array_unique( $messages ) );
	}
	set_transient( 'twelve_custom_check_error', $error, HOUR_IN_SECONDS );

	twelve_custom_update_redirect( 'checked' );
}
add_action( 'admin_post_twelve_custom_check', 'twelve_custom_handle_check' );

/**
 * Turns WordPress's own auto-update for this theme on or off.
 *
 * @param bool $enabled Whether to update automatically.
 */
function twelve_custom_set_auto_update( $enabled ) {
	$themes = array_diff( (array) get_site_option( 'auto_update_themes', array() ), array( get_template() ) );
	if ( $enabled ) {
		$themes[] = get_template();
	}
	update_site_option( 'auto_update_themes', array_values( $themes ) );
}

/**
 * Saves the auto-update switch.
 */
function twelve_custom_handle_auto_update() {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( '你没有更新主题的权限。', 403 );
	}
	check_admin_referer( 'twelve_custom_auto_update' );

	twelve_custom_set_auto_update( ! empty( $_POST['auto_update'] ) );

	twelve_custom_update_redirect( 'saved' );
}
add_action( 'admin_post_twelve_custom_auto_update', 'twelve_custom_handle_auto_update' );

/**
 * Saves the GitHub mirror.
 */
function twelve_custom_handle_mirror() {
	if ( ! current_user_can( 'update_themes' ) ) {
		wp_die( '你没有更新主题的权限。', 403 );
	}
	check_admin_referer( 'twelve_custom_mirror' );

	$mirror = twelve_custom_sanitize_mirror( isset( $_POST['mirror'] ) ? (string) wp_unslash( $_POST['mirror'] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( false === $mirror ) {
		twelve_custom_update_redirect( 'mirror_invalid' );
	}
	update_site_option( 'twelve_custom_github_mirror', $mirror );

	twelve_custom_update_redirect( 'saved' );
}
add_action( 'admin_post_twelve_custom_mirror', 'twelve_custom_handle_mirror' );

/**
 * Renders the page.
 */
function twelve_custom_update_page() {
	$updater    = twelve_custom_updater();
	$theme      = get_template();
	$update     = $updater->getUpdate();
	$last_check = $updater->getUpdateState()->getLastCheck();
	$auto       = in_array( $theme, (array) get_site_option( 'auto_update_themes', array() ), true );
	$notice     = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$error      = 'checked' === $notice ? get_transient( 'twelve_custom_check_error' ) : '';
	$mirror     = get_site_option( 'twelve_custom_github_mirror', '' );
	$backups    = array_diff_key( twelve_custom_backups(), array( $updater->getInstalledVersion() => '' ) );
	?>
	<div class="wrap">
		<h1>主题更新</h1>

		<?php if ( $error ) : ?>
			<div class="notice notice-error"><p>检查失败，服务器可能无法访问 GitHub：<?php echo esc_html( $error ); ?></p></div>
		<?php elseif ( 'checked' === $notice && ! $update ) : ?>
			<div class="notice notice-success"><p>检查完成，当前已是最新版本。</p></div>
		<?php elseif ( 'saved' === $notice ) : ?>
			<div class="notice notice-success"><p>设置已保存。</p></div>
		<?php elseif ( 'mirror_invalid' === $notice ) : ?>
			<div class="notice notice-error"><p>镜像地址无效，未保存。请填写以 https:// 开头的地址。</p></div>
		<?php elseif ( 'rolled_back' === $notice ) : ?>
			<div class="notice notice-success"><p>已回滚到 <?php echo esc_html( $updater->getInstalledVersion() ); ?>，并关闭了自动更新，避免再次装上新版本。</p></div>
		<?php elseif ( 'rollback_failed' === $notice ) : ?>
			<div class="notice notice-error"><p>回滚失败：<?php echo esc_html( get_transient( 'twelve_custom_rollback_error' ) ); ?></p></div>
		<?php endif; ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">当前版本</th>
				<td><?php echo esc_html( $updater->getInstalledVersion() ); ?></td>
			</tr>
			<tr>
				<th scope="row">可用更新</th>
				<td>
					<?php if ( $update ) : ?>
						<p><strong><?php echo esc_html( $update->version ); ?></strong>
						（<a href="https://github.com/songtianlun/twelve-custom/releases" target="_blank" rel="noopener">更新说明</a>）</p>
						<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( self_admin_url( 'update.php?action=upgrade-theme&theme=' . rawurlencode( $theme ) ), 'upgrade-theme_' . $theme ) ); ?>">更新到 <?php echo esc_html( $update->version ); ?></a></p>
					<?php else : ?>
						暂无
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row">上次检查</th>
				<td>
					<p><?php echo $last_check ? esc_html( wp_date( 'Y-m-d H:i:s', $last_check ) ) : '从未'; ?></p>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="twelve_custom_check">
						<?php wp_nonce_field( 'twelve_custom_check' ); ?>
						<p><button class="button">立即检查</button></p>
					</form>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="twelve-custom-mirror">GitHub 镜像</label></th>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="twelve_custom_mirror">
						<?php wp_nonce_field( 'twelve_custom_mirror' ); ?>
						<p><input type="url" class="regular-text code" id="twelve-custom-mirror" name="mirror" value="<?php echo esc_attr( $mirror ); ?>" placeholder="https://xget.example.com/"></p>
						<p class="description">下载更新包时优先使用，失败时自动直连 GitHub。检查更新始终直连。留空则不使用镜像。</p>
						<p class="description">Xget 实例填域名即可，会自动补上 <code>gh/</code>；其他镜像填写用来替换 <code>https://github.com/</code> 的完整前缀。</p>
						<p class="description">更新包由镜像提供，请只使用自己搭建或信任的镜像。</p>
						<p><button class="button">保存</button></p>
					</form>
				</td>
			</tr>
			<tr>
				<th scope="row">自动更新</th>
				<td>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="twelve_custom_auto_update">
						<?php wp_nonce_field( 'twelve_custom_auto_update' ); ?>
						<p><label><input type="checkbox" name="auto_update" value="1" <?php checked( $auto ); ?>> 发现新版本后自动安装</label></p>
						<p class="description">由 WordPress 定时任务执行，每天约检查两次。</p>
						<p><button class="button">保存</button></p>
					</form>
				</td>
			</tr>
			<tr>
				<th scope="row">版本回滚</th>
				<td>
					<?php foreach ( $backups as $version => $file ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="twelve_custom_rollback">
							<input type="hidden" name="version" value="<?php echo esc_attr( $version ); ?>">
							<?php wp_nonce_field( 'twelve_custom_rollback', '_wpnonce', false ); ?>
							<p>
								<strong><?php echo esc_html( $version ); ?></strong>
								（备份于 <?php echo esc_html( wp_date( 'Y-m-d H:i:s', filemtime( $file ) ) ); ?>）
								<button class="button">回滚到此版本</button>
							</p>
						</form>
					<?php endforeach; ?>
					<?php if ( ! $backups ) : ?>
						<p>暂无备份</p>
					<?php endif; ?>
					<p class="description">每次更新前自动备份当前版本，保留最近 <?php echo (int) TWELVE_CUSTOM_BACKUP_LIMIT; ?> 个。回滚只替换主题文件，不影响文章和设置，并会关闭自动更新。</p>
				</td>
			</tr>
		</table>
	</div>
	<?php
}
