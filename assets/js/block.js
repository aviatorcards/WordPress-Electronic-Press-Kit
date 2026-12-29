/**
 * Gutenberg block editor UI for the wp-epk/press-kit block.
 * Server-rendered — sidebar lets the user pick which kit to display.
 */
(function (blocks, element, components, data, serverSideRender, i18n) {
	var el = element.createElement;
	var __ = i18n.__;
	var useState = element.useState;
	var useEffect = element.useEffect;

	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;
	var PanelBody = components.PanelBody;
	var Spinner = components.Spinner;
	var ServerSideRender = serverSideRender;

	function EpkEdit(props) {
		var attrs = props.attributes;
		var setAttrs = props.setAttributes;
		var stateHook = useState({ kits: [], loading: true });
		var state = stateHook[0];
		var setState = stateHook[1];

		useEffect(function () {
			wp.apiFetch({ path: '/wp/v2/epk_artist?per_page=100&_fields=id,title&status=publish,draft,pending,private,future' })
				.then(function (kits) {
					setState({ kits: kits || [], loading: false });
				})
				.catch(function () { setState({ kits: [], loading: false }); });
		}, []);

		var options = [{ label: __('— Select a press kit —', 'wp-epk'), value: 0 }].concat(
			(state.kits || []).map(function (k) {
				return { label: (k.title && k.title.rendered) || ('#' + k.id), value: k.id };
			})
		);

		return el('div', { className: props.className },
			el(wp.blockEditor.InspectorControls, null,
				el(PanelBody, { title: __('Press Kit Settings', 'wp-epk'), initialOpen: true },
					state.loading
						? el(Spinner, null)
						: el(SelectControl, {
							label: __('Press Kit', 'wp-epk'),
							value: attrs.id,
							options: options,
							onChange: function (val) { setAttrs({ id: parseInt(val, 10) || 0 }); }
						}),
					el(TextControl, {
						label: __('Sections (comma list, or "all")', 'wp-epk'),
						help: __('e.g. bio,photos,contact', 'wp-epk'),
						value: attrs.sections || 'all',
						onChange: function (val) { setAttrs({ sections: val || 'all' }); }
					})
				)
			),
			attrs.id
				? el(ServerSideRender, { block: 'wp-epk/press-kit', attributes: attrs })
				: el('p', { className: 'epk-block-placeholder' },
					el('em', null, __('Select a press kit in the block sidebar to preview it here.', 'wp-epk'))
				)
		);
	}

	blocks.registerBlockType('wp-epk/press-kit', {
		title: __('Press Kit', 'wp-epk'),
		description: __('Embed an Electronic Press Kit by its post ID.', 'wp-epk'),
		category: 'widgets',
		icon: 'format-audio',
		supports: { html: false },
		attributes: {
			id: { type: 'number', default: 0 },
			sections: { type: 'string', default: 'all' }
		},
		edit: EpkEdit,
		save: function () { return null; } // server-rendered
	});

})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.data, window.wp.serverSideRender, window.wp.i18n);
