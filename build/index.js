( function () {
	'use strict';

	if (
		! window.wp ||
		! window.wp.element ||
		! window.wp.i18n ||
		! window.wp.data ||
		! window.wc ||
		! window.wc.blocksCheckout ||
		! window.wc.wcSettings
	) {
		return;
	}

	var el = window.wp.element.createElement;
	var useEffect = window.wp.element.useEffect;
	var useState = window.wp.element.useState;
	var useCallback = window.wp.element.useCallback;
	var __ = window.wp.i18n.__;
	var useDispatch = window.wp.data.useDispatch;
	var useSelect = window.wp.data.useSelect;
	var registerCheckoutBlock = window.wc.blocksCheckout.registerCheckoutBlock;
	var getSetting = window.wc.wcSettings.getSetting;

	var metadata = {
		name: 'codexa/checkout-b2b-fields',
		parent: [ 'woocommerce/checkout-fields-block' ],
		attributes: {
			lock: {
				type: 'object',
				default: {
					remove: true,
					move: true,
				},
			},
		},
	};

	var settings = getSetting( 'codexa-checkout-bridge_data', {
		namespace: 'codexa-checkout-bridge',
		vatFieldKey: 'codexa_vat_id',
		deliveryNoteFieldKey: 'codexa_delivery_note',
		vatRegexSource: '^[A-Z]{2}[A-Z0-9]{6,14}$',
		deliveryNoteMaxLen: 200,
	} );

	var VAT_REGEX = new RegExp( settings.vatRegexSource, 'i' );
	var VAT_ERROR_ID = 'codexa_vat_id_invalid';
	var NOTE_ERROR_ID = 'codexa_delivery_note_too_long';

	function B2BCheckoutFieldsBlock( props ) {
		var checkoutExtensionData = props.checkoutExtensionData || {};
		var setExtensionData = checkoutExtensionData.setExtensionData;

		var vatState = useState( '' );
		var vatId = vatState[ 0 ];
		var setVatId = vatState[ 1 ];

		var noteState = useState( '' );
		var deliveryNote = noteState[ 0 ];
		var setDeliveryNote = noteState[ 1 ];

		var validationDispatch = useDispatch( 'wc/store/validation' ) || {};

		var validationErrors = useSelect( function ( select ) {
			var store = select( 'wc/store/validation' );
			if ( ! store || ! store.getValidationError ) {
				return { vat: null, note: null };
			}
			return {
				vat: store.getValidationError( VAT_ERROR_ID ),
				note: store.getValidationError( NOTE_ERROR_ID ),
			};
		}, [] );

		useEffect(
			function () {
				if ( typeof setExtensionData === 'function' ) {
					setExtensionData( settings.namespace, settings.vatFieldKey, '' );
					setExtensionData( settings.namespace, settings.deliveryNoteFieldKey, '' );
				}
			},
			[ setExtensionData ]
		);

		var handleVatChange = useCallback(
			function ( event ) {
				var rawValue = event.target.value;
				var normalized = rawValue.trim().toUpperCase();
				setVatId( rawValue );

				if ( typeof setExtensionData === 'function' ) {
					setExtensionData( settings.namespace, settings.vatFieldKey, normalized );
				}

				if ( normalized !== '' && ! VAT_REGEX.test( normalized ) ) {
					if ( validationDispatch.setValidationErrors ) {
						var vatErrorPayload = {};
						vatErrorPayload[ VAT_ERROR_ID ] = {
							message: __(
								'Please enter a valid VAT / Tax ID (e.g. DE123456789).',
								'woo-blocks-hpos-checkout-bridge'
							),
							hidden: true,
						};
						validationDispatch.setValidationErrors( vatErrorPayload );
					}
				} else if ( validationDispatch.clearValidationError ) {
					validationDispatch.clearValidationError( VAT_ERROR_ID );
				}
			},
			[ setExtensionData, validationDispatch ]
		);

		var handleNoteChange = useCallback(
			function ( event ) {
				var value = event.target.value;
				setDeliveryNote( value );

				if ( typeof setExtensionData === 'function' ) {
					setExtensionData( settings.namespace, settings.deliveryNoteFieldKey, value.trim() );
				}

				if ( value.trim().length > settings.deliveryNoteMaxLen ) {
					if ( validationDispatch.setValidationErrors ) {
						var noteErrorPayload = {};
						noteErrorPayload[ NOTE_ERROR_ID ] = {
							message: __(
								'Delivery note must not exceed 200 characters.',
								'woo-blocks-hpos-checkout-bridge'
							),
							hidden: false,
						};
						validationDispatch.setValidationErrors( noteErrorPayload );
					}
				} else if ( validationDispatch.clearValidationError ) {
					validationDispatch.clearValidationError( NOTE_ERROR_ID );
				}
			},
			[ setExtensionData, validationDispatch ]
		);

		var hasVatError = Boolean( validationErrors.vat && ! validationErrors.vat.hidden );
		var hasNoteError = Boolean( validationErrors.note && ! validationErrors.note.hidden );

		return el(
			'div',
			{ className: 'wp-block-codexa-checkout-b2b-fields wc-block-components-checkout-step' },
			el(
				'div',
				{ className: 'wc-block-components-checkout-step__heading' },
				el(
					'h2',
					{ className: 'wc-block-components-title wc-block-components-checkout-step__title' },
					__( 'B2B Tax & Delivery Details', 'woo-blocks-hpos-checkout-bridge' )
				)
			),
			el(
				'div',
				{ className: 'wc-block-components-checkout-step__container' },
				el(
					'div',
					{ className: 'wc-block-components-checkout-step__content' },
					el(
						'div',
						{
							className:
								'wc-block-components-text-input is-active' + ( hasVatError ? ' has-error' : '' ),
						},
						el( 'input', {
							id: 'codexa-vat-id',
							type: 'text',
							value: vatId,
							onChange: handleVatChange,
							placeholder: __( 'e.g. DE123456789', 'woo-blocks-hpos-checkout-bridge' ),
							'aria-invalid': hasVatError,
							autoComplete: 'off',
						} ),
						el(
							'label',
							{ htmlFor: 'codexa-vat-id' },
							__( 'VAT / Tax ID (optional)', 'woo-blocks-hpos-checkout-bridge' )
						),
						hasVatError
							? el(
									'div',
									{ className: 'wc-block-components-validation-error', role: 'alert' },
									el( 'p', null, validationErrors.vat.message )
							  )
							: null
					),
					el(
						'div',
						{
							className:
								'wc-block-components-text-input is-active' + ( hasNoteError ? ' has-error' : '' ),
							style: { marginTop: '16px' },
						},
						el( 'input', {
							id: 'codexa-delivery-note',
							type: 'text',
							maxLength: settings.deliveryNoteMaxLen,
							value: deliveryNote,
							onChange: handleNoteChange,
							placeholder: __(
								'Gate code, dock hours, or receiving contact',
								'woo-blocks-hpos-checkout-bridge'
							),
							'aria-invalid': hasNoteError,
						} ),
						el(
							'label',
							{ htmlFor: 'codexa-delivery-note' },
							__( 'Delivery Note (optional, max 200 chars)', 'woo-blocks-hpos-checkout-bridge' )
						),
						hasNoteError
							? el(
									'div',
									{ className: 'wc-block-components-validation-error', role: 'alert' },
									el( 'p', null, validationErrors.note.message )
							  )
							: null
					)
				)
			)
		);
	}

	registerCheckoutBlock( {
		metadata: metadata,
		component: B2BCheckoutFieldsBlock,
		force: true,
	} );
} )();
