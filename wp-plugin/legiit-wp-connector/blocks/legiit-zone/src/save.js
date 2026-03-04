/**
 * Legiit Zone — Save (front-end) component.
 *
 * Renders semantic HTML wrapped in a <section> with data attributes.
 * The server can also re-render via parse_blocks, so the save output
 * serves as the canonical front-end markup.
 */

import { useBlockProps } from '@wordpress/block-editor';

export default function save( { attributes } ) {
	const { zoneId, zoneType, data } = attributes;

	const blockProps = useBlockProps.save( {
		className: `legiit-zone legiit-zone--${ zoneType }`,
		'data-legiit-zone': zoneId,
		'data-zone-type': zoneType,
	} );

	const renderContent = () => {
		switch ( zoneType ) {
			case 'hero_headline':
				return <h1>{ data.text || '' }</h1>;

			case 'hero_subheadline':
				return <p className="legiit-zone__subheadline">{ data.text || '' }</p>;

			case 'primary_cta':
				return (
					<a
						className="legiit-zone__cta-button"
						href={ data.buttonUrl || '#' }
					>
						{ data.buttonText || 'Click Here' }
					</a>
				);

			case 'trust_strip':
				return (
					<ul className="legiit-zone__trust-list">
						{ ( data.items || [] ).map( ( item, i ) => (
							<li key={ i }>{ item }</li>
						) ) }
					</ul>
				);

			case 'faq_block':
				return (
					<dl className="legiit-zone__faq">
						{ ( data.items || [] ).map( ( item, i ) => (
							<div key={ i } className="legiit-zone__faq-item">
								<dt>{ item.q }</dt>
								<dd>{ item.a }</dd>
							</div>
						) ) }
					</dl>
				);

			case 'testimonials_block':
				return (
					<div className="legiit-zone__testimonials">
						{ ( data.items || [] ).map( ( item, i ) => (
							<blockquote
								key={ i }
								className="legiit-zone__testimonial"
							>
								<p>{ item.quote }</p>
								<footer>
									<cite>
										{ item.name }
										{ item.role && (
											<span className="legiit-zone__role">
												{ ', ' + item.role }
											</span>
										) }
									</cite>
								</footer>
							</blockquote>
						) ) }
					</div>
				);

			case 'service_h1':
				return <h1>{ data.text || '' }</h1>;

			case 'service_intro':
				return <p className="legiit-zone__intro">{ data.text || '' }</p>;

			case 'service_steps':
				return (
					<ol className="legiit-zone__steps">
						{ ( data.items || [] ).map( ( item, i ) => (
							<li key={ i }>
								<strong>{ item.title }</strong>
								<p>{ item.description }</p>
							</li>
						) ) }
					</ol>
				);

			default:
				return null;
		}
	};

	return <section { ...blockProps }>{ renderContent() }</section>;
}
