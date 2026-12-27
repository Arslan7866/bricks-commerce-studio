(function () {
  'use strict';

  const P = window.BCSPricing;
  const cfg = window.bcsConfig || {};

  class Configurator {
    constructor(root) {
      this.root = root;
      this.catalog = JSON.parse(JSON.stringify(cfg.catalog || window.BCS_PREVIEW_CATALOG || {}));
      this.currency = cfg.currency || this.catalog.currency || 'USD';
      this.locale = cfg.locale || 'en-US';
      this.taxRate = cfg.taxRate || 0;

      const fromUrl = P.fromQuery(this.catalog, window.location.search);
      this.selection = fromUrl || P.normalise(this.catalog, {}, 1);
      this.step = 0;
      this.panels = [...root.querySelectorAll('[data-bcs-panel]')];

      this.bind();
      this.syncInputs();
      this.render(false);
      this.goTo(0, true);
      this.loadPresets();
    }

    money(v) {
      return P.fmt(v, this.currency, this.locale);
    }

    bind() {
      this.root.addEventListener('change', (e) => {
        const input = e.target.closest('.bcs-card input');
        if (input) this.onChoice(input);
        if (e.target.matches('[data-bcs-qty-input]')) {
          this.selection = P.normalise(this.catalog, this.selection.options, e.target.value);
          this.render();
        }
      });

      this.root.addEventListener('click', (e) => {
        const qtyBtn = e.target.closest('[data-bcs-qty]');
        if (qtyBtn) {
          const delta = parseInt(qtyBtn.dataset.bcsQty, 10);
          this.selection = P.normalise(this.catalog, this.selection.options, this.selection.quantity + delta);
          this.render();
          return;
        }
        const stepBtn = e.target.closest('[data-bcs-step]');
        if (stepBtn) return this.goTo(parseInt(stepBtn.dataset.bcsStep, 10));
        if (e.target.closest('[data-bcs-next]')) return this.goTo(this.step + 1);
        if (e.target.closest('[data-bcs-prev]')) return this.goTo(this.step - 1);

        const preset = e.target.closest('[data-bcs-preset]');
        if (preset) return this.applyPreset(preset.dataset.bcsPreset);

        if (e.target.closest('[data-bcs-add]')) return this.addToQuote();
        if (e.target.closest('[data-bcs-share]')) return this.copyLink(e.target.closest('[data-bcs-share]'));
      });

      // Arrow keys move between option cards inside a group.
      this.root.addEventListener('keydown', (e) => {
        if (!['ArrowRight', 'ArrowLeft', 'ArrowDown', 'ArrowUp'].includes(e.key)) return;
        const card = e.target.closest('.bcs-card');
        if (!card) return;
        const cards = [...card.parentElement.querySelectorAll('.bcs-card:not(.is-blocked) input')];
        const i = cards.indexOf(card.querySelector('input'));
        const dir = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : -1;
        const next = cards[(i + dir + cards.length) % cards.length];
        if (next) {
          e.preventDefault();
          next.focus();
          if (next.type === 'radio') {
            next.checked = true;
            next.dispatchEvent(new Event('change', { bubbles: true }));
          }
        }
      });
    }

    onChoice(input) {
      const group = input.closest('[data-bcs-group]');
      const id = group.dataset.bcsGroup;
      const options = { ...this.selection.options };
      if (group.dataset.bcsType === 'multi') {
        const set = new Set(options[id] || []);
        input.checked ? set.add(input.value) : set.delete(input.value);
        options[id] = [...set];
      } else {
        options[id] = input.value;
      }
      this.selection = P.normalise(this.catalog, options, this.selection.quantity);
      this.render();
    }

    syncInputs() {
      for (const group of this.root.querySelectorAll('[data-bcs-group]')) {
        const value = this.selection.options[group.dataset.bcsGroup];
        for (const input of group.querySelectorAll('input')) {
          input.checked = Array.isArray(value) ? value.includes(input.value) : value === input.value;
        }
      }
      const qty = this.root.querySelector('[data-bcs-qty-input]');
      if (qty) qty.value = this.selection.quantity;
    }

    goTo(index, instant) {
      index = Math.max(0, Math.min(this.panels.length - 1, index));
      const prev = this.step;
      this.step = index;
      const dir = index >= prev ? 1 : -1;

      this.panels.forEach((panel, i) => {
        const active = i === index;
        panel.classList.remove('is-leaving-left', 'is-leaving-right');
        if (active) {
          panel.classList.add('is-active');
          panel.setAttribute('aria-hidden', 'false');
          if (!instant) {
            panel.style.setProperty('--bcs-enter', dir * 24 + 'px');
            panel.classList.remove('bcs-enter');
            void panel.offsetWidth;
            panel.classList.add('bcs-enter');
          }
        } else if (panel.classList.contains('is-active')) {
          panel.classList.remove('is-active');
          panel.setAttribute('aria-hidden', 'true');
        }
      });

      this.root.querySelectorAll('[data-bcs-step]').forEach((btn) => {
        const i = parseInt(btn.dataset.bcsStep, 10);
        btn.parentElement.classList.toggle('is-active', i === index);
        btn.parentElement.classList.toggle('is-done', i < index);
        if (i === index) btn.setAttribute('aria-current', 'step');
        else btn.removeAttribute('aria-current');
      });

      const prevBtn = this.root.querySelector('[data-bcs-prev]');
      const nextBtn = this.root.querySelector('[data-bcs-next]');
      if (prevBtn) prevBtn.disabled = index === 0;
      if (nextBtn) {
        nextBtn.hidden = index === this.panels.length - 1;
      }

      if (index === this.panels.length - 1) this.renderSpec();
    }

    render(animate = true) {
      const q = P.quote(this.catalog, this.selection, this.taxRate);
      this.quote = q;

      const set = (sel, text) => {
        const el = this.root.querySelector(sel);
        if (el) el.textContent = text;
      };

      set('[data-bcs-sku]', q.sku);
      set('[data-bcs-hash]', q.hash || '');
      set('[data-bcs-subtotal]', this.money(q.subtotal));
      set('[data-bcs-savings]', this.money(q.savings));
      set('[data-bcs-lead]', q.lead_days);

      const unit = this.root.querySelector('[data-bcs-unit]');
      if (unit) animate ? P.countTo(unit, q.unit_price, (v) => this.money(v)) : ((unit.dataset.value = q.unit_price), (unit.textContent = this.money(q.unit_price)));
      const total = this.root.querySelector('[data-bcs-total]');
      if (total) animate ? P.countTo(total, q.total, (v) => this.money(v)) : ((total.dataset.value = q.total), (total.textContent = this.money(q.total)));

      const badge = this.root.querySelector('[data-bcs-tier-badge]');
      if (badge) {
        const text = 'Tier ' + q.tier.label + ' \u00b7 ' + (q.tier.discount ? '\u2212' + q.tier.discount + '%' : 'list price');
        if (badge.textContent !== text) {
          badge.textContent = text;
          badge.classList.remove('bcs-pop');
          void badge.offsetWidth;
          badge.classList.add('bcs-pop');
        }
      }

      const nextTier = this.root.querySelector('[data-bcs-next-tier]');
      if (nextTier) {
        nextTier.textContent = q.next_tier
          ? 'Add ' + q.next_tier.units_needed + ' more to reach ' + q.next_tier.discount + '% off (' + q.next_tier.label + ' units)'
          : 'Best volume price applied';
      }

      const qty = this.root.querySelector('[data-bcs-qty-input]');
      if (qty && parseInt(qty.value, 10) !== q.quantity) qty.value = q.quantity;

      this.renderCards(q);
      this.renderMatrix(q);
      this.renderLines(q);
      this.renderAlert(q);
      if (this.step === this.panels.length - 1) this.renderSpec();

      const add = this.root.querySelector('[data-bcs-add]');
      if (add) add.disabled = !q.valid;

      this.writeUrl();

      document.dispatchEvent(new CustomEvent('bcs:quote', { detail: { quote: q, selection: this.selection, catalog: this.catalog, source: this.root } }));
    }

    renderCards(q) {
      for (const group of this.root.querySelectorAll('[data-bcs-group]')) {
        const gid = group.dataset.bcsGroup;
        const value = this.selection.options[gid];
        for (const input of group.querySelectorAll('input')) {
          const card = input.closest('.bcs-card');
          const selected = Array.isArray(value) ? value.includes(input.value) : value === input.value;
          card.classList.toggle('is-selected', selected);
          input.checked = selected;
          const reason = q.blocked[gid + ':' + input.value];
          const isBlocked = Boolean(reason) && !selected;
          card.classList.toggle('is-blocked', isBlocked);
          input.disabled = isBlocked;
          if (isBlocked) card.title = reason;
          else card.removeAttribute('title');
        }
      }
    }

    renderMatrix(q) {
      const body = this.root.querySelector('[data-bcs-matrix] tbody');
      if (!body) return;
      const rows = P.matrix(this.catalog, this.selection, this.taxRate);
      body.innerHTML = rows
        .map(
          (r) =>
            '<tr class="' + (r.active ? 'is-active' : '') + '" data-min="' + r.min + '"><td>' + r.label + '</td><td>' +
            (r.discount ? '\u2212' + r.discount + '%' : '\u2014') + '</td><td>' + this.money(r.unit_price) + '</td></tr>'
        )
        .join('');
    }

    renderLines(q) {
      const list = this.root.querySelector('[data-bcs-lines]');
      if (!list) return;
      list.innerHTML = q.lines
        .map((l) => {
          const amount = l.kind === 'percent' ? (l.amount > 0 ? '+' : '') + l.amount + '%' : (l.amount < 0 ? '\u2212' : '') + this.money(Math.abs(l.amount));
          return '<li><span>' + escapeHtml(l.label) + '</span><span>' + amount + '</span></li>';
        })
        .join('');
      if (q.tier.discount) {
        list.insertAdjacentHTML('beforeend', '<li class="bcs-lines__disc"><span>Volume discount ' + q.tier.label + '</span><span>\u2212' + q.tier.discount + '%</span></li>');
      }
    }

    renderAlert(q) {
      const alert = this.root.querySelector('[data-bcs-alert]');
      if (!alert) return;
      if (q.valid) {
        alert.hidden = true;
        alert.textContent = '';
        return;
      }
      alert.hidden = false;
      alert.textContent = q.violations.map((v) => v.message).join(' ');
    }

    renderSpec() {
      const dl = this.root.querySelector('[data-bcs-spec]');
      if (!dl) return;
      const q = this.quote;
      dl.innerHTML =
        q.summary.map((s) => {
          const [k, v] = s.split(': ');
          return '<div><dt>' + escapeHtml(k) + '</dt><dd>' + escapeHtml(v) + '</dd></div>';
        }).join('') +
        '<div><dt>Quantity</dt><dd>' + q.quantity + '</dd></div>' +
        '<div><dt>Lead time</dt><dd>' + q.lead_days + ' working days</dd></div>';
    }

    writeUrl() {
      if (!window.history || !window.history.replaceState) return;
      const url = new URL(window.location.href);
      const params = new URLSearchParams(P.toQuery(this.selection));
      for (const key of [...url.searchParams.keys()]) if (key.startsWith('bcs_')) url.searchParams.delete(key);
      for (const [k, v] of params) url.searchParams.set(k, v);
      try {
        window.history.replaceState(null, '', url.toString());
      } catch (e) {
        /* file:// preview cannot rewrite the URL */
      }
    }

    async loadPresets() {
      if (!cfg.restUrl || window.BCS_PREVIEW) return;
      try {
        const res = await fetch(cfg.restUrl + 'presets?product_id=' + (this.root.dataset.productId || 0), { headers: { 'X-WP-Nonce': cfg.nonce } });
        if (!res.ok) return;
        const data = await res.json();
        this.presets = data.presets;
      } catch (e) {
        /* presets are optional */
      }
    }

    applyPreset(id) {
      const presets = this.presets || window.BCS_PREVIEW_PRESETS || [];
      const preset = presets.find((p) => p.id === id);
      if (!preset) return;
      this.selection = P.normalise(this.catalog, preset.options, this.selection.quantity);
      this.syncInputs();
      this.render();
      this.root.querySelectorAll('[data-bcs-preset]').forEach((b) => b.classList.toggle('is-active', b.dataset.bcsPreset === id));
    }

    addToQuote() {
      if (!this.quote.valid) return;
      document.dispatchEvent(new CustomEvent('bcs:add-to-quote', { detail: { quote: this.quote, productId: this.root.dataset.productId || 0 } }));
      const btn = this.root.querySelector('[data-bcs-add]');
      if (btn) {
        const label = btn.textContent;
        btn.textContent = (cfg.i18n && cfg.i18n.added) || 'Added to quote';
        btn.classList.add('is-success');
        setTimeout(() => {
          btn.textContent = label;
          btn.classList.remove('is-success');
        }, 1400);
      }
    }

    async copyLink(btn) {
      const url = window.location.href;
      try {
        await navigator.clipboard.writeText(url);
        const label = btn.textContent;
        btn.textContent = 'Link copied';
        setTimeout(() => (btn.textContent = label), 1400);
      } catch (e) {
        window.prompt('Copy this link', url);
      }
    }
  }

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  }

  function boot() {
    document.querySelectorAll('.bcs-configurator').forEach((el) => {
      if (!el._bcs) el._bcs = new Configurator(el);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();

  // Bricks builder re-renders elements in the canvas.
  document.addEventListener('bricks/ajax/end', boot);
})();
