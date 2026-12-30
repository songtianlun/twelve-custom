<?php
/**
 * Custom HTML in the head, body and footer (Appearance > 自定义代码).
 *
 * @package Twelve_Custom
 */

/**
 * Lists the custom code settings.
 *
 * @return array[] See twelve_custom_add_section().
 */
function twelve_custom_code_settings() {
	return array(
		'code_header' => array( 'Header', 'code', '', '插入到 <code>&lt;/head&gt;</code> 之前，适合统计脚本、验证标签等。' ),
		'code_body'   => array( 'Body', 'code', '', '插入到 <code>&lt;body&gt;</code> 之后。' ),
		'code_footer' => array( 'Footer', 'code', '', '插入到 <code>&lt;/body&gt;</code> 之前。' ),
	);
}

/**
 * Adds the settings to the Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 */
function twelve_custom_code_customize( $wp_customize ) {
	twelve_custom_add_section(
		$wp_customize,
		'twelve_custom_code',
		array(
			'title'       => '自定义代码',
			'description' => 'HTML 代码会原样输出到网站的每个页面，请只填写可信的代码。此处的预览不会运行这些代码，发布后在网站上生效。',
			'priority'    => 135,
		),
		twelve_custom_code_settings()
	);
}
add_action( 'customize_register', 'twelve_custom_code_customize' );

/**
 * Links the section from the Appearance menu.
 */
function twelve_custom_code_menu() {
	add_theme_page( '自定义代码', '自定义代码', 'unfiltered_html', 'customize.php?autofocus[section]=twelve_custom_code' );
}
add_action( 'admin_menu', 'twelve_custom_code_menu' );

/**
 * Prints the code for the current hook.
 *
 * Skipped in the Customizer preview, so that half-typed code never runs and
 * broken code can always be removed there.
 */
function twelve_custom_code_print() {
	$names = array(
		'wp_head'      => 'code_header',
		'wp_body_open' => 'code_body',
		'wp_footer'    => 'code_footer',
	);
	$code  = get_theme_mod( $names[ current_action() ], '' );

	if ( $code && ! is_customize_preview() ) {
		echo $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- Raw HTML by design, saving it requires unfiltered_html.
	}
}
// After everything else in the head and footer, first in the body.
add_action( 'wp_head', 'twelve_custom_code_print', 999 );
add_action( 'wp_body_open', 'twelve_custom_code_print', 1 );
add_action( 'wp_footer', 'twelve_custom_code_print', 999 );
