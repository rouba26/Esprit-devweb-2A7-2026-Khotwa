/* Recovery Journey Extension · Recovery Lab interactive client (Simulator, Knowledge Graph, Journal NLP) */
(function () {
  'use strict';

  var cfgEl = document.getElementById('rl-data');
  if (!cfgEl) return;
  var cfg = {};
  try { cfg = JSON.parse(cfgEl.textContent || '{}'); } catch (e) { return; }

  // ---------- 1. Monte Carlo Scenario Simulator ----------
  var simCanvas = document.getElementById('rl-sim-canvas');
  var simForm = document.getElementById('rl-sim-form');

  function drawSimChart(sim) {
    if (!simCanvas || !sim || !sim.series || !sim.series.length) return;
    var rect = simCanvas.getBoundingClientRect();
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var w = Math.max(300, Math.round(rect.width * dpr));
    var h = Math.max(180, Math.round(220 * dpr));
    simCanvas.width = w;
    simCanvas.height = h;
    var ctx = simCanvas.getContext('2d');
    ctx.clearRect(0, 0, w, h);

    var padL = 38 * dpr, padR = 16 * dpr, padT = 16 * dpr, padB = 26 * dpr;
    var pw = w - padL - padR, ph = h - padT - padB;
    var s = sim.series;
    var maxDay = Math.max(1, s[s.length - 1].day);

    var xOf = function (d) { return padL + (d / maxDay) * pw; };
    var yOf = function (p) { return padT + ph - (Math.max(0, Math.min(100, p)) / 100) * ph; };

    // Grid lines
    ctx.strokeStyle = 'rgba(11,43,68,0.09)';
    ctx.lineWidth = 1 * dpr;
    ctx.fillStyle = '#526b80';
    ctx.font = (10 * dpr) + 'px system-ui, sans-serif';
    [0, 25, 50, 75, 100].forEach(function (pct) {
      var y = yOf(pct);
      ctx.beginPath(); ctx.moveTo(padL, y); ctx.lineTo(w - padR, y); ctx.stroke();
      ctx.fillText(pct + '%', 4 * dpr, y + 3 * dpr);
    });

    // Day axis labels
    [0, Math.round(maxDay / 2), maxDay].forEach(function (d) {
      ctx.fillText('Day ' + d, xOf(d) - 12 * dpr, h - 7 * dpr);
    });

    // P10-P90 uncertainty band
    ctx.fillStyle = 'rgba(249,115,22,0.16)';
    ctx.beginPath();
    s.forEach(function (pt, idx) {
      if (idx === 0) ctx.moveTo(xOf(pt.day), yOf(pt.p90));
      else ctx.lineTo(xOf(pt.day), yOf(pt.p90));
    });
    for (var i = s.length - 1; i >= 0; i--) {
      ctx.lineTo(xOf(s[i].day), yOf(s[i].p10));
    }
    ctx.closePath();
    ctx.fill();

    // P90 dashed
    ctx.strokeStyle = 'rgba(22,163,74,0.65)';
    ctx.lineWidth = 1.6 * dpr;
    ctx.setLineDash([4 * dpr, 4 * dpr]);
    ctx.beginPath();
    s.forEach(function (pt, idx) {
      if (idx === 0) ctx.moveTo(xOf(pt.day), yOf(pt.p90));
      else ctx.lineTo(xOf(pt.day), yOf(pt.p90));
    });
    ctx.stroke();

    // P10 dashed
    ctx.strokeStyle = 'rgba(100,116,139,0.55)';
    ctx.beginPath();
    s.forEach(function (pt, idx) {
      if (idx === 0) ctx.moveTo(xOf(pt.day), yOf(pt.p10));
      else ctx.lineTo(xOf(pt.day), yOf(pt.p10));
    });
    ctx.stroke();
    ctx.setLineDash([]);

    // P50 median curve
    ctx.strokeStyle = '#f97316';
    ctx.lineWidth = 2.8 * dpr;
    ctx.beginPath();
    s.forEach(function (pt, idx) {
      if (idx === 0) ctx.moveTo(xOf(pt.day), yOf(pt.p50));
      else ctx.lineTo(xOf(pt.day), yOf(pt.p50));
    });
    ctx.stroke();
  }

  function updateSimSummary(sim) {
    if (!sim || !sim.summary) return;
    var elProb = document.getElementById('rl-kpi-prob');
    var elMed = document.getElementById('rl-kpi-median');
    var elDay = document.getElementById('rl-kpi-day');
    var elBand = document.getElementById('rl-kpi-band');
    if (elProb) elProb.textContent = sim.summary.success_prob + '%';
    if (elMed) elMed.textContent = sim.summary.end_p50 + '%';
    if (elDay) elDay.textContent = sim.summary.median_hit_day ? ('Day ' + sim.summary.median_hit_day) : 'Beyond horizon';
    if (elBand) elBand.textContent = sim.summary.end_p10 + '% – ' + sim.summary.end_p90 + '%';
    drawSimChart(sim);
  }

  if (cfg.simulation) {
    updateSimSummary(cfg.simulation);
  }

  if (simForm) {
    var slipIn = simForm.querySelector('[name="slip_prob"]');
    var boostIn = simForm.querySelector('[name="boost"]');
    var slipOut = document.getElementById('rl-slip-val');
    var boostOut = document.getElementById('rl-boost-val');

    var runSim = function () {
      if (slipOut && slipIn) slipOut.textContent = Math.round(Number(slipIn.value) * 100) + '%';
      if (boostOut && boostIn) boostOut.textContent = Number(boostIn.value).toFixed(1) + 'x';
      var fd = new FormData(simForm);
      fd.append('csrf_token', cfg.csrf || '');
      fetch('index.php?action=m3_lab_simulate', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.ok) updateSimSummary(res);
        })
        .catch(function () {});
    };

    simForm.addEventListener('change', runSim);
    if (slipIn) slipIn.addEventListener('input', function () { if (slipOut) slipOut.textContent = Math.round(Number(slipIn.value) * 100) + '%'; });
    if (boostIn) boostIn.addEventListener('input', function () { if (boostOut) boostOut.textContent = Number(boostIn.value).toFixed(1) + 'x'; });
    simForm.addEventListener('submit', function (e) { e.preventDefault(); runSim(); });
  }

  // ---------- 2. Interactive Recovery Knowledge Graph (SVG) ----------
  var svg = document.getElementById('rl-graph-svg');
  var info = document.getElementById('rl-graph-info');
  var graph = cfg.graph || { nodes: [], edges: [] };

  if (svg && graph.nodes && graph.nodes.length) {
    var ns = 'http://www.w3.org/2000/svg';
    var W = 720, H = 360, CX = W / 2, CY = H / 2;
    var COLORS = {
      center: '#0b2b44',
      category: '#0ea5a4',
      goal: '#f97316',
      mood: '#6366f1',
      theme: '#16a34a',
    };

    // Radial layered layout (stable, crisp, zero overlap chaos)
    var pos = {};
    var groups = { center: [], category: [], goal: [], mood: [], theme: [] };
    graph.nodes.forEach(function (n) { (groups[n.kind] || groups.theme).push(n); });
    groups.center.forEach(function (n) { pos[n.id] = { x: CX, y: CY }; });

    var placeRing = function (list, rx, ry, offset) {
      var k = list.length || 1;
      list.forEach(function (n, i) {
        var ang = offset + (i / k) * Math.PI * 2;
        pos[n.id] = { x: CX + Math.cos(ang) * rx, y: CY + Math.sin(ang) * ry };
      });
    };
    placeRing(groups.category, 125, 76, -Math.PI / 2);
    placeRing(groups.goal, 255, 132, -Math.PI / 3);
    placeRing(groups.mood, 195, 148, 0.4);
    placeRing(groups.theme, 310, 145, 0.9);

    var edgeEls = [];
    graph.edges.forEach(function (e) {
      var a = pos[e.source], b = pos[e.target];
      if (!a || !b) return;
      var line = document.createElementNS(ns, 'line');
      line.setAttribute('x1', String(a.x));
      line.setAttribute('y1', String(a.y));
      line.setAttribute('x2', String(b.x));
      line.setAttribute('y2', String(b.y));
      line.setAttribute('stroke', 'rgba(11,43,68,0.22)');
      line.setAttribute('stroke-width', String(Math.min(4.5, 1.2 + (e.weight || 1) * 0.6)));
      svg.appendChild(line);
      edgeEls.push({ el: line, e: e });
    });

    graph.nodes.forEach(function (n) {
      var p = pos[n.id];
      if (!p) return;
      var g = document.createElementNS(ns, 'g');
      g.style.cursor = 'pointer';
      var r = n.kind === 'center' ? 24 : (n.kind === 'goal' ? 16 : 13);
      var c = document.createElementNS(ns, 'circle');
      c.setAttribute('cx', String(p.x));
      c.setAttribute('cy', String(p.y));
      c.setAttribute('r', String(r));
      c.setAttribute('fill', COLORS[n.kind] || '#64748b');
      c.setAttribute('stroke', '#fff');
      c.setAttribute('stroke-width', '2');
      g.appendChild(c);

      var t = document.createElementNS(ns, 'text');
      t.setAttribute('x', String(p.x));
      t.setAttribute('y', String(p.y + r + 12));
      t.setAttribute('text-anchor', 'middle');
      t.setAttribute('font-size', '10.5');
      t.setAttribute('font-weight', n.kind === 'center' ? '700' : '600');
      t.setAttribute('fill', '#0b2b44');
      t.textContent = n.label;
      g.appendChild(t);

      g.addEventListener('click', function () {
        edgeEls.forEach(function (item) {
          var hit = item.e.source === n.id || item.e.target === n.id;
          item.el.setAttribute('stroke', hit ? '#f97316' : 'rgba(11,43,68,0.12)');
        });
        if (info) {
          var extra = '';
          if (n.kind === 'goal' && n.meta) {
            extra = ' — ' + n.meta.full_title + ' (' + n.meta.pct + '%, ' + n.meta.entries + ' progress entries)';
          }
          info.textContent = 'Selected: ' + n.label + ' [' + n.kind + ']' + extra;
        }
      });
      svg.appendChild(g);
    });
  }

  // ---------- 3. Multimodal Journal Intelligence live analyzer ----------
  var noteForm = document.getElementById('rl-note-form');
  var noteOut = document.getElementById('rl-note-out');
  if (noteForm && noteOut) {
    noteForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(noteForm);
      fd.append('csrf_token', cfg.csrf || '');
      noteOut.hidden = false;
      noteOut.textContent = 'Analyzing locally…';
      fetch('index.php?action=m3_lab_analyze', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
      })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res || !res.ok) {
            noteOut.textContent = (res && res.error) ? res.error : 'Could not analyze this note.';
            return;
          }
          noteOut.innerHTML = '';
          var strong = document.createElement('strong');
          strong.textContent = 'Detected signal: ' + res.label + ' (' + res.confidence + '% confidence)';
          noteOut.appendChild(strong);

          var prompt = document.createElement('p');
          prompt.style.margin = '6px 0';
          prompt.textContent = 'Reflection prompt: ' + res.prompt;
          noteOut.appendChild(prompt);

          if (res.keywords && res.keywords.length) {
            var kw = document.createElement('div');
            kw.style.fontSize = '0.8rem';
            kw.style.color = '#526b80';
            kw.textContent = 'Keywords: ' + res.keywords.join(', ');
            noteOut.appendChild(kw);
          }
        })
        .catch(function () {
          noteOut.textContent = 'Could not reach local analyzer.';
        });
    });
  }
})();
