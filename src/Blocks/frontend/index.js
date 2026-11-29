/** @jsxRuntime classic */
/** @jsx createElement */
import { createElement, useEffect, useState, useCallback } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { useDispatch, useSelect } from '@wordpress/data';
import { registerCheckoutBlock } from '@woocommerce/blocks-checkout';
import { getSetting } from '@woocommerce/settings';
import metadata from './block.json';

const settings = getSetting( 'codexa-checkout-bridge_data', {
	namespace: 'codexa-checkout-bridge',
	vatFieldKey: 'codexa_vat_id',
	deliveryNoteFieldKey: 'codexa_delivery_note',
	vatRegexSource: '^[A-Z]{2}[A-Z0-9]{6,14}$',
	deliveryNoteMaxLen: 200,
} );

const VAT_REGEX = new RegExp( settings.vatRegexSource, 'i' );
const VAT_ERROR_ID = 'codexa_vat_id_invalid';
const NOTE_ERROR_ID = 'codexa_delivery_note_too_long';

const B2BCheckoutFieldsBlock = ( { checkoutExtensionData } ) => {
	const [ vatId, setVatId ] = useState( '' );
	const [ deliveryNote, setDeliveryNote ] = useState( '' );

	const { setExtensionData } = checkoutExtensionData || {};
	const validationDispatch = useDispatch( 'wc/store/validation' ) || {};

	const validationErrors = useSelect(
		( select ) => {
			const store = select( 'wc/store/validation' );
			if ( ! store || ! store.getValidationError ) {
				return { vat: null, note: null };
			}
			return {
				vat: store.getValidationError( VAT_ERROR_ID ),
				note: store.getValidationError( NOTE_ERROR_ID ),
			};
		},
		[]
	);

	useEffect( () => {
		if ( typeof setExtensionData === 'function' ) {
			setExtensionData( settings.namespace, settings.vatFieldKey, '' );
			setExtensionData( settings.namespace, settings.deliveryNoteFieldKey, '' );
		}
	}, [ setExtensionData ] );

	const handleVatChange = useCallback(
		( event ) => {
			const rawValue = event.target.value;
			const normalized = rawValue.trim().toUpperCase();
			setVatId( rawValue );

			if ( typeof setExtensionData === 'function' ) {
				setExtensionData( settings.namespace, settings.vatFieldKey, normalized );
			}

			if ( normalized !== '' && ! VAT_REGEX.test( normalized ) ) {
				if ( validationDispatch.setValidationErrors ) {
					validationDispatch.setValidationErrors( {
						[ VAT_ERROR_ID ]: {
							message: __(
								'Please enter a valid VAT / Tax ID (e.g. DE123456789).',
								'woo-blocks-hpos-checkout-bridge'
							),
							hidden: true,
						},
					} );
				}
			} else if ( validationDispatch.clearValidationError ) {
				validationDispatch.clearValidationError( VAT_ERROR_ID );
			}
		},
		[ setExtensionData, validationDispatch ]
	);

	const handleNoteChange = useCallback(
		( event ) => {
			const value = event.target.value;
			setDeliveryNote( value );

			if ( typeof setExtensionData === 'function' ) {
				setExtensionData( settings.namespace, settings.deliveryNoteFieldKey, value.trim() );
			}

			if ( value.trim().length > settings.deliveryNoteMaxLen ) {
				if ( validationDispatch.setValidationErrors ) {
					validationDispatch.setValidationErrors( {
						[ NOTE_ERROR_ID ]: {
							message: __(
								'Delivery note must not exceed 200 characters.',
								'woo-blocks-hpos-checkout-bridge'
							),
							hidden: false,
						},
					} );
				}
			} else if ( validationDispatch.clearValidationError ) {
				validationDispatch.clearValidationError( NOTE_ERROR_ID );
			}
		},
		[ setExtensionData, validationDispatch ]
	);

	return (
		<div className="wp-block-codexa-checkout-b2b-fields wc-block-components-checkout-step">
			<div className="wc-block-components-checkout-step__heading">
				<h2 className="wc-block-components-title wc-block-components-checkout-step__title">
					{ __( 'B2B Tax & Delivery Details', 'woo-blocks-hpos-checkout-bridge' ) }
				</h2>
			</div>
			<div className="wc-block-components-checkout-step__container">
				<div className="wc-block-components-checkout-step__content">
					<div
						className={ `wc-block-components-text-input is-active${
							validationErrors.vat && ! validationErrors.vat.hidden ? ' has-error' : ''
						}` }
					>
						<input
							id="codexa-vat-id"
							type="text"
							value={ vatId }
							onChange={ handleVatChange }
							placeholder={ __( 'e.g. DE123456789', 'woo-blocks-hpos-checkout-bridge' ) }
							aria-invalid={ Boolean( validationErrors.vat && ! validationErrors.vat.hidden ) }
							autoComplete="off"
						/>
						<label htmlFor="codexa-vat-id">
							{ __( 'VAT / Tax ID (optional)', 'woo-blocks-hpos-checkout-bridge' ) }
						</label>
						{ validationErrors.vat && ! validationErrors.vat.hidden && (
							<div className="wc-block-components-validation-error" role="alert">
								<p>{ validationErrors.vat.message }</p>
							</div>
						) }
					</div>

					<div
						className={ `wc-block-components-text-input is-active${
							validationErrors.note && ! validationErrors.note.hidden ? ' has-error' : ''
						}` }
						style={ { marginTop: '16px' } }
					>
						<input
							id="codexa-delivery-note"
							type="text"
							maxLength={ settings.deliveryNoteMaxLen }
							value={ deliveryNote }
							onChange={ handleNoteChange }
							placeholder={ __(
								'Gate code, dock hours, or receiving contact',
								'woo-blocks-hpos-checkout-bridge'
							) }
							aria-invalid={ Boolean( validationErrors.note && ! validationErrors.note.hidden ) }
						/>
						<label htmlFor="codexa-delivery-note">
							{ __( 'Delivery Note (optional, max 200 chars)', 'woo-blocks-hpos-checkout-bridge' ) }
						</label>
						{ validationErrors.note && ! validationErrors.note.hidden && (
							<div className="wc-block-components-validation-error" role="alert">
								<p>{ validationErrors.note.message }</p>
							</div>
						) }
					</div>
				</div>
			</div>
		</div>
	);
};

registerCheckoutBlock( {
	metadata,
	component: B2BCheckoutFieldsBlock,
	force: true,
} );
