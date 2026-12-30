<?php
/**
 * Footer settings (Appearance > 页脚设置) and output.
 *
 * @package Twelve_Custom
 */

/**
 * Lists the footer settings.
 *
 * @return array[] Label, type and default value, keyed by theme mod name.
 */
function twelve_custom_footer_settings() {
	return array(
		'footer_site_name_show' => array( '显示站点名称', 'checkbox', true ),
		'footer_wordpress_show' => array( '显示“由 WordPress 驱动”', 'checkbox', false ),
		'footer_icp_show' => array( '显示 ICP 备案号', 'checkbox', true ),
		'footer_icp_number' => array( 'ICP 备案号', 'text', '' ),
		'footer_police_show' => array( '显示公安备案号', 'checkbox', true ),
		'footer_police_number' => array( '公安备案号', 'text', '' ),
		'footer_police_icon' => array( '公安备案图标地址（可选）', 'url', '' ),
		'footer_wormhole_show' => array( '显示虫洞', 'checkbox', true ),
		'footer_wormhole_link' => array( '虫洞链接', 'url', 'https://www.foreverblog.cn/go.html' ),
		'footer_wormhole_image' => array( '虫洞图片地址（留空则显示文字）', 'url', 'https://i-cdn.frytea.com/images/wp/2026/09/wormhole_3_tp.gif' ),
		'footer_travelling_show' => array( '显示开往', 'checkbox', true ),
		'footer_travelling_link' => array( '开往链接', 'url', 'https://www.travellings.cn/go.html' ),
		'footer_travelling_image' => array( '开往图片地址（留空则显示文字）', 'url', 'https://i-cdn.frytea.com/images/wp/2026/09/travellings.gif' ),
	);
}

/**
 * Returns a footer setting, falling back to its default.
 *
 * @param string $name Setting name without the "footer_" prefix.
 * @return mixed
 */
function twelve_custom_footer_get( $name ) {
	$settings = twelve_custom_footer_settings();
	return get_theme_mod( 'footer_' . $name, $settings[ 'footer_' . $name ][2] );
}

/**
 * Adds the settings to the Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 */
function twelve_custom_footer_customize( $wp_customize ) {
	$sanitizers = array(
		'checkbox' => 'wp_validate_boolean',
		'text'     => 'sanitize_text_field',
		'url'      => 'esc_url_raw',
	);

	$wp_customize->add_section(
		'twelve_custom_footer',
		array(
			'title'       => '页脚设置',
			'description' => '备案号留空时不显示。',
			'priority'    => 130,
		)
	);

	foreach ( twelve_custom_footer_settings() as $name => $setting ) {
		$wp_customize->add_setting(
			$name,
			array(
				'default'           => $setting[2],
				'sanitize_callback' => $sanitizers[ $setting[1] ],
			)
		);
		$wp_customize->add_control(
			$name,
			array(
				'section' => 'twelve_custom_footer',
				'label'   => $setting[0],
				'type'    => $setting[1],
			)
		);
	}
}
add_action( 'customize_register', 'twelve_custom_footer_customize' );

/**
 * Links the section from the Appearance menu.
 */
function twelve_custom_footer_menu() {
	add_theme_page( '页脚设置', '页脚设置', 'edit_theme_options', 'customize.php?autofocus[section]=twelve_custom_footer' );
}
add_action( 'admin_menu', 'twelve_custom_footer_menu' );

/**
 * Takes the ICP number over from a hand-edited Twenty Twelve footer, once.
 */
function twelve_custom_footer_import_icp() {
	if ( is_customize_preview() || false !== get_theme_mod( 'footer_icp_number' ) ) {
		return;
	}

	$file   = get_theme_root( 'twentytwelve' ) . '/twentytwelve/footer.php';
	$number = '';
	if ( is_readable( $file ) && preg_match( '/\p{Han}ICP备\d+号(?:-\d+)?/u', file_get_contents( $file ), $match ) ) {
		$number = $match[0];
	}
	set_theme_mod( 'footer_icp_number', $number );
}
add_action( 'init', 'twelve_custom_footer_import_icp' );

/**
 * Builds a footer link that shows an image, or its title if there is none.
 *
 * @param string $name       Setting group: wormhole or travelling.
 * @param string $title      Link title.
 * @param string $image_attr Extra attributes for the image, already escaped.
 * @return string
 */
function twelve_custom_footer_badge( $name, $title, $image_attr ) {
	$image = twelve_custom_footer_get( $name . '_image' );

	return sprintf(
		'<a href="%1$s" target="_blank" rel="noopener" title="%2$s">%3$s</a>',
		esc_url( twelve_custom_footer_get( $name . '_link' ) ),
		esc_attr( $title ),
		$image ? sprintf( '<img src="%1$s" alt="%2$s" %3$s>', esc_url( $image ), esc_attr( $title ), $image_attr ) : esc_html( $title )
	);
}

/**
 * Prints the enabled footer items, with separators only between them.
 */
function twelve_custom_footer_items() {
	$items = array();

	if ( twelve_custom_footer_get( 'wordpress_show' ) ) {
		$items[] = sprintf(
			'<a href="%1$s" class="imprint" title="%2$s">%3$s</a>',
			esc_url( __( 'https://wordpress.org/', 'twentytwelve' ) ),
			esc_attr__( 'Semantic Personal Publishing Platform', 'twentytwelve' ),
			/* translators: %s: WordPress */
			esc_html( sprintf( __( 'Proudly powered by %s', 'twentytwelve' ), 'WordPress' ) )
		);
	}

	if ( twelve_custom_footer_get( 'site_name_show' ) ) {
		$items[] = sprintf(
			'<a href="%1$s" class="home-link" rel="home">%2$s</a>',
			esc_url( home_url( '/' ) ),
			get_bloginfo( 'name', 'display' )
		);
	}

	$icp = twelve_custom_footer_get( 'icp_number' );
	if ( $icp && twelve_custom_footer_get( 'icp_show' ) ) {
		$items[] = sprintf(
			'<a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer" class="beian-link">%s</a>',
			esc_html( $icp )
		);
	}

	$police = twelve_custom_footer_get( 'police_number' );
	if ( $police && twelve_custom_footer_get( 'police_show' ) ) {
		$icon    = twelve_custom_footer_get( 'police_icon' );
		$items[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer" class="beian-link">%2$s%3$s</a>',
			esc_url( 'https://beian.mps.gov.cn/#/query/webSearch?code=' . preg_replace( '/\D/', '', $police ) ),
			$icon ? sprintf( '<img src="%s" alt="" style="width:auto;height:16px;vertical-align:-3px;"> ', esc_url( $icon ) ) : '',
			esc_html( $police )
		);
	}

	if ( twelve_custom_footer_get( 'wormhole_show' ) && twelve_custom_footer_get( 'wormhole_link' ) ) {
		$items[] = twelve_custom_footer_badge( 'wormhole', '穿梭虫洞-随机访问十年之约友链博客', 'style="width:auto;height:16px;vertical-align:-3px;"' );
	}

	if ( twelve_custom_footer_get( 'travelling_show' ) && twelve_custom_footer_get( 'travelling_link' ) ) {
		$items[] = twelve_custom_footer_badge( 'travelling', '开往-友链接力', 'width="66" style="vertical-align:-3px;"' );
	}

	echo implode( "\n" . '<span role="separator" aria-hidden="true"></span>' . "\n", $items ); // phpcs:ignore WordPress.Security.EscapeOutput -- Escaped above.
}
