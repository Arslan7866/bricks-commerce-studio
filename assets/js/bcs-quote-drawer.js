(function () {
  'use strict';

  const P = window.BCSPricing;
  const cfg = window.bcsConfig || {};
  const STORE_KEY = 'bcs_quote_items';

  class QuoteDrawer {
    constructor(root) {
      this.root = root;
      this.panel = root.querySelector('.bcs-drawer');
      this.backdrop = root.querySelector('.bcs-drawer-backdrop');
      this.currency = cfg.currency || 'USD';
      this.items = this.load();
      this.lastFocus = null;

      root.addEventListener('click', (e) => {
        if (e.target.closest('[data-bcs-drawer-open]')) this.open();
        if (e.target.closest('[data-bcs-drawer-close]')) this.close();
        const remove = e.target.closest('[data-bcs-remove]');
        if (remove) this.remove(parseInt(remove.dataset.bcsRemove, 10));
      });

      const form = root.querySelector('[data-bcs-rfq]');
      if (form) form.addEventListener('submit', (e) => this.submit(e));

      document.addEventListener('bcs:add-to-quote', (e) => {
        this.items.push({ productId: e.detail.productId, quote: e.detail.quote });
        this.save();
        this.render();
        this.open();
      });

      document.addEventListener('keydown', (e) => {
        if (!this.isOpen()) return;
        if (e.key === 'Escape') this.close();
        if (e.key === 'Tab') this.trapFocus(e);
      });

      this.render();
    }

    load() {
      try {
        return JSON.parse(sessionStorage.getItem(STORE_KEY) || '[]');
      } catch (e) {
        return [];
      }
    }

    save() {
      try {
        sessionStorage.setItem(STORE_KEY, JSON.stringify(this.items));
      } catch (e) {
        /* private mode */
      }
    }

    isOpen() {
      return this.panel.classList.contains('is-open');
    }

    open() {
      this.lastFocus = document.activeElement;
      this.backdrop.hidden = false;
      requestAnimationFrame(() => {
        this.backdrop.classList.add('is-open');
        this.panel.classList.add('is-open');
      });
      this.panel.setAttribute('aria-hidden', 'false');
      document.documentElement.classList.add('bcs-drawer-locked');
      const trigger = this.root.querySelector('[data-bcs-drawer-open]');
      if (trigger) trigger.setAttribute('aria-expanded', 'true');
      const close = this.panel.querySelector('.bcs-drawer__close');
      if (close) setTimeout(() => close.focus(), 260);
    }

    close() {
      this.backdrop.classList.remove('is-open');
      this.panel.classList.remove('is-open');
      this.panel.setAttribute('aria-hidden', 'true');
      document.documentElement.classList.remove('bcs-drawer-locked');
      const trigger = this.root.querySelector('[data-bcs-drawer-open]');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
      setTimeout(() => {
        if (!this.isOpen()) this.backdrop.hidden = true;
      }, 320);
      if (this.lastFocus && this.lastFocus.focus) this.lastFocus.focus();
    }

    trapFocus(e) {
      const focusable = [...this.panel.querySelectorAll('button, input, textarea, a[href]')].filter((el) => !el.disabled && el.offsetParent !== null);
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }

    remove(index) {
      const el = this.root.querySelector('[data-bcs-item="' + index + '"]');
      const done = () => {
        this.items.splice(index, 1);
        this.save();
        this.render();
      };
      if (el) {
        el.classList.add('is-removing');
        setTimeout(done, 220);
      } else done();
    }

    render() {
      const list = this.root.querySelector('[data-bcs-quote-items]');
      const empty = this.root.querySelector('[data-bcs-quote-empty]');
      const totals = this.root.querySelector('[data-bcs-quote-totals]');
      const fmt = (v) => P.fmt(v, this.currency);

      list.innerHTML = this.items
        .map((item, i) => {
          const q = item.quote;
          return (
            '<li class="bcs-quote-item" data-bcs-item="' + i + '">' +
            '<div class="bcs-quote-item__top"><code>' + esc(q.sku) + '</code>' +
            '<button type="button" class="bcs-quote-item__remove" data-bcs-remove="' + i + '" aria-label="Remove ' + esc(q.sku) + '">Remove</button></div>' +
            '<ul class="bcs-quote-item__spec">' + q.summary.map((s) => '<li>' + esc(s) + '</li>').join('') + '</ul>' +
            '<div class="bcs-quote-item__meta"><span>' + q.quantity + ' \u00d7 ' + fmt(q.unit_price) + '</span>' +
            '<span class="bcs-badge">Tier ' + esc(q.tier.label) + (q.tier.discount ? ' \u00b7 \u2212' + q.tier.discount + '%' : '') + '</span>' +
            '<strong>' + fmt(q.total) + '</strong></div>' +
            '<div class="bcs-quote-item__lead">Lead time ' + q.lead_days + ' working days</div>' +
            '</li>'
          );
        })
        .join('');

      const units = this.items.reduce((n, it) => n + it.quote.quantity, 0);
      const savings = this.items.reduce((n, it) => n + it.quote.savings, 0);
      const total = this.items.reduce((n, it) => n + it.quote.total, 0);

      empty.hidden = this.items.length > 0;
      totals.hidden = this.items.length === 0;
      this.root.querySelector('[data-bcs-quote-units]').textContent = String(units);
      this.root.querySelector('[data-bcs-quote-savings]').textContent = fmt(savings);
      P.countTo(this.root.querySelector('[data-bcs-quote-total]'), total, fmt);

      document.querySelectorAll('[data-bcs-quote-count]').forEach((el) => {
        el.textContent = String(this.items.length);
        el.classList.toggle('is-empty', this.items.length === 0);
      });

      const submit = this.root.querySelector('[data-bcs-rfq] button[type="submit"]');
      if (submit) submit.disabled = this.items.length === 0;
    }

    async submit(e) {
      e.preventDefault();
      const form = e.target;
      const status = this.root.querySelector('[data-bcs-rfq-status]');
      const data = Object.fromEntries(new FormData(form).entries());

      if (!data.name || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(data.email || '')) {
        status.textContent = 'Enter your name and a valid work email.';
        status.className = 'bcs-rfq__status bcs-field--wide is-error';
        return;
      }

      const payload = {
        customer: data,
        items: this.items.map((it) => ({ product_id: it.productId, quantity: it.quote.quantity, options: it.quote.options })),
      };

      status.textContent = 'Sending\u2026';
      status.className = 'bcs-rfq__status bcs-field--wide';

      if (window.BCS_PREVIEW || !cfg.restUrl) {
        await new Promise((r) => setTimeout(r, 600));
        this.done(status, form, 'RFQ-' + new Date().toISOString().slice(2, 10).replace(/-/g, '') + '-0417');
        return;
      }

      try {
        const res = await fetch(cfg.restUrl + 'quotes', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
          body: JSON.stringify(payload),
        });
        const body = await res.json();
        if (!res.ok) throw new Error(body.message || 'Request failed');
        this.done(status, form, body.reference);
      } catch (err) {
        status.textContent = (cfg.i18n && cfg.i18n.failed) || err.message;
        status.classList.add('is-error');
      }
    }

    done(status, form, reference) {
      status.textContent = (this.root.dataset.success || (cfg.i18n && cfg.i18n.sent) || 'Quote request sent.') + ' Reference ' + reference + '.';
      status.className = 'bcs-rfq__status bcs-field--wide is-success';
      this.items = [];
      this.save();
      form.reset();
      this.render();
    }
  }

  function esc(s) {
    return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
  }

  function boot() {
    document.querySelectorAll('.bcs-drawer-root').forEach((el) => {
      if (!el._bcs) el._bcs = new QuoteDrawer(el);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
  document.addEventListener('bricks/ajax/end', boot);

  window.BCSQuoteDrawer = { boot };
})();
