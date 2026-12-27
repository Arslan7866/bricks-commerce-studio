/**
 * Client side copy of the PHP pricing engine. Used for instant feedback while
 * the user clicks around; the server recalculates on add-to-quote and on submit,
 * so the stored quote never depends on these numbers.
 */
(function (global) {
  'use strict';

  const money = (v) => Math.round((v + Number.EPSILON) * 100) / 100;

  function normalise(catalog, options, quantity, limits) {
    const out = {};
    for (const group of catalog.groups) {
      let value = options && options[group.id] !== undefined ? options[group.id] : group.default;
      const known = group.choices.map((c) => c.id);
      if (group.type === 'multi') {
        const list = Array.isArray(value) ? value : value ? [value] : [];
        out[group.id] = [...new Set(list.filter((v) => known.includes(v)))].sort();
      } else {
        if (Array.isArray(value)) value = value[0];
        out[group.id] = known.includes(value) ? value : group.default || group.choices[0].id;
      }
    }
    const min = (limits && limits.min) || 1;
    const max = (limits && limits.max) || 500;
    let qty = parseInt(quantity, 10);
    if (!Number.isFinite(qty)) qty = 1;
    qty = Math.max(min, Math.min(max, qty));
    return { options: out, quantity: qty };
  }

  function has(selection, group, choice) {
    const v = selection.options[group];
    return Array.isArray(v) ? v.includes(choice) : v === choice;
  }

  function violations(catalog, selection) {
    const list = [];
    for (const rule of catalog.rules || []) {
      if (!has(selection, rule.when.group, rule.when.choice)) continue;
      if (rule.type === 'requires' && !has(selection, rule.needs.group, rule.needs.choice)) {
        list.push({ type: 'requires', message: rule.message, group: rule.needs.group, choice: rule.needs.choice });
      }
      if (rule.type === 'excludes' && has(selection, rule.blocks.group, rule.blocks.choice)) {
        list.push({ type: 'excludes', message: rule.message, group: rule.blocks.group, choice: rule.blocks.choice });
      }
    }
    return list;
  }

  function blocked(catalog, selection) {
    const out = {};
    for (const rule of catalog.rules || []) {
      if (rule.type !== 'excludes') continue;
      if (has(selection, rule.when.group, rule.when.choice)) out[rule.blocks.group + ':' + rule.blocks.choice] = rule.message;
      if (has(selection, rule.blocks.group, rule.blocks.choice)) out[rule.when.group + ':' + rule.when.choice] = rule.message;
    }
    return out;
  }

  function tiers(catalog) {
    return [...(catalog.tiers || [])].sort((a, b) => a.min - b.min);
  }

  function tierFor(catalog, qty) {
    const list = tiers(catalog);
    let match = list[0] || { min: 1, max: null, discount: 0 };
    for (const t of list) {
      if (qty >= t.min && (t.max === null || t.max === undefined || qty <= t.max)) return t;
    }
    return match;
  }

  function tierLabel(t) {
    return t.max === null || t.max === undefined ? t.min + '+' : t.min + '\u2013' + t.max;
  }

  function nextTier(catalog, qty) {
    return tiers(catalog).find((t) => t.min > qty) || null;
  }

  function quantityLead(qty) {
    if (qty >= 50) return 12;
    if (qty >= 25) return 7;
    if (qty >= 10) return 3;
    return 0;
  }

  function quote(catalog, selection, taxRate) {
    taxRate = taxRate || 0;
    const lines = [{ label: 'Base unit', detail: catalog.name || '', amount: money(+catalog.base_price || 0), kind: 'base' }];
    let flat = +catalog.base_price || 0;
    let percent = 0;
    let lead = +catalog.lead_days || 10;
    const sku = [catalog.sku_prefix || 'CFG'];
    const summary = [];

    for (const group of catalog.groups) {
      const value = selection.options[group.id];
      const ids = Array.isArray(value) ? value : [value];
      for (const id of ids) {
        const choice = group.choices.find((c) => c.id === id);
        if (!choice) continue;
        sku.push(choice.code || String(choice.id).toUpperCase());
        summary.push(group.label + ': ' + choice.label);
        lead += +choice.lead_days || 0;
        if (choice.percent) {
          percent += +choice.percent;
          lines.push({ label: choice.label, detail: group.label, amount: +choice.percent, kind: 'percent' });
          continue;
        }
        const price = +choice.price || 0;
        flat += price;
        if (price !== 0) lines.push({ label: choice.label, detail: group.label, amount: money(price), kind: 'flat' });
      }
    }

    flat = money(flat);
    const configured = money(flat * (1 + percent / 100));
    if (percent !== 0) {
      lines.push({
        label: 'Material upgrade',
        detail: (percent > 0 ? '+' : '') + percent.toFixed(1) + '% on options subtotal',
        amount: money(configured - flat),
        kind: 'percent_total',
      });
    }

    const tier = tierFor(catalog, selection.quantity);
    const unit = money(configured * (1 - (+tier.discount || 0) / 100));
    const qty = selection.quantity;
    const subtotal = money(unit * qty);
    const listTotal = money(configured * qty);
    const tax = money((subtotal * Math.max(0, taxRate)) / 100);
    const next = nextTier(catalog, qty);
    const bad = violations(catalog, selection);

    return {
      sku: sku.join('-'),
      quantity: qty,
      options: selection.options,
      options_subtotal: flat,
      configured_unit: configured,
      tier: { label: tierLabel(tier), discount: +tier.discount || 0 },
      next_tier: next ? { label: tierLabel(next), discount: +next.discount, units_needed: next.min - qty } : null,
      unit_price: unit,
      unit_savings: money(configured - unit),
      list_total: listTotal,
      subtotal,
      savings: money(listTotal - subtotal),
      tax_rate: taxRate,
      tax,
      total: money(subtotal + tax),
      lead_days: lead + quantityLead(qty),
      lines,
      summary,
      valid: bad.length === 0,
      violations: bad,
      blocked: blocked(catalog, selection),
    };
  }

  function matrix(catalog, selection, taxRate) {
    const current = quote(catalog, selection, taxRate).tier.label;
    return tiers(catalog).map((t) => {
      const q = quote(catalog, { options: selection.options, quantity: t.min }, taxRate);
      return { label: tierLabel(t), min: t.min, max: t.max ?? null, discount: +t.discount, unit_price: q.unit_price, active: tierLabel(t) === current };
    });
  }

  // Shareable URL state: ?bcs_qty=12&bcs_frame=w800&bcs_addons=sides,guards
  function toQuery(selection) {
    const p = new URLSearchParams();
    p.set('bcs_qty', String(selection.quantity));
    for (const [k, v] of Object.entries(selection.options)) {
      p.set('bcs_' + k, Array.isArray(v) ? v.join(',') : v);
    }
    return p.toString();
  }

  function fromQuery(catalog, search) {
    const p = new URLSearchParams(search || '');
    if (![...p.keys()].some((k) => k.startsWith('bcs_'))) return null;
    const options = {};
    for (const group of catalog.groups) {
      const raw = p.get('bcs_' + group.id);
      if (raw === null) continue;
      options[group.id] = group.type === 'multi' ? (raw === '' ? [] : raw.split(',')) : raw;
    }
    return normalise(catalog, options, p.get('bcs_qty') || 1);
  }

  const fmt = (v, currency, locale) =>
    new Intl.NumberFormat(locale || 'en-US', { style: 'currency', currency: currency || 'USD' }).format(v);

  /** Animates a number from its current displayed value to the target. */
  function countTo(el, target, formatter, duration) {
    const reduce = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const from = parseFloat(el.dataset.value || '0');
    el.dataset.value = String(target);
    if (reduce || from === target || !global.requestAnimationFrame) {
      el.textContent = formatter(target);
      return;
    }
    const start = performance.now();
    const ms = duration || 420;
    cancelAnimationFrame(el._bcsRaf || 0);
    const tick = (now) => {
      const t = Math.min(1, (now - start) / ms);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = formatter(from + (target - from) * eased);
      if (t < 1) el._bcsRaf = requestAnimationFrame(tick);
    };
    el._bcsRaf = requestAnimationFrame(tick);
  }

  global.BCSPricing = { money, normalise, has, quote, matrix, violations, blocked, tierFor, tierLabel, toQuery, fromQuery, fmt, countTo };
})(window);
