(function (blocks, editor, components, element, i18n) {
    'use strict';
    const el = element.createElement;
    const { __ } = i18n;
    const { SelectControl, TextControl } = components;
    const names = {
        'contact-address': __('Alamat kantor', 'cleanique'),
        'contact-form': __('Formulir konsultasi WhatsApp', 'cleanique'),
        'package-info': __('Informasi paket kemitraan', 'cleanique'),
        'saas-offer': __('Harga dan uji coba aplikasi', 'cleanique'),
        'trial-reminder': __('Pengingat daftar uji coba Cleanique', 'cleanique'),
        'app-testimonials': __('Testimoni pengguna Cleanique yang diterbitkan', 'cleanique'),
    };
    Object.entries(names).forEach(([name, title]) => {
        blocks.registerBlockType('cleanique/' + name, {
            title,
            category: 'widgets',
            icon: 'admin-site-alt3',
            edit: () => el('p', editor.useBlockProps(), title),
            save: () => null,
        });
    });
    const destinations = {
        home: 'Beranda', about: 'Tentang Kami', saas: 'Aplikasi Laundry',
        solutions: 'Solusi Kami', paket: 'Paket Usaha Laundry', catalog: 'Kemitraan',
        factory: 'Pabrik Chemical', articles: 'Artikel', contact: 'Kontak',
        app: 'Masuk Aplikasi', register: 'Daftar Aplikasi', tracking: 'Cek Status Cucian',
        whatsapp: 'WhatsApp', partnership: 'WhatsApp Kemitraan', chemical: 'WhatsApp Chemical', proposal: 'Proposal Kemitraan',
    };
    blocks.registerBlockType('cleanique/site-link', {
        title: __('Tautan Cleanique', 'cleanique'),
        category: 'design',
        icon: 'admin-links',
        edit({ attributes, setAttributes, isSelected }) {
            return el('div', editor.useBlockProps(),
                el('span', { className: 'clq-link clq-link--' + attributes.variant }, attributes.label || __('Tautan Cleanique', 'cleanique')),
                isSelected && el(editor.InspectorControls, {}, el(components.PanelBody, { title: __('Tautan Cleanique', 'cleanique') },
                    el(TextControl, { label: __('Label', 'cleanique'), value: attributes.label, onChange: (label) => setAttributes({ label }) }),
                    el(SelectControl, {
                        label: __('Tujuan', 'cleanique'), value: attributes.destination,
                        options: Object.entries(destinations).map(([value, label]) => ({ value, label })),
                        onChange: (destination) => setAttributes({ destination }),
                    }),
                    el(SelectControl, {
                        label: __('Gaya', 'cleanique'), value: attributes.variant,
                        options: [{ value: 'primary', label: 'Utama' }, { value: 'outline', label: 'Garis tepi' }, { value: 'text', label: 'Teks' }],
                        onChange: (variant) => setAttributes({ variant }),
                    })
                ))
            );
        },
        save: () => null,
    });
})(window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n);
