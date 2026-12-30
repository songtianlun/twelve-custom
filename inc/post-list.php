<?php
/**
 * Shortens long posts on the home page and in archives.
 *
 * @package Twelve_Custom
 */

/**
 * Counts the characters a reader sees, ignoring markup and whitespace.
 *
 * @param string $html HTML.
 * @return int
 */
function twelve_custom_text_length( $html ) {
	$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
	return mb_strlen( (string) preg_replace( '/\s+/u', '', $text ), 'UTF-8' );
}

/**
 * Splits HTML into its top-level blocks, such as paragraphs and code blocks.
 *
 * Joining the result gives back the original HTML.
 *
 * @param string $html HTML.
 * @return string[]
 */
function twelve_custom_split_blocks( $html ) {
	$void   = array( 'area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr' );
	$blocks = array();
	$block  = '';
	$open   = array();

	foreach ( wp_html_split( $html ) as $token ) {
		$block .= $token;
		if ( ! preg_match( '~^<(/?)([a-z][a-z0-9-]*)~i', $token, $matches ) ) {
			continue;
		}

		$tag = strtolower( $matches[2] );
		if ( '' === $matches[1] ) {
			if ( ! in_array( $tag, $void, true ) ) {
				$open[] = $tag;
				continue;
			}
		} else {
			// Also closes tags left open inside; stray closing tags are ignored.
			$position = array_keys( $open, $tag, true );
			if ( ! $position ) {
				continue;
			}
			$open = array_slice( $open, 0, end( $position ) );
		}

		if ( ! $open ) {
			$blocks[] = $block;
			$block    = '';
		}
	}

	if ( '' !== $block ) {
		$blocks[] = $block;
	}
	return $blocks;
}

/**
 * Takes the opening blocks of a long post, without cutting any of them.
 *
 * @param string $html Post content.
 * @return string Opening of the post, '' if it does not start with anything short enough.
 */
function twelve_custom_opening( $html ) {
	$target  = twelve_custom_reading_get( 'list_opening_length' );
	$opening = array();
	$length  = 0;

	foreach ( twelve_custom_split_blocks( $html ) as $block ) {
		$block_length = twelve_custom_text_length( $block );
		if ( $length + $block_length > 2 * $target ) {
			break;
		}
		$opening[] = $block;
		$length   += $block_length;
		if ( $length >= $target ) {
			break;
		}
	}

	// Never end on a heading or an empty block.
	while ( $opening && ( preg_match( '~^\s*<h[1-6]\b~i', end( $opening ) ) || '' === trim( end( $opening ) ) ) ) {
		array_pop( $opening );
	}
	return implode( '', $opening );
}

/**
 * Displays a post in a list: short posts in full, long ones shortened.
 *
 * A "more" tag or a handwritten excerpt takes precedence over the automatic cut.
 */
function twelve_custom_the_list_content() {
	$more_text = __( 'Continue reading <span class="meta-nav">&rarr;</span>', 'twentytwelve' );

	if ( ! twelve_custom_reading_get( 'list_shorten' ) || post_password_required() || false !== strpos( get_post()->post_content, '<!--more' ) ) {
		the_content( $more_text );
		return;
	}

	/** This filter is documented in wp-includes/post-template.php */
	$content = str_replace( ']]>', ']]&gt;', apply_filters( 'the_content', get_the_content() ) );
	if ( twelve_custom_text_length( $content ) <= twelve_custom_reading_get( 'list_full_length' ) ) {
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput -- Same as the_content().
		return;
	}

	$opening = has_excerpt() ? wpautop( get_the_excerpt() ) : twelve_custom_opening( $content );
	if ( '' === $opening ) {
		$text    = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' ) ) );
		$opening = '<p>' . esc_html( mb_substr( $text, 0, twelve_custom_reading_get( 'list_opening_length' ), 'UTF-8' ) ) . '&hellip;</p>';
	}

	echo $opening; // phpcs:ignore WordPress.Security.EscapeOutput -- Same as the_content().
	if ( rtrim( $opening ) === rtrim( $content ) ) {
		return; // Nothing was left out.
	}
	printf( '<p class="more-link-wrap"><a href="%s" class="more-link">%s</a></p>', esc_url( get_permalink() ), wp_kses_post( $more_text ) );
}
