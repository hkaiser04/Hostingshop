(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var csrf = ($('meta[name=csrf]') || {}).content || '';

  // ---- product page: live price when the billing period changes
  var po = $('[data-order]');
  if (po) {
    var out = $('[data-total]', po), note = $('[data-total-note]', po);
    var upd = function () {
      var r = $('input[name=period]:checked', po);
      if (r && out) { out.textContent = r.dataset.label; if (note) note.textContent = r.dataset.note; }
    };
    po.addEventListener('change', upd);
    upd();

    // domain handling: the auth code field only matters for a transfer
    var dm = $('[data-domain-mode]', po), tf = $('[data-transfer-field]', po);
    if (dm && tf) {
      var code = $('input', tf);
      dm.addEventListener('change', function () {
        var on = ($('input[name=domain_mode]:checked', dm) || {}).value === 'transfer';
        tf.hidden = !on;
        if (code) { code.required = on; }
      });
    }
  }

  // ---- domain search: one request per TLD so results appear as they arrive
  var box = $('#domain-search');
  if (box) {
    var tlds = JSON.parse(box.dataset.tlds || '[]');
    var form = $('form', box), input = $('input[name=q]', box), list = $('#results');
    var txt = JSON.parse(box.dataset.txt || '{}');

    var row = function (domain, price) {
      var el = document.createElement('div');
      el.className = 'res wait';
      el.innerHTML = '<span class="dom"></span><span class="st muted"></span><span class="act"></span>';
      $('.dom', el).textContent = domain;
      $('.st', el).textContent = txt.checking;
      el.dataset.price = price || '';
      list.appendChild(el);
      return el;
    };
    var check = function (domain, el) {
      fetch('/api/domain-check?domain=' + encodeURIComponent(domain), { headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (x) {
          var st = $('.st', el), act = $('.act', el);
          el.classList.remove('wait');
          if (!x.ok) { st.textContent = x.j.error || txt.error; return; }
          if (x.j.available === false) {
            el.classList.add('taken'); st.textContent = txt.taken;
            var w = document.createElement('a'); w.href = box.dataset.whois + '?q=' + encodeURIComponent(domain); w.textContent = txt.whois;
            act.appendChild(w);
            if (box.dataset.transfer) {
              var tr = document.createElement('a'); tr.href = box.dataset.transfer + '?domain=' + encodeURIComponent(domain); tr.textContent = txt.transfer;
              act.appendChild(tr);
            }
            return;
          }
          el.classList.add('free');
          st.innerHTML = '';
          var b = document.createElement('b'); b.textContent = x.j.price + ' ' + txt.perYear;
          st.appendChild(b);
          if (x.j.available === null) { var s = document.createElement('div'); s.className = 'hint'; s.textContent = txt.unknown; st.appendChild(s); }
          act.innerHTML = '<form method="post" action="' + box.dataset.add + '"><input type="hidden" name="_csrf"><input type="hidden" name="type" value="domain"><input type="hidden" name="domain"><button class="btn small" type="submit"></button></form>';
          $('input[name=_csrf]', act).value = csrf;
          $('input[name=domain]', act).value = x.j.domain;
          $('button', act).textContent = txt.add;
        })
        .catch(function () { $('.st', el).textContent = txt.error; el.classList.remove('wait'); });
    };
    var run = function (q) {
      q = q.trim().toLowerCase().replace(/^https?:\/\//, '').split('/')[0];
      if (!q) return;
      list.innerHTML = '';
      var dot = q.indexOf('.');
      var name = dot > 0 ? q.slice(0, dot) : q;
      var wanted = [];
      if (dot > 0) wanted.push(q);
      tlds.forEach(function (t) { var d = name + '.' + t; if (wanted.indexOf(d) < 0) wanted.push(d); });
      wanted.slice(0, 9).forEach(function (d) { check(d, row(d)); });
    };
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      try { history.replaceState(null, '', '?q=' + encodeURIComponent(input.value)); } catch (x) {}
      run(input.value);
    });
    if (input.value) run(input.value);
  }

  // ---- show stored service credentials on demand
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-reveal]');
    if (b) {
      b.disabled = true;
      fetch(b.dataset.reveal, { method: 'POST', headers: { 'X-CSRF-Token': csrf, Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          Object.keys(j).forEach(function (k) {
            var t = document.querySelector('[data-secret="' + k + '"]');
            if (t) { t.textContent = j[k] || '–'; }
          });
          b.hidden = true;
        })
        .catch(function () { b.disabled = false; });
    }
    if (e.target.closest('[data-print]')) { window.print(); }
  });
  // ---- home page designs: yearly/monthly prices, domain search tabs, server configurator
  document.querySelectorAll('[data-billing-root]').forEach(function (root) {
    var toggle = $('[data-billing-toggle]', root);
    if (!toggle) { return; }
    toggle.hidden = false;
    toggle.addEventListener('click', function (e) {
      var b = e.target.closest('[data-billing]');
      if (!b) { return; }
      var mode = b.getAttribute('data-billing');
      toggle.querySelectorAll('[data-billing]').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
      root.querySelectorAll('.h-price[data-monthly]').forEach(function (p) {
        $('.amount', p).textContent = p.getAttribute('data-' + mode);
        $('.h-unit', p).textContent = p.getAttribute('data-unit-' + mode);
      });
    });
  });

  document.querySelectorAll('[data-domain-search]').forEach(function (f) {
    var field = $('input[type=text]', f);
    f.querySelectorAll('.h-tabs a').forEach(function (tab) {
      tab.addEventListener('click', function (e) {
        e.preventDefault();
        f.querySelectorAll('.h-tabs a').forEach(function (t) { if (t === tab) { t.setAttribute('aria-current', 'true'); } else { t.removeAttribute('aria-current'); } });
        f.action = tab.getAttribute('data-target');
        field.name = tab.getAttribute('data-param');
        field.focus();
      });
    });
  });

  var cfg = $('[data-configurator]');
  if (cfg) {
    var shown = $('[data-cfg-price]', cfg);
    cfg.addEventListener('change', function (e) {
      if (e.target.name === 'product_id' && shown) { shown.textContent = e.target.getAttribute('data-price'); }
    });
  }
})();
