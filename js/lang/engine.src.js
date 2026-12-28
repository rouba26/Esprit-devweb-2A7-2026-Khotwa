/* Texts written by the scripts of the site, in the chosen language (__LANG__). Same keys as lang/__LANG__.php.
   The page itself is translated by PHP; this file only handles what a script adds later. */
(function () {
  'use strict';
  var L = '__LANG__', D = __DICT__;
  var LOC = L === 'ar' ? 'ar-TN-u-nu-latn' : 'fr-FR', free = null, miss = new Map();
  var LETTER = /[A-Za-z]{1}/, SKIP = /^(SCRIPT|STYLE|TEXTAREA|NOSCRIPT)$/;
  var ATTR = ['aria-label', 'title', 'placeholder', 'alt', 'aria-valuetext'];
  function esc(s) { return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
  function form(v, n) {
    var f = v.split('||'); if (f.length < 2) return v; n = parseInt(n === undefined ? 1 : n, 10); var last = f.length - 1, r = n % 100;
    return L === 'ar' ? f[Math.min(last, n === 1 ? 0 : n === 2 ? 1 : r >= 3 && r <= 10 ? 2 : 3)] : f[n < 2 ? 0 : last];
  }
  function patterns() {
    return Object.keys(D).filter(function (k) { return k.indexOf('{') >= 0; }).map(function (k) {
      var order = [];
      return { bit: k.split(/\{\w+\}/).sort(function (a, b) { return b.length - a.length; })[0], n: k.replace(/\{\w+\}/g, '').length, v: D[k], order: order, re: new RegExp('^' + esc(k).replace(/\\\{(\w+)\\\}/g, function (m, w) { order.push(w); return w === 'x' || w === 'd' ? '(.+?)' : '(\\d+(?:[.,:]\\d+)*)'; }) + '$') };
    }).sort(function (a, b) { return b.n - a.n; });
  }
  function text(s) {
    if (!LETTER.test(s)) return null;
    if (Object.prototype.hasOwnProperty.call(D, s)) return form(D[s]);
    if (miss.has(s)) return miss.get(s);
    var out = null, m; free = free || patterns();
    for (var i = 0; i < free.length && out === null; i++) {
      var p = free[i]; if (s.indexOf(p.bit) < 0 || !(m = p.re.exec(s))) continue;
      var num = {}, x = [], d = [];
      p.order.forEach(function (w, j) { if (w === 'x') x.push(text(m[j + 1]) || m[j + 1]); else if (w === 'd') d.push(m[j + 1]); else num[w] = m[j + 1]; });
      out = form(p.v, num[1]).replace(/\{(\w+)\}/g, function (a, w) { return w === 'x' ? x.shift() : w === 'd' ? d.shift() : num[w] === undefined ? a : num[w]; });
    }
    if (out === null && /[.!?…] \S/.test(s)) {   // several sentences put together by a script
      var parts = s.split(/([.!?…]) (?=\S)/), all = [], ok = true;
      for (var q = 0; q < parts.length; q += 2) { var t = text(parts[q] + (parts[q + 1] || '')); if (t === null) { ok = false; break; } all.push(t); }
      if (ok) out = all.join(' ');
    }
    if (miss.size > 800) miss.clear();
    miss.set(s, out); return out;
  }
  function put(s) {   // keeps the spaces around
    if (typeof s !== 'string' || !LETTER.test(s)) return s;
    var c = s.replace(/\s+/g, ' ').trim(), t = text(c); if (t !== null && L === 'ar') t = t.replace(/→/g, '←'); return t === null ? s : (/^\s/.test(s) ? ' ' : '') + t + (/\s$/.test(s) ? ' ' : '');
  }
  function leaf(n) { var v = put(n.data); if (v !== n.data) n.data = v; }
  function attrs(el) { for (var i = 0; i < ATTR.length; i++) { var v = el.getAttribute(ATTR[i]); if (v) { var t = put(v); if (t !== v) el.setAttribute(ATTR[i], t); } } }
  function whole(el) {   // a sentence with tags inside: "My question <1>if you like</1>"
    var kids = el.childNodes, k = '', tags = [], words = false, i;
    for (i = 0; i < kids.length; i++) {
      var n = kids[i];
      if (n.nodeType === 3) { k += n.data; words = words || LETTER.test(n.data); }
      else if (n.nodeType === 1) { if (n.childElementCount || !n.textContent) return false; tags.push(n); k += '<' + tags.length + '>' + n.textContent + '</' + tags.length + '>'; }
    }
    if (!words || !tags.length) return false;
    var t = text(k.replace(/\s+/g, ' ').trim()); if (t === null) return false;
    var f = document.createDocumentFragment();
    t.split(/(<\d+>.*?<\/\d+>)/).forEach(function (b) {
      var m = /^<(\d+)>(.*?)<\/\d+>$/.exec(b);
      if (m && tags[m[1] - 1]) { tags[m[1] - 1].textContent = m[2]; f.appendChild(tags[m[1] - 1]); } else if (b) f.appendChild(document.createTextNode(b));
    });
    el.replaceChildren(f); return true;
  }
  function walk(el) {
    if (SKIP.test(el.nodeName) || el.getAttribute('translate') === 'no') return;
    attrs(el); if (el.nodeName === 'INPUT' && /^(button|submit)$/.test(el.type)) el.value = put(el.value);
    if (el.childElementCount && el.childNodes.length > 1 && whole(el)) return;
    for (var n = el.firstChild; n; n = n.nextSibling) { if (n.nodeType === 3) leaf(n); else if (n.nodeType === 1) walk(n); }
  }
  function free_of(n) { return !(n.closest && n.closest('[translate="no"],script,style,textarea')); }
  function start() {
    if (document.body) walk(document.body);   // what the first scripts already wrote
    new MutationObserver(function (list) {
      list.forEach(function (m) {
        if (m.type === 'attributes') { if (m.attributeName !== 'title' || m.target.nodeName !== 'svg') attrs(m.target); return; }
        if (m.type === 'characterData') { if (m.target.parentElement && free_of(m.target.parentElement)) leaf(m.target); return; }
        m.addedNodes.forEach(function (n) {
          if (!n.isConnected || !m.target.nodeType || (m.target.nodeType === 1 && !free_of(m.target))) return;
          if (n.nodeType === 1) walk(n); else if (n.nodeType === 3) leaf(n);
        });
      });
    }).observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTR });
  }
  if (document.readyState === 'loading') document.addEventListener('readystatechange', start, { once: true }); else start();

  // dates, browser questions, text drawn in a picture
  ['toLocaleDateString', 'toLocaleTimeString', 'toLocaleString'].forEach(function (f) { var o = Date.prototype[f]; Date.prototype[f] = function (l, opt) { return o.call(this, LOC, opt); }; });
  ['alert', 'confirm'].forEach(function (f) { var o = window[f].bind(window); window[f] = function (s) { return o(put(String(s))); }; });
  ['fillText', 'strokeText', 'measureText'].forEach(function (f) { var o = CanvasRenderingContext2D.prototype[f]; CanvasRenderingContext2D.prototype[f] = function (s) { arguments[0] = put(String(s)); return o.apply(this, arguments); }; });
  window.khT = put;
}());
