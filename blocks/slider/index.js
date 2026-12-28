(function (wp) {
  'use strict';

  var registerBlockType = wp.blocks.registerBlockType;
  var el = wp.element.createElement;
  var useState = wp.element.useState;
  var useEffect = wp.element.useEffect;
  var InspectorControls = wp.blockEditor.InspectorControls;
  var useBlockProps = wp.blockEditor.useBlockProps;
  var PanelBody = wp.components.PanelBody;
  var SelectControl = wp.components.SelectControl;
  var TextControl = wp.components.TextControl;
  var apiFetch = wp.apiFetch;
  var __ = wp.i18n.__;

  registerBlockType('sliderevwp/slider', {
    edit: function (props) {
      var attributes = props.attributes;
      var setAttributes = props.setAttributes;
      var blockProps = useBlockProps();

      var slidersState = useState([]);
      var sliders = slidersState[0];
      var setSliders = slidersState[1];

      useEffect(function () {
        apiFetch({ path: '/sliderevwp/v1/sliders?status=publish' })
          .then(function (res) {
            if (res && Array.isArray(res.sliders)) {
              setSliders(res.sliders);
            }
          })
          .catch(function () {
            setSliders([]);
          });
      }, []);

      var options = [{ label: __('— Seleccionar Slider —', 'sliderevwp'), value: '' }].concat(
        sliders.map(function (slider) {
          return {
            label: slider.title + ' (' + slider.alias + ')',
            value: slider.alias,
          };
        })
      );

      return el(
        'div',
        blockProps,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Configuración de SlideRevWP', 'sliderevwp'), initialOpen: true },
            el(SelectControl, {
              label: __('Seleccionar Slider', 'sliderevwp'),
              value: attributes.alias,
              options: options,
              onChange: function (value) {
                setAttributes({ alias: value });
              },
            }),
            el(TextControl, {
              label: __('Alias manual', 'sliderevwp'),
              value: attributes.alias,
              help: __('También puedes escribir el alias directamente.', 'sliderevwp'),
              onChange: function (value) {
                setAttributes({ alias: value });
              },
            }),
            el(TextControl, {
              label: __('Offset / Margen superior', 'sliderevwp'),
              value: attributes.offset,
              placeholder: '0px',
              onChange: function (value) {
                setAttributes({ offset: value });
              },
            })
          )
        ),
        el(
          'div',
          {
            style: {
              padding: '28px 24px',
              background: 'linear-gradient(135deg, #0f172a 0%, #1e293b 100%)',
              color: '#f8fafc',
              borderRadius: '10px',
              border: '1px solid #334155',
              textAlign: 'center',
            },
          },
          el('strong', { style: { display: 'block', fontSize: '16px', marginBottom: '6px' } }, 'SlideRevWP'),
          attributes.alias
            ? el(
                'code',
                { style: { background: '#0b1120', color: '#38bdf8', padding: '4px 10px', borderRadius: '6px' } },
                '[sliderevwp alias="' + attributes.alias + '"]'
              )
            : el(
                'span',
                { style: { color: '#94a3b8', fontSize: '13px' } },
                __('Selecciona un slider en el panel lateral derecho.', 'sliderevwp')
              )
        )
      );
    },
    save: function () {
      // Renderizado dinámico en servidor vía PHP (`render_callback`).
      return null;
    },
  });
})(window.wp);
