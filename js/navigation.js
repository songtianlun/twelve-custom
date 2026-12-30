/**
 * Handles toggling the navigation menu for small screens and
 * accessibility for submenu items.
 */
( function() {
	var nav = document.getElementById( 'site-navigation' ), button, menu;
	if ( ! nav ) {
		return;
	}

	button = nav.getElementsByTagName( 'button' )[0];
	menu   = nav.getElementsByTagName( 'ul' )[0];
	if ( ! button ) {
		return;
	}

	// Hide button if menu is missing or empty.
	if ( ! menu || ! menu.childNodes.length ) {
		button.style.display = 'none';
		return;
	}

	// Assign an ID for the default page list if no menu is set as Primary.
	if ( ! menu.id ) {
		menu.id = 'twentytwelve-page-list-menu';
	}

	button.setAttribute( 'aria-controls', menu.id );
	button.setAttribute( 'aria-expanded', 'false' );

	button.onclick = function() {
		if ( -1 === menu.className.indexOf( 'nav-menu' ) ) {
			menu.className = 'nav-menu';
		}

		if ( -1 !== button.className.indexOf( 'toggled-on' ) ) {
			button.setAttribute( 'aria-expanded', 'false' );
			button.className = button.className.replace( ' toggled-on', '' );
			menu.className = menu.className.replace( ' toggled-on', '' );
		} else {
			button.setAttribute( 'aria-expanded', 'true' );
			button.className += ' toggled-on';
			menu.className += ' toggled-on';
		}
	};

	// Give each submenu its own button, so the parent link stays a normal link. Only shown on small screens.
	menu.querySelectorAll( 'li > ul' ).forEach( function( submenu, index ) {
		var item   = submenu.parentNode,
			link   = item.querySelector( 'a' ),
			toggle = document.createElement( 'button' );

		function setOpen( open ) {
			item.classList.toggle( 'submenu-open', open );
			toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}

		submenu.id = submenu.id || menu.id + '-submenu-' + index;
		toggle.type = 'button';
		toggle.className = 'submenu-toggle';
		toggle.setAttribute( 'aria-label', link ? link.textContent : '' );
		toggle.setAttribute( 'aria-controls', submenu.id );
		toggle.onclick = function() {
			setOpen( ! item.classList.contains( 'submenu-open' ) );
		};
		item.insertBefore( toggle, submenu );

		// Start with the branch of the current page open.
		setOpen( item.matches( '.current-menu-ancestor, .current_page_ancestor' ) );
	} );
} )();

// Better focus for hidden submenu items for accessibility.
( function( $ ) {
	$( '.main-navigation' ).find( 'a' ).on( 'focus.twentytwelve blur.twentytwelve', function() {
		$( this ).parents( '.menu-item, .page_item' ).toggleClass( 'focus' );
	} );

  if ( 'ontouchstart' in window ) {
    // Not bound to body: browsers treat touchstart there as passive and ignore preventDefault().
    $( '.main-navigation' ).on( 'touchstart.twentytwelve',  '.menu-item-has-children > a, .page_item_has_children > a', function( e ) {
      // Small screens have submenu buttons, so a tap on the link just follows it.
      if ( ! window.matchMedia( '(min-width: 600px)' ).matches ) {
        return;
      }

      var el = $( this ).parent( 'li' );

      if ( ! el.hasClass( 'focus' ) ) {
        e.preventDefault();
        el.toggleClass( 'focus' );
        el.siblings( '.focus').removeClass( 'focus' );
      }
    } );

    // Close open submenus when tapping elsewhere.
    $( document ).on( 'touchstart.twentytwelve', function( e ) {
      if ( ! $( e.target ).closest( '.main-navigation' ).length ) {
        $( '.main-navigation .focus' ).removeClass( 'focus' );
      }
    } );
  }
} )( jQuery );
