(function (blocks, editor, components, element, i18n) {
    'use strict';
    const el = element.createElement;
    const { InnerBlocks, InspectorControls, MediaUpload, MediaUploadCheck, RichText, useBlockProps } = editor;
    const { Button, PanelBody, TextControl } = components;
    const { __ } = i18n;
    const urls = window.cleaniqueLandingAssets || {};

    function assetUrl(url) {
        return (url || '').replace(/^@theme\//, urls.theme || '').replace(/^@site\//, urls.home || '');
    }

    blocks.registerBlockType('cleanique/landing-element', {
        edit({ attributes, setAttributes, isSelected }) {
            const { kind, tag, markup, text, label, offer } = attributes;
            const props = useBlockProps({ className: 'cq-editor-' + kind });
            const setMarkup = (name, value) => setAttributes({ markup: { ...markup, [name]: value } });
            if (kind === 'container') {
                return el('div', props,
                    label && el('div', { className: 'cq-editor-section-label' }, label),
                    el(InnerBlocks, { renderAppender: label ? InnerBlocks.ButtonBlockAppender : false })
                );
            }
            if (kind === 'decor') {
                return el('div', props, __('Ikon dekoratif', 'cleanique'));
            }
            if (kind === 'image') {
                return el('div', props,
                    el('img', { src: assetUrl(markup.src), alt: markup.alt || '' }),
                    isSelected && el(MediaUploadCheck, {},
                        el(MediaUpload, {
                            allowedTypes: ['image'],
                            onSelect: ({ url, width, height, alt }) => setAttributes({
                                markup: { ...markup, src: url, width: String(width || ''), height: String(height || ''), alt: alt || '' }
                            }),
                            render: ({ open }) => el(Button, { variant: 'secondary', onClick: open }, __('Ganti gambar', 'cleanique'))
                        })
                    ),
                    el(InspectorControls, {}, el(PanelBody, { title: __('Gambar', 'cleanique') },
                        el(TextControl, { label: __('Teks alternatif', 'cleanique'), value: markup.alt || '', onChange: (value) => setMarkup('alt', value) })
                    ))
                );
            }
            const controls = tag === 'a' && el(InspectorControls, {},
                el(PanelBody, { title: __('Tautan', 'cleanique') },
                    el(TextControl, { type: 'text', label: __('URL', 'cleanique'), value: markup.href || '', onChange: (value) => setMarkup('href', value) })
                )
            );
            return el('div', props, controls,
                el(RichText, {
                    tagName: /^h[1-6]$/.test(tag) ? tag : 'div',
                    value: text,
                    onChange: (value) => setAttributes({ text: value }),
                    placeholder: __('Tambahkan teks', 'cleanique'),
                    allowedFormats: ['core/bold', 'core/italic', 'core/link', 'core/code', 'core/strikethrough'],
                    withoutInteractiveFormatting: tag === 'a' || tag === 'summary',
                }),
                offer && isSelected && el('small', {}, __('Angka paket dan masa uji coba mengikuti pengaturan aplikasi.', 'cleanique'))
            );
        },
        save({ attributes }) {
            return attributes.kind === 'container' ? el(InnerBlocks.Content) : null;
        },
        __experimentalLabel(attributes) {
            if (attributes.label) return attributes.label;
            if (attributes.kind === 'image') return attributes.markup.alt || __('Gambar', 'cleanique');
            if (attributes.tag === 'a') return __('Tautan', 'cleanique');
            if (/^h[1-6]$/.test(attributes.tag)) return __('Judul', 'cleanique');
            return undefined;
        },
    });
})(window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n);
