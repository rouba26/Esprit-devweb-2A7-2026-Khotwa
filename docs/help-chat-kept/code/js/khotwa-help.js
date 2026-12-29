/* The KHOTWA help: understands a question and picks one of the prepared answers of assets/help/answers.json.
   Everything happens in the browser: what a person types is never sent or saved. */
(function (root) {
  'use strict';
  function plain(s) { // small letters, no accents, one form for each Arabic letter
    return String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[\u064b-\u065f\u0670\u0640]/g, '')
      .replace(/n['’]t\b/g, 'nt').replace(/[أإآٱ\u0654\u0655]/g, function (c) { return /[\u0654\u0655]/.test(c) ? '' : 'ا'; }).replace(/ى/g, 'ي').replace(/ة/g, 'ه').replace(/ؤ/g, 'و').replace(/ئ/g, 'ي').replace(/œ/g, 'oe')
      .replace(/[^a-z0-9\u0621-\u064a]+/g, ' ').trim();
  }
  function forms(w) { // an Arabic word also without "and", "the", "for"...
    var f = [w]; if (!/[\u0621-\u064a]/.test(w)) return f;
    [/^(?:وال|بال|فال|كال|ولل|لل|ال)/, /^[وبلف]/].forEach(function (r) { var x = w.replace(r, ''); if (x !== w && x.length > 2) f.push(x); }); return f;
  }
  function near(a, b, max) { // spelling mistakes, two swapped letters count as one
    if (Math.abs(a.length - b.length) > max) return false; var p2, p = [], c, i, j; for (j = 0; j <= b.length; j++) p[j] = j;
    for (i = 1; i <= a.length; i++) { c = [i]; for (j = 1; j <= b.length; j++) { c[j] = Math.min(p[j] + 1, c[j - 1] + 1, p[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1)); if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) c[j] = Math.min(c[j], p2[j - 2] + 1); } p2 = p; p = c; }
    return p[b.length] <= max;
  }
  function same(q, w) { // q: the forms of a typed word, w: { t: word, any: any ending }
    for (var i = 0; i < q.length; i++) { if (q[i] === w.t || w.any && q[i].indexOf(w.t) === 0) return 1; }
    for (i = 0; i < q.length; i++) { var n = w.t.length; if (n > (w.any ? 5 : 4) && q[i].length > 4 && q[i][0] === w.t[0] && near(w.any ? q[i].slice(0, Math.max(n, 5)) : q[i], w.t, n > 8 ? 2 : 1)) return .8; }
    return 0;
  }
  function compile(s) { return s.split(' ').map(function (x) { var any = x.slice(-1) === '*'; var p = plain(x); return { t: p.length > 4 ? p.replace(/^ال/, '') : p, any: any }; }).filter(function (w) { return w.t; }); }
  function find(words, key, exact) { // the words of a phrase in order, one other word allowed in between
    var best = null;
    for (var i = 0; i < words.length; i++) { var at = i, got = [], sum = 0, ok = true;
      for (var k = 0; k < key.length; k++) { var hit = 0; for (var g = 0; g <= (k ? 1 : 0) && at + g < words.length; g++) { hit = same(words[at + g], key[k]); if (exact && hit < 1 && key[k].t.length < 7) hit = 0; if (hit) { at += g; break; } } if (!hit) { ok = false; break; } got.push(at); sum += hit; at++; }
      if (ok && (!best || sum > best.sum)) best = { at: got, sum: sum }; }
    return best;
  }
  var EN = ' i my the is are do how what where can to a and you it not me want need am have of for in with when who '.split(' '), FR = ' je j mon ma mes le la les un une est comment ou quoi puis tu il ne pas moi veux besoin ai de du des pour avec quand qui que suis se sur dans '.split(' ');
  function tongue(text, page) { if (/[\u0621-\u064a]/.test(text)) return 'ar'; var e = 0, f = 0; plain(text).split(' ').forEach(function (w) { if (EN.indexOf(w) > 0) e++; if (FR.indexOf(w) > 0) f++; }); return f > e ? 'fr' : e > f ? 'en' : page; }

  function Help(data) {
    var count = {}; this.d = data; this.danger = data.danger.map(compile); this.worry = data.worry.map(compile); this.calm = data.notworry.map(compile);
    var whole = this.whole = {}; // "=ok": only when it is the whole message
    this.topics = data.topics.map(function (t) { return { t: t, keys: t.words.filter(function (w) { if (w[0] === '=') whole[plain(w)] = t.id; return w[0] !== '='; }).map(function (w) { count[w] = (count[w] || 0) + 1; return { w: w, k: compile(w) }; }) }; }); this.count = count; this.by = {}; data.topics.forEach(function (t) { this.by[t.id] = t; }, this);
  }
  Help.prototype.show = function (id, lang) { var t = this.by[id], p = this.d.pages; return { id: id, lang: lang, say: t.say[lang], go: t.go.map(function (g) { return { to: p[g].to, name: p[g][lang], account: !!p[g].account }; }), care: !!t.care, more: [] }; };
  Help.prototype.ask = function (id, lang) { return { id: id, text: this.by[id].ask[lang] }; };
  Help.prototype.start = function (lang) { var self = this; return this.d.topics.filter(function (t) { return t.top; }).sort(function (a, b) { return a.top - b.top; }).map(function (t) { return self.ask(t.id, lang); }); };
  Help.prototype.answer = function (text, page) {
    var self = this, lang = tongue(text, page || 'en'), words = plain(text).split(' ').filter(Boolean).map(forms), i;
    for (i = 0; i < this.danger.length; i++) if (find(words, this.danger[i])) return this.show('danger', lang); // always first
    var left = words.slice(); this.calm.forEach(function (k) { var m = find(left, k); if (m) left = left.filter(function (w, n) { return m.at.indexOf(n) < 0; }); }); // "dead tired" is not an emergency
    for (i = 0; i < this.worry.length; i++) if (find(left, this.worry[i], true)) return this.show('worry', lang);
    var all = this.whole[plain(text)]; if (all) { var one = this.show(all, lang); if (!one.go.length) one.more = this.start(lang); return one; }
    var list = this.topics.map(function (o) { var by = {}, s = 0; // each typed word helps a subject once, with its best match
      o.keys.forEach(function (key) { var m = find(words, key.k); if (!m) return; var n = key.k.length, v = m.sum / n * (n > 1 ? 1.5 : 1) / Math.sqrt(self.count[key.w]); m.at.forEach(function (x) { by[x] = Math.max(by[x] || 0, v); }); });
      for (var x in by) s += by[x]; return { id: o.t.id, s: s, r: s * (o.t.wide ? .7 : 1) }; }).filter(function (o) { return o.s > 0; }).sort(function (a, b) { return b.r - a.r; });
    if (list.length > 1) list = list.filter(function (o) { return o.id !== 'hello' && o.id !== 'thanks' && o.id !== 'about' || o.s > 2; }).concat(list.filter(function (o) { return (o.id === 'hello' || o.id === 'thanks' || o.id === 'about') && o.s <= 2; })); // "hello, I want..." is about what comes after
    if (!list.length || list[0].s < .7) { var c = this.d.pages.contact; return { id: '', lang: lang, say: this.d.unknown[lang], go: [{ to: c.to, name: c[lang], account: false }], care: true, more: list.filter(function (o) { return ['hello', 'thanks', 'danger', 'worry', 'rude', 'offtopic', 'goon'].indexOf(o.id) < 0; }).slice(0, 2).map(function (o) { return self.ask(o.id, lang); }).concat(this.start(lang)).filter(function (x, i, a) { return a.findIndex(function (y) { return y.id === x.id; }) === i; }).slice(0, 5) }; } // the closest subjects first
    var r = this.show(list[0].id, lang); r.score = list[0].s; r.more = list.slice(1, 3).filter(function (o) { return o.s >= .7 && o.r >= list[0].r * .55 && ['hello', 'thanks', 'danger', 'worry'].indexOf(o.id) < 0; }).map(function (o) { return self.ask(o.id, lang); }); if (r.id === 'hello') r.more = this.start(lang); return r;
  };
  if (typeof module !== 'undefined' && module.exports) module.exports = Help; else root.KhotwaHelp = Help;
})(this);
