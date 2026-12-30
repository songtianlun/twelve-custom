<?php
/**
 * Makes the years in lists by the Simple Yearly Archive plugin collapsible.
 *
 * @package Twelve_Custom
 */

/**
 * Wraps each year in a <details> element, with only the first one open.
 *
 * @param string $content Post content.
 * @return string
 */
function twelve_custom_fold_years( $content ) {
	if ( false === strpos( $content, 'class="sya_container"' ) || is_feed() || ! twelve_custom_reading_get( 'archive_fold_years' ) ) {
		return $content;
	}

	// Every year starts with an anchor, followed by its title and a list.
	$years = preg_split( '~(?=<a id="year\d+"></a>)~', $content );
	$html  = array_shift( $years );
	foreach ( $years as $index => $year ) {
		$start = strpos( $year, '<ul' );
		$end   = strpos( $year, '</ul></div>' );
		$end   = false === $end ? strrpos( $year, '</ul>' ) : $end;
		if ( false === $start || false === $end ) {
			$html .= $year;
			continue;
		}
		$end += strlen( '</ul>' );

		$html .= '<details class="sya_year"' . ( 0 === $index ? ' open' : '' ) . '>'
			. '<summary>' . substr( $year, 0, $start ) . '</summary>'
			. substr( $year, $start, $end - $start )
			. '</details>' . substr( $year, $end );
	}

	$zero = '<span class="sya_comments"><span class="sya_bracket">(</span>0<span class="sya_bracket">)</span></span>';
	return str_replace( $zero, '', $html );
}
// After shortcodes, which run at 11.
add_filter( 'the_content', 'twelve_custom_fold_years', 20 );
