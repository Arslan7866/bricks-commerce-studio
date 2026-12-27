// Preview helpers. ?drawer=open seeds two configurations and opens the quote drawer.
(function () {
  'use strict';
  const params = new URLSearchParams(location.search);
  if (params.get('drawer') !== 'open') return;

  const P = window.BCSPricing;
  const catalog = window.BCS_PREVIEW_CATALOG;
  const presets = window.BCS_PREVIEW_PRESETS;
  const items = [
    { productId: 0, quote: P.quote(catalog, P.normalise(catalog, presets[1].options, 12), 0) },
    { productId: 0, quote: P.quote(catalog, P.normalise(catalog, presets[2].options, 4), 0) },
  ];
  sessionStorage.setItem('bcs_quote_items', JSON.stringify(items));

  window.addEventListener('load', () => {
    const root = document.querySelector('.bcs-drawer-root');
    // Reload state into the drawer instance created on DOMContentLoaded.
    if (root && root._bcs) {
      root._bcs.items = items;
      root._bcs.render();
    }
    const form = root.querySelector('.bcs-rfq');
    form.elements.name.value = 'Marta Lindqvist';
    form.elements.email.value = 'marta.lindqvist@example.com';
    form.elements.company.value = 'Halden Foods AB';
    form.elements.notes.value = 'Washdown line for packing hall 2, delivery to Gothenburg.';
    root.querySelector('[data-bcs-drawer-open]').click();
  });
})();
if (new URLSearchParams(location.search).get('compact') === '1') document.body.classList.add('pv-compact');
