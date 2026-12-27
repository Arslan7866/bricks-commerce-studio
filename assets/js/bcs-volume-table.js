(function () {
  'use strict';

  const P = window.BCSPricing;
  const cfg = window.bcsConfig || {};

  class VolumeTable {
    constructor(root) {
      this.root = root;
      this.catalog = cfg.catalog || window.BCS_PREVIEW_CATALOG;
      this.selection = P.normalise(this.catalog, {}, 1);
      this.follow = root.dataset.follow !== '0';
      this.currency = cfg.currency || 'USD';

      root.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-bcs-qty]');
        if (btn) this.setQuantity(this.selection.quantity + parseInt(btn.dataset.bcsQty, 10));
        const tier = e.target.closest('.bcs-volume__tier');
        if (tier) this.setQuantity(parseInt(tier.dataset.min, 10));
      });

      root.addEventListener('change', (e) => {
        if (e.target.matches('[data-bcs-qty-input]')) this.setQuantity(e.target.value);
      });

      root.addEventListener('keydown', (e) => {
        const tier = e.target.closest('.bcs-volume__tier');
        if (tier && (e.key === 'Enter' || e.key === ' ')) {
          e.preventDefault();
          this.setQuantity(parseInt(tier.dataset.min, 10));
        }
      });

      if (this.follow) {
        document.addEventListener('bcs:quote', (e) => {
          if (e.detail.source === this.root) return;
          this.selection = e.detail.selection;
          this.render();
        });
      }

      const fromUrl = P.fromQuery(this.catalog, window.location.search);
      if (fromUrl) this.selection = fromUrl;
      const owner = document.querySelector('.bcs-configurator');
      if (this.follow && owner && owner._bcs) this.selection = owner._bcs.selection;

      this.render();
    }

    setQuantity(qty) {
      this.selection = P.normalise(this.catalog, this.selection.options, qty);
      this.render();
    }

    render() {
      const q = P.quote(this.catalog, this.selection, cfg.taxRate || 0);
      const rows = P.matrix(this.catalog, this.selection, cfg.taxRate || 0);
      const input = this.root.querySelector('[data-bcs-qty-input]');
      if (input) input.value = q.quantity;

      const tiers = [...this.root.querySelectorAll('.bcs-volume__tier')];
      tiers.forEach((el, i) => {
        const row = rows[i];
        if (!row) return;
        el.classList.toggle('is-active', row.active);
        el.setAttribute('aria-pressed', row.active ? 'true' : 'false');
        const unit = el.querySelector('.bcs-volume__unit');
        if (unit) P.countTo(unit, row.unit_price, (v) => P.fmt(v, this.currency), 320);
      });

      const badge = this.root.querySelector('[data-bcs-savings-badge]');
      if (badge) {
        badge.textContent = q.unit_savings > 0
          ? 'Saving ' + P.fmt(q.unit_savings, this.currency) + ' per unit'
          : 'List price, volume discounts start at ' + (rows[1] ? rows[1].min : '') + ' units';
        badge.classList.toggle('is-saving', q.unit_savings > 0);
      }
    }
  }

  function boot() {
    document.querySelectorAll('.bcs-volume').forEach((el) => {
      if (!el._bcs) el._bcs = new VolumeTable(el);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
  document.addEventListener('bricks/ajax/end', boot);
})();
