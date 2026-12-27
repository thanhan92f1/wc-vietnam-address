/**
 * Ward / commune dropdown for Vietnamese addresses (classic checkout and
 * "My account" address forms).
 *
 * When the country is Vietnam the city text input is swapped for a select
 * listing the wards of the chosen province; for any other country the
 * original input comes back. The ward list (assets/data/wards.json) is
 * fetched once and cached by the browser.
 */
( function ( $ ) {
	'use strict';

	const params = window.wc_vn_address_params;
	if ( ! params ) {
		return;
	}

	let wards = null;
	const inputs = {};

	function loadWards() {
		if ( ! wards ) {
			wards = $.getJSON( params.wards_url );
		}
		return wards;
	}

	function countryOf( type ) {
		const $country = $( '#' + type + '_country' );
		return $country.length ? $country.val() : params.country;
	}

	function restoreInput( type ) {
		const $city = $( '#' + type + '_city' );
		if ( $city.is( 'select' ) && inputs[ type ] ) {
			if ( $city.data( 'select2' ) ) {
				$city.selectWoo( 'destroy' );
			}
			$city.replaceWith( inputs[ type ].val( '' ) );
		}
	}

	function toSelect( type, $input ) {
		inputs[ type ] = $input;
		const $select = $( '<select></select>' )
			.attr( {
				id: $input.attr( 'id' ),
				name: $input.attr( 'name' ),
				autocomplete: 'address-level2',
			} )
			.addClass( 'wc-vn-address-ward' );
		$input.replaceWith( $select );
		return $select;
	}

	function sync( type ) {
		const $city = $( '#' + type + '_city' );
		if ( ! $city.length ) {
			return;
		}
		if ( countryOf( type ) !== params.country ) {
			restoreInput( type );
			return;
		}

		const current = $city.val();
		const state = $( '#' + type + '_state' ).val();

		loadWards().done( function ( data ) {
			const list = ( state && data[ state ] ) || [];
			const $select = $city.is( 'select' ) ? $( '#' + type + '_city' ) : toSelect( type, $city );

			$select.empty().append(
				$( '<option></option>' ).val( '' ).text( list.length ? params.i18n.choose_ward : params.i18n.choose_province )
			);
			list.forEach( function ( ward ) {
				$select.append( $( '<option></option>' ).val( ward[ 1 ] ).text( ward[ 1 ] ).attr( 'data-code', ward[ 0 ] ) );
			} );
			$select.val( list.some( ( ward ) => ward[ 1 ] === current ) ? current : '' );

			if ( $.fn.selectWoo ) {
				$select.selectWoo( { width: '100%' } );
			}
		} );
	}

	function syncAll() {
		sync( 'billing' );
		sync( 'shipping' );
	}

	$( function () {
		$( document.body ).on( 'country_to_state_changed', syncAll );
		$( document.body ).on( 'change', '#billing_state, #shipping_state', function () {
			sync( this.id.replace( '_state', '' ) );
		} );
		syncAll();
	} );
} )( jQuery );
