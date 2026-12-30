<?php
/**
 * Carries appearance settings over when switching from Twenty Twelve.
 *
 * WordPress already keeps menus and widgets on a switch, but the header image,
 * colors, background and Additional CSS are stored per theme.
 *
 * @package Twelve_Custom
 */

/**
 * Copies Twenty Twelve's settings once, never overwriting existing ones.
 *
 * @param string        $old_name  Name of the previous theme.
 * @param WP_Theme|null $old_theme Previous theme, if it still exists.
 */
function twelve_custom_migrate_settings( $old_name, $old_theme = null ) {
	if ( ! $old_theme instanceof WP_Theme || 'twentytwelve' !== $old_theme->get_stylesheet() ) {
		return;
	}
	if ( get_theme_mod( 'twelve_custom_migrated' ) ) {
		return;
	}

	$old_mods = get_option( 'theme_mods_twentytwelve' );
	$new_mods = get_theme_mods();
	$new_mods = is_array( $new_mods ) ? $new_mods : array();

	if ( is_array( $old_mods ) ) {
		// Widgets are handled by WordPress; the CSS post belongs to the old theme.
		unset( $old_mods['sidebars_widgets'], $old_mods['custom_css_post_id'] );
		foreach ( $old_mods as $name => $value ) {
			if ( is_string( $name ) && ! array_key_exists( $name, $new_mods ) ) {
				set_theme_mod( $name, $value );
			}
		}
	}

	$old_css = wp_get_custom_css( 'twentytwelve' );
	if ( $old_css && ! wp_get_custom_css() ) {
		// wp_update_custom_css_post() expects unslashed data.
		wp_update_custom_css_post( $old_css );
	}

	set_theme_mod( 'twelve_custom_migrated', true );
}
add_action( 'after_switch_theme', 'twelve_custom_migrate_settings', 20, 2 );
