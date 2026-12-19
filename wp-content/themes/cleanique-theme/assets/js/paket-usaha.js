/**
 * Paket Usaha Laundry — Interactive Equipment Category Switcher
 */
(function () {
  'use strict';

  var switchers = document.querySelectorAll('[data-evo-switcher]');
  switchers.forEach(function (root) {
    var tabs = Array.from(root.querySelectorAll('[data-evo-tab]'));
    var panels = Array.from(root.querySelectorAll('[data-evo-panel]'));
    if (!tabs.length || !panels.length) return;

    function activate(id, focusTab) {
      tabs.forEach(function (tab) {
        var active = tab.getAttribute('data-evo-tab') === id;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
        tab.setAttribute('tabindex', active ? '0' : '-1');
        if (active && focusTab) tab.focus();
      });

      panels.forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-evo-panel') !== id;
      });
    }

    tabs.forEach(function (tab, index) {
      tab.addEventListener('click', function () {
        activate(tab.getAttribute('data-evo-tab'), false);
      });

      tab.addEventListener('keydown', function (event) {
        var next = -1;
        if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
          next = (index + 1) % tabs.length;
        } else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
          next = (index - 1 + tabs.length) % tabs.length;
        }
        if (next === -1) return;
        event.preventDefault();
        activate(tabs[next].getAttribute('data-evo-tab'), true);
      });
    });

    var initial = tabs.find(function (t) { return t.getAttribute('aria-selected') === 'true'; }) || tabs[0];
    activate(initial.getAttribute('data-evo-tab'), false);
  });

  var mitraGroups = document.querySelectorAll('[data-mitra-filter-group]');
  mitraGroups.forEach(function (group) {
    var buttons = Array.from(group.querySelectorAll('[data-mitra-filter]'));
    var cards = Array.from(group.querySelectorAll('[data-mitra-city]'));
    if (!buttons.length || !cards.length) return;

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var filter = btn.getAttribute('data-mitra-filter') || 'all';
        buttons.forEach(function (b) {
          var active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        cards.forEach(function (card) {
          var city = card.getAttribute('data-mitra-city') || '';
          card.hidden = filter !== 'all' && city !== filter;
        });
      });
    });
  });
})();
