(function () {
    'use strict';
    document.querySelectorAll('[data-cleanique-whatsapp]').forEach((form) => {
        const destination = new URL(form.dataset.cleaniqueWhatsapp);
        form.hidden = false;
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const fields = new FormData(form);
            destination.searchParams.set('text', [
                'Halo Tim Cleanique, saya ingin berkonsultasi.',
                'Nama: ' + fields.get('name'),
                'Topik: ' + fields.get('topic'),
                'Kebutuhan: ' + fields.get('message'),
            ].join('\n'));
            window.location.assign(destination.href);
        });
    });
})();
