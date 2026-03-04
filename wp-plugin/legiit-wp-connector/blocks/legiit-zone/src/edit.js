/**
 * Legiit Zone — Editor component.
 */

import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	TextareaControl,
	Button,
} from '@wordpress/components';
import { useEffect } from '@wordpress/element';

const ZONE_TYPES = [
	{ label: 'Hero Headline', value: 'hero_headline' },
	{ label: 'Hero Subheadline', value: 'hero_subheadline' },
	{ label: 'Primary CTA', value: 'primary_cta' },
	{ label: 'Trust Strip', value: 'trust_strip' },
	{ label: 'FAQ Block', value: 'faq_block' },
	{ label: 'Testimonials Block', value: 'testimonials_block' },
	{ label: 'Service H1', value: 'service_h1' },
	{ label: 'Service Intro', value: 'service_intro' },
	{ label: 'Service Steps', value: 'service_steps' },
];

function generateUUID() {
	return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(
		/[xy]/g,
		function ( c ) {
			const r = ( Math.random() * 16 ) | 0;
			const v = c === 'x' ? r : ( r & 0x3 ) | 0x8;
			return v.toString( 16 );
		}
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const { zoneId, zoneType, data } = attributes;
	const blockProps = useBlockProps( {
		className: `legiit-zone legiit-zone--${ zoneType }`,
	} );

	// Auto-generate zoneId if empty.
	useEffect( () => {
		if ( ! zoneId ) {
			setAttributes( { zoneId: generateUUID() } );
		}
	}, [ zoneId, setAttributes ] );

	const updateData = ( key, value ) => {
		setAttributes( { data: { ...data, [ key ]: value } } );
	};

	const updateDataItem = ( key, index, field, value ) => {
		const items = [ ...( data[ key ] || [] ) ];
		items[ index ] = { ...items[ index ], [ field ]: value };
		setAttributes( { data: { ...data, [ key ]: items } } );
	};

	const addDataItem = ( key, template ) => {
		const items = [ ...( data[ key ] || [] ) ];
		items.push( template );
		setAttributes( { data: { ...data, [ key ]: items } } );
	};

	const removeDataItem = ( key, index ) => {
		const items = [ ...( data[ key ] || [] ) ];
		items.splice( index, 1 );
		setAttributes( { data: { ...data, [ key ]: items } } );
	};

	const copyToClipboard = ( text ) => {
		navigator.clipboard.writeText( text );
	};

	const renderEditor = () => {
		switch ( zoneType ) {
			case 'hero_headline':
			case 'service_h1':
				return (
					<TextControl
						label={ __( 'Text', 'legiit-wp-connector' ) }
						value={ data.text || '' }
						onChange={ ( v ) => updateData( 'text', v ) }
					/>
				);

			case 'hero_subheadline':
			case 'service_intro':
				return (
					<TextareaControl
						label={ __( 'Text', 'legiit-wp-connector' ) }
						value={ data.text || '' }
						onChange={ ( v ) => updateData( 'text', v ) }
					/>
				);

			case 'primary_cta':
				return (
					<>
						<TextControl
							label={ __( 'Button Text', 'legiit-wp-connector' ) }
							value={ data.buttonText || '' }
							onChange={ ( v ) =>
								updateData( 'buttonText', v )
							}
						/>
						<TextControl
							label={ __( 'Button URL', 'legiit-wp-connector' ) }
							value={ data.buttonUrl || '' }
							onChange={ ( v ) =>
								updateData( 'buttonUrl', v )
							}
							type="url"
						/>
					</>
				);

			case 'trust_strip':
				return (
					<>
						{ ( data.items || [] ).map( ( item, i ) => (
							<div key={ i } className="legiit-zone__list-item">
								<TextControl
									label={ `Item ${ i + 1 }` }
									value={ item || '' }
									onChange={ ( v ) => {
										const items = [
											...( data.items || [] ),
										];
										items[ i ] = v;
										setAttributes( {
											data: { ...data, items },
										} );
									} }
								/>
								<Button
									isDestructive
									variant="tertiary"
									onClick={ () =>
										removeDataItem( 'items', i )
									}
								>
									{ __( 'Remove', 'legiit-wp-connector' ) }
								</Button>
							</div>
						) ) }
						{ ( data.items || [] ).length < 5 && (
							<Button
								variant="secondary"
								onClick={ () => addDataItem( 'items', '' ) }
							>
								{ __( 'Add Item', 'legiit-wp-connector' ) }
							</Button>
						) }
					</>
				);

			case 'faq_block':
				return (
					<>
						{ ( data.items || [] ).map( ( item, i ) => (
							<div key={ i } className="legiit-zone__list-item">
								<TextControl
									label={ `Q${ i + 1 }` }
									value={ item.q || '' }
									onChange={ ( v ) =>
										updateDataItem(
											'items',
											i,
											'q',
											v
										)
									}
								/>
								<TextareaControl
									label={ `A${ i + 1 }` }
									value={ item.a || '' }
									onChange={ ( v ) =>
										updateDataItem(
											'items',
											i,
											'a',
											v
										)
									}
								/>
								<Button
									isDestructive
									variant="tertiary"
									onClick={ () =>
										removeDataItem( 'items', i )
									}
								>
									{ __( 'Remove', 'legiit-wp-connector' ) }
								</Button>
							</div>
						) ) }
						{ ( data.items || [] ).length < 10 && (
							<Button
								variant="secondary"
								onClick={ () =>
									addDataItem( 'items', {
										q: '',
										a: '',
									} )
								}
							>
								{ __( 'Add FAQ', 'legiit-wp-connector' ) }
							</Button>
						) }
					</>
				);

			case 'testimonials_block':
				return (
					<>
						{ ( data.items || [] ).map( ( item, i ) => (
							<div key={ i } className="legiit-zone__list-item">
								<TextControl
									label={ `Name ${ i + 1 }` }
									value={ item.name || '' }
									onChange={ ( v ) =>
										updateDataItem(
											'items',
											i,
											'name',
											v
										)
									}
								/>
								<TextControl
									label={ `Role` }
									value={ item.role || '' }
									onChange={ ( v ) =>
										updateDataItem(
											'items',
											i,
											'role',
											v
										)
									}
								/>
								<TextareaControl
									label={ `Quote` }
									value={ item.quote || '' }
									onChange={ ( v ) =>
										updateDataItem(
											'items',
											i,
											'quote',
											v
										)
									}
								/>
								<Button
									isDestructive
									variant="tertiary"
									onClick={ () =>
										removeDataItem( 'items', i )
									}
								>
									{ __( 'Remove', 'legiit-wp-connector' ) }
								</Button>
							</div>
						) ) }
						{ ( data.items || [] ).length < 8 && (
							<Button
								variant="secondary"
								onClick={ () =>
									addDataItem( 'items', {
										name: '',
										role: '',
										quote: '',
									} )
								}
							>
								{ __(
									'Add Testimonial',
									'legiit-wp-connector'
								) }
							</Button>
						) }
					</>
				);

			case 'service_steps':
				return (
					<>
						{ ( data.items || [] ).map( ( item, i ) => (
							<div key={ i } className="legiit-zone__list-item">
								<TextControl
									label={ `Step ${ i + 1 } Title` }
									value={ item.title || '' }
									onChange={ ( v ) =>
										updateDataItem(
											'items',
											i,
											'title',
											v
										)
									}
								/>
								<TextareaControl
									label={ `Description` }
									value={ item.description || '' }
									onChange={ ( v ) =>
										updateDataItem(
											'items',
											i,
											'description',
											v
										)
									}
								/>
								<Button
									isDestructive
									variant="tertiary"
									onClick={ () =>
										removeDataItem( 'items', i )
									}
								>
									{ __( 'Remove', 'legiit-wp-connector' ) }
								</Button>
							</div>
						) ) }
						{ ( data.items || [] ).length < 8 && (
							<Button
								variant="secondary"
								onClick={ () =>
									addDataItem( 'items', {
										title: '',
										description: '',
									} )
								}
							>
								{ __(
									'Add Step',
									'legiit-wp-connector'
								) }
							</Button>
						) }
					</>
				);

			default:
				return (
					<p>
						{ __(
							'Select a zone type.',
							'legiit-wp-connector'
						) }
					</p>
				);
		}
	};

	const label =
		ZONE_TYPES.find( ( t ) => t.value === zoneType )?.label || zoneType;

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Zone Settings', 'legiit-wp-connector' ) }
				>
					<SelectControl
						label={ __( 'Zone Type', 'legiit-wp-connector' ) }
						value={ zoneType }
						options={ ZONE_TYPES }
						onChange={ ( v ) =>
							setAttributes( { zoneType: v, data: {} } )
						}
					/>
					<div style={ { marginBottom: '16px' } }>
						<strong>
							{ __( 'Zone ID', 'legiit-wp-connector' ) }
						</strong>
						<div
							style={ {
								display: 'flex',
								gap: '4px',
								marginTop: '4px',
							} }
						>
							<code
								style={ {
									flex: 1,
									fontSize: '11px',
									padding: '4px',
									wordBreak: 'break-all',
								} }
							>
								{ zoneId }
							</code>
							<Button
								variant="secondary"
								size="small"
								onClick={ () => copyToClipboard( zoneId ) }
							>
								{ __( 'Copy', 'legiit-wp-connector' ) }
							</Button>
							<Button
								variant="tertiary"
								size="small"
								onClick={ () =>
									setAttributes( {
										zoneId: generateUUID(),
									} )
								}
							>
								{ __( 'New', 'legiit-wp-connector' ) }
							</Button>
						</div>
					</div>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<div className="legiit-zone__header">
					<span className="legiit-zone__badge">Legiit Zone</span>
					<span className="legiit-zone__type">{ label }</span>
				</div>
				<div className="legiit-zone__body">{ renderEditor() }</div>
			</div>
		</>
	);
}
