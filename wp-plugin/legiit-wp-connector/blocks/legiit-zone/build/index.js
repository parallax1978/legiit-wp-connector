/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "@wordpress/block-editor":
/***/ ((module) => { module.exports = window["wp"]["blockEditor"]; }),

/***/ "@wordpress/blocks":
/***/ ((module) => { module.exports = window["wp"]["blocks"]; }),

/***/ "@wordpress/components":
/***/ ((module) => { module.exports = window["wp"]["components"]; }),

/***/ "@wordpress/element":
/***/ ((module) => { module.exports = window["wp"]["element"]; }),

/***/ "@wordpress/i18n":
/***/ ((module) => { module.exports = window["wp"]["i18n"]; }),

/***/ "react":
/***/ ((module) => { module.exports = window["React"]; }),

/***/ "react/jsx-runtime":
/***/ ((module) => { module.exports = window["ReactJSXRuntime"]; })

/******/ 	});
/******/ 	var __webpack_module_cache__ = {};
/******/ 	function __webpack_require__(moduleId) {
/******/ 		var cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) return cachedModule.exports;
/******/ 		var module = __webpack_module_cache__[moduleId] = { exports: {} };
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 		return module.exports;
/******/ 	}
/******/ (() => {

const { registerBlockType } = __webpack_require__("@wordpress/blocks");
const { useBlockProps, InspectorControls } = __webpack_require__("@wordpress/block-editor");
const { PanelBody, SelectControl, TextControl, TextareaControl, Button } = __webpack_require__("@wordpress/components");
const { useEffect } = __webpack_require__("@wordpress/element");
const { __ } = __webpack_require__("@wordpress/i18n");
const { jsx, jsxs, Fragment } = __webpack_require__("react/jsx-runtime");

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
	return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
		const r = (Math.random() * 16) | 0;
		const v = c === 'x' ? r : (r & 0x3) | 0x8;
		return v.toString(16);
	});
}

function Edit({ attributes, setAttributes }) {
	const { zoneId, zoneType, data } = attributes;
	const blockProps = useBlockProps({
		className: `legiit-zone legiit-zone--${zoneType}`,
	});

	useEffect(() => {
		if (!zoneId) {
			setAttributes({ zoneId: generateUUID() });
		}
	}, [zoneId, setAttributes]);

	const updateData = (key, value) => {
		setAttributes({ data: { ...data, [key]: value } });
	};

	const updateDataItem = (key, index, field, value) => {
		const items = [...(data[key] || [])];
		items[index] = { ...items[index], [field]: value };
		setAttributes({ data: { ...data, [key]: items } });
	};

	const addDataItem = (key, template) => {
		const items = [...(data[key] || [])];
		items.push(template);
		setAttributes({ data: { ...data, [key]: items } });
	};

	const removeDataItem = (key, index) => {
		const items = [...(data[key] || [])];
		items.splice(index, 1);
		setAttributes({ data: { ...data, [key]: items } });
	};

	const copyToClipboard = (text) => {
		navigator.clipboard.writeText(text);
	};

	const renderEditor = () => {
		switch (zoneType) {
			case 'hero_headline':
			case 'service_h1':
				return jsx(TextControl, {
					label: __('Text', 'legiit-wp-connector'),
					value: data.text || '',
					onChange: (v) => updateData('text', v),
				});

			case 'hero_subheadline':
			case 'service_intro':
				return jsx(TextareaControl, {
					label: __('Text', 'legiit-wp-connector'),
					value: data.text || '',
					onChange: (v) => updateData('text', v),
				});

			case 'primary_cta':
				return jsxs(Fragment, { children: [
					jsx(TextControl, {
						label: __('Button Text', 'legiit-wp-connector'),
						value: data.buttonText || '',
						onChange: (v) => updateData('buttonText', v),
					}),
					jsx(TextControl, {
						label: __('Button URL', 'legiit-wp-connector'),
						value: data.buttonUrl || '',
						onChange: (v) => updateData('buttonUrl', v),
						type: 'url',
					}),
				]});

			case 'trust_strip':
				return jsxs(Fragment, { children: [
					...(data.items || []).map((item, i) =>
						jsxs("div", { className: "legiit-zone__list-item", children: [
							jsx(TextControl, {
								label: `Item ${i + 1}`,
								value: item || '',
								onChange: (v) => {
									const items = [...(data.items || [])];
									items[i] = v;
									setAttributes({ data: { ...data, items } });
								},
							}),
							jsx(Button, {
								isDestructive: true,
								variant: "tertiary",
								onClick: () => removeDataItem('items', i),
								children: __('Remove', 'legiit-wp-connector'),
							}),
						]}, i)
					),
					(data.items || []).length < 5 && jsx(Button, {
						variant: "secondary",
						onClick: () => addDataItem('items', ''),
						children: __('Add Item', 'legiit-wp-connector'),
					}),
				]});

			case 'faq_block':
				return jsxs(Fragment, { children: [
					...(data.items || []).map((item, i) =>
						jsxs("div", { className: "legiit-zone__list-item", children: [
							jsx(TextControl, {
								label: `Q${i + 1}`,
								value: item.q || '',
								onChange: (v) => updateDataItem('items', i, 'q', v),
							}),
							jsx(TextareaControl, {
								label: `A${i + 1}`,
								value: item.a || '',
								onChange: (v) => updateDataItem('items', i, 'a', v),
							}),
							jsx(Button, {
								isDestructive: true,
								variant: "tertiary",
								onClick: () => removeDataItem('items', i),
								children: __('Remove', 'legiit-wp-connector'),
							}),
						]}, i)
					),
					(data.items || []).length < 10 && jsx(Button, {
						variant: "secondary",
						onClick: () => addDataItem('items', { q: '', a: '' }),
						children: __('Add FAQ', 'legiit-wp-connector'),
					}),
				]});

			case 'testimonials_block':
				return jsxs(Fragment, { children: [
					...(data.items || []).map((item, i) =>
						jsxs("div", { className: "legiit-zone__list-item", children: [
							jsx(TextControl, {
								label: `Name ${i + 1}`,
								value: item.name || '',
								onChange: (v) => updateDataItem('items', i, 'name', v),
							}),
							jsx(TextControl, {
								label: 'Role',
								value: item.role || '',
								onChange: (v) => updateDataItem('items', i, 'role', v),
							}),
							jsx(TextareaControl, {
								label: 'Quote',
								value: item.quote || '',
								onChange: (v) => updateDataItem('items', i, 'quote', v),
							}),
							jsx(Button, {
								isDestructive: true,
								variant: "tertiary",
								onClick: () => removeDataItem('items', i),
								children: __('Remove', 'legiit-wp-connector'),
							}),
						]}, i)
					),
					(data.items || []).length < 8 && jsx(Button, {
						variant: "secondary",
						onClick: () => addDataItem('items', { name: '', role: '', quote: '' }),
						children: __('Add Testimonial', 'legiit-wp-connector'),
					}),
				]});

			case 'service_steps':
				return jsxs(Fragment, { children: [
					...(data.items || []).map((item, i) =>
						jsxs("div", { className: "legiit-zone__list-item", children: [
							jsx(TextControl, {
								label: `Step ${i + 1} Title`,
								value: item.title || '',
								onChange: (v) => updateDataItem('items', i, 'title', v),
							}),
							jsx(TextareaControl, {
								label: 'Description',
								value: item.description || '',
								onChange: (v) => updateDataItem('items', i, 'description', v),
							}),
							jsx(Button, {
								isDestructive: true,
								variant: "tertiary",
								onClick: () => removeDataItem('items', i),
								children: __('Remove', 'legiit-wp-connector'),
							}),
						]}, i)
					),
					(data.items || []).length < 8 && jsx(Button, {
						variant: "secondary",
						onClick: () => addDataItem('items', { title: '', description: '' }),
						children: __('Add Step', 'legiit-wp-connector'),
					}),
				]});

			default:
				return jsx("p", { children: __('Select a zone type.', 'legiit-wp-connector') });
		}
	};

	const label = ZONE_TYPES.find((t) => t.value === zoneType)?.label || zoneType;

	return jsxs(Fragment, { children: [
		jsx(InspectorControls, { children:
			jsx(PanelBody, { title: __('Zone Settings', 'legiit-wp-connector'), children: jsxs(Fragment, { children: [
				jsx(SelectControl, {
					label: __('Zone Type', 'legiit-wp-connector'),
					value: zoneType,
					options: ZONE_TYPES,
					onChange: (v) => setAttributes({ zoneType: v, data: {} }),
				}),
				jsxs("div", { style: { marginBottom: '16px' }, children: [
					jsx("strong", { children: __('Zone ID', 'legiit-wp-connector') }),
					jsxs("div", { style: { display: 'flex', gap: '4px', marginTop: '4px' }, children: [
						jsx("code", { style: { flex: 1, fontSize: '11px', padding: '4px', wordBreak: 'break-all' }, children: zoneId }),
						jsx(Button, { variant: "secondary", size: "small", onClick: () => copyToClipboard(zoneId), children: __('Copy', 'legiit-wp-connector') }),
						jsx(Button, { variant: "tertiary", size: "small", onClick: () => setAttributes({ zoneId: generateUUID() }), children: __('New', 'legiit-wp-connector') }),
					]}),
				]}),
			]})}),
		}),
		jsxs("div", { ...blockProps, children: [
			jsxs("div", { className: "legiit-zone__header", children: [
				jsx("span", { className: "legiit-zone__badge", children: "Legiit Zone" }),
				jsx("span", { className: "legiit-zone__type", children: label }),
			]}),
			jsx("div", { className: "legiit-zone__body", children: renderEditor() }),
		]}),
	]});
}

function save({ attributes }) {
	const { zoneId, zoneType, data } = attributes;
	const blockProps = useBlockProps.save({
		className: `legiit-zone legiit-zone--${zoneType}`,
		'data-legiit-zone': zoneId,
		'data-zone-type': zoneType,
	});

	const renderContent = () => {
		switch (zoneType) {
			case 'hero_headline':
				return jsx("h1", { children: data.text || '' });
			case 'hero_subheadline':
				return jsx("p", { className: "legiit-zone__subheadline", children: data.text || '' });
			case 'primary_cta':
				return jsx("a", { className: "legiit-zone__cta-button", href: data.buttonUrl || '#', children: data.buttonText || 'Click Here' });
			case 'trust_strip':
				return jsx("ul", { className: "legiit-zone__trust-list", children: (data.items || []).map((item, i) => jsx("li", { children: item }, i)) });
			case 'faq_block':
				return jsx("dl", { className: "legiit-zone__faq", children: (data.items || []).map((item, i) =>
					jsxs("div", { className: "legiit-zone__faq-item", children: [
						jsx("dt", { children: item.q }),
						jsx("dd", { children: item.a }),
					]}, i)
				)});
			case 'testimonials_block':
				return jsx("div", { className: "legiit-zone__testimonials", children: (data.items || []).map((item, i) =>
					jsxs("blockquote", { className: "legiit-zone__testimonial", children: [
						jsx("p", { children: item.quote }),
						jsx("footer", { children: jsxs("cite", { children: [
							item.name,
							item.role && jsx("span", { className: "legiit-zone__role", children: ', ' + item.role }),
						]})}),
					]}, i)
				)});
			case 'service_h1':
				return jsx("h1", { children: data.text || '' });
			case 'service_intro':
				return jsx("p", { className: "legiit-zone__intro", children: data.text || '' });
			case 'service_steps':
				return jsx("ol", { className: "legiit-zone__steps", children: (data.items || []).map((item, i) =>
					jsxs("li", { children: [
						jsx("strong", { children: item.title }),
						jsx("p", { children: item.description }),
					]}, i)
				)});
			default:
				return null;
		}
	};

	return jsx("section", { ...blockProps, children: renderContent() });
}

const metadata = {
	name: "legiit/zone",
	title: "Legiit Safe Edit Zone",
	category: "design",
	icon: "shield",
	description: "A safe-edit zone that can be remotely updated by Legiit Dashboard.",
	attributes: {
		zoneId: { type: "string", default: "" },
		zoneType: { type: "string", default: "hero_headline" },
		data: { type: "object", default: {} },
		lastUpdated: { type: "number", default: 0 },
		lastUpdatedBy: { type: "string", default: "" },
	},
	supports: { html: false, anchor: false, reusable: false },
};

registerBlockType(metadata.name, {
	...metadata,
	edit: Edit,
	save: save,
});

/******/ })();
/******/ })();
