<?php
/**
 * Shared code for the theme's settings, and the reading settings (Appearance > 阅读设置).
 *
 * @package Twelve_Custom
 */

/**
 * Adds a section with simple settings to the Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 * @param string               $section      Section ID.
 * @param array                $args         Section arguments.
 * @param array[]              $settings     Label, type, default value and optional description, keyed by theme mod name.
 */
function twelve_custom_add_section( $wp_customize, $section, $args, $settings ) {
	$sanitizers = array(
		'checkbox' => 'wp_validate_boolean',
		'code'     => '', // Kept as is, so it needs the unfiltered_html capability below.
		'number'   => 'twelve_custom_sanitize_number',
		'text'     => 'sanitize_text_field',
		'url'      => 'esc_url_raw',
	);

	$wp_customize->add_section( $section, $args );

	foreach ( $settings as $name => $setting ) {
		$is_code = 'code' === $setting[1];

		$wp_customize->add_setting(
			$name,
			array(
				'default'           => $setting[2],
				'capability'        => $is_code ? 'unfiltered_html' : 'edit_theme_options',
				'transport'         => $is_code ? 'postMessage' : 'refresh',
				'sanitize_callback' => $sanitizers[ $setting[1] ],
			)
		);
		$wp_customize->add_control(
			$name,
			array(
				'section'     => $section,
				'label'       => $setting[0],
				'type'        => $is_code ? 'textarea' : $setting[1],
				'description' => $setting[3] ?? '',
				'input_attrs' => 'number' === $setting[1] ? array( 'min' => 1 ) : array(),
			)
		);
	}
}

/**
 * Accepts positive whole numbers, going back to the default for anything else.
 *
 * @param mixed                $value   Value as entered.
 * @param WP_Customize_Setting $setting Setting.
 * @return int
 */
function twelve_custom_sanitize_number( $value, $setting ) {
	return is_numeric( $value ) && $value >= 1 ? (int) $value : $setting->default;
}

/**
 * Lists the reading settings.
 *
 * @return array[] See twelve_custom_add_section().
 */
function twelve_custom_reading_settings() {
	return array(
		'list_shorten'        => array( '列表页自动截断长文', 'checkbox', true, '用于首页、分类、标签和归档页。文章里的 <code>&lt;!--more--&gt;</code> 始终有效。' ),
		'list_full_length'    => array( '不超过多少字时显示全文', 'number', 500 ),
		'list_opening_length' => array( '截断后大约显示多少字', 'number', 200, '按段落截断，不会切断段落或代码块，实际最多可达此值的 2 倍。' ),
		'archive_fold_years'  => array( '按年份折叠文章列表', 'checkbox', true, '用于 Simple Yearly Archive 插件生成的列表。默认展开最近一年，并隐藏为 0 的评论数。' ),
	);
}

/**
 * Returns a reading setting, falling back to its default.
 *
 * @param string $name Setting name.
 * @return mixed
 */
function twelve_custom_reading_get( $name ) {
	return get_theme_mod( $name, twelve_custom_reading_settings()[ $name ][2] );
}

/**
 * Adds the reading settings to the Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 */
function twelve_custom_reading_customize( $wp_customize ) {
	twelve_custom_add_section(
		$wp_customize,
		'twelve_custom_reading',
		array(
			'title'    => '阅读设置',
			'priority' => 125,
		),
		twelve_custom_reading_settings()
	);
}
add_action( 'customize_register', 'twelve_custom_reading_customize' );

/**
 * Links the section from the Appearance menu.
 */
function twelve_custom_reading_menu() {
	add_theme_page( '阅读设置', '阅读设置', 'edit_theme_options', 'customize.php?autofocus[section]=twelve_custom_reading' );
}
add_action( 'admin_menu', 'twelve_custom_reading_menu' );
