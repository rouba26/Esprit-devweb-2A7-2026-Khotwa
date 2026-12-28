// Scripts of Smart Orientation: questionnaire, forms, "Mon évolution" chart

// ---------- Questionnaire: send the answer when the user clicks it ----------
var quizForm = document.querySelector('form[data-quiz]');
if (quizForm) {
  var quizRadios = quizForm.querySelectorAll('input[name="valeur"]');
  var quizByArrow = false;
  document.addEventListener('keydown', function (event) {
    quizByArrow = event.key.indexOf('Arrow') === 0;
  }, true);
  document.addEventListener('pointerdown', function () {
    quizByArrow = false;
  }, true);

  // send the form only one time, after a small animation
  function sendQuizAnswer() {
    if (!quizForm.dataset.sent) {
      quizForm.dataset.sent = '1';
      quizForm.classList.add('leaving');
      setTimeout(function () {
        quizForm.submit();
      }, 420);
    }
  }

  for (var i = 0; i < quizRadios.length; i++) {
    quizRadios[i].addEventListener('change', function () {
      // the arrow keys only move the choice: Enter or "Next" sends it
      if (!quizByArrow) {
        sendQuizAnswer();
      }
    });
  }

  // keys 1, 2, 3... choose the answer
  document.addEventListener('keydown', function (event) {
    if (event.target.tagName === 'TEXTAREA' || event.ctrlKey || event.metaKey || event.altKey) {
      return;
    }
    var number = parseInt(event.key, 10);
    if (number >= 1 && number <= quizRadios.length) {
      quizRadios[number - 1].checked = true;
      sendQuizAnswer();
    }
  });

  var firstAnswer = quizForm.querySelector('input[data-first]');
  if (firstAnswer) {
    firstAnswer.focus({ preventScroll: true });
  }
}

// ---------- Forms that can be sent only one time ----------
var onceForms = document.querySelectorAll('form[data-once]');
for (var i = 0; i < onceForms.length; i++) {
  onceForms[i].addEventListener('submit', function (event) {
    if (this.dataset.sent) {
      event.preventDefault();
      return;
    }
    this.dataset.sent = '1';
    var buttons = this.querySelectorAll('button[type="submit"]');
    for (var b = 0; b < buttons.length; b++) {
      buttons[b].disabled = true;
      if (buttons[b].dataset.busy) {
        buttons[b].textContent = buttons[b].dataset.busy;
      }
    }
  });
}

// ---------- Filters: send the form when the select changes ----------
var autoGoSelects = document.querySelectorAll('select[data-autogo]');
for (var i = 0; i < autoGoSelects.length; i++) {
  autoGoSelects[i].addEventListener('change', function () {
    this.form.submit();
  });
}

// ---------- Question form (back office): add / remove an answer line ----------
var addRowButtons = document.querySelectorAll('[data-add-row]');
for (var i = 0; i < addRowButtons.length; i++) {
  addRowButtons[i].addEventListener('click', function () {
    var button = this;
    var tbody = document.getElementById(button.getAttribute('data-add-row'));
    var max = parseInt(button.getAttribute('data-max') || '8', 10);
    var rows = tbody.querySelectorAll('tr');
    if (rows.length >= max) {
      button.disabled = true;
      return;
    }
    // copy the last line and empty it
    var copy = rows[rows.length - 1].cloneNode(true);
    var inputs = copy.querySelectorAll('input, textarea');
    for (var k = 0; k < inputs.length; k++) {
      inputs[k].value = '';
    }
    var selects = copy.querySelectorAll('select');
    for (var k = 0; k < selects.length; k++) {
      selects[k].selectedIndex = 0;
    }
    tbody.appendChild(copy);
  });
}

var rowTables = document.querySelectorAll('tbody[data-rows]');
for (var i = 0; i < rowTables.length; i++) {
  rowTables[i].addEventListener('click', function (event) {
    var deleteButton = event.target.closest('[data-del-row]');
    if (!deleteButton) {
      return;
    }
    var rows = this.querySelectorAll('tr');
    if (rows.length > 1) {
      deleteButton.closest('tr').remove();
    } else {
      // last line: we only empty it
      var inputs = rows[0].querySelectorAll('input, textarea');
      for (var k = 0; k < inputs.length; k++) {
        inputs[k].value = '';
      }
    }
  });
}

// ---------- Small functions for the chart ----------

// The values of an array or of an object, as an array
function getValues(data) {
  if (Array.isArray(data)) {
    return data;
  }
  var result = [];
  if (data) {
    var keys = Object.keys(data);
    for (var i = 0; i < keys.length; i++) {
      result.push(data[keys[i]]);
    }
  }
  return result;
}

// 12.5 -> "12,5 %"   12.0 -> "12 %"
function formatPercent(value) {
  var text = (Math.round(value * 10) / 10).toFixed(1);
  text = text.replace('.', ',').replace(/,0$/, '');
  return text + ' %';
}

// Number with 1 decimal (for the SVG coordinates)
function oneDecimal(value) {
  return value.toFixed(1);
}

// Creates an SVG element with its attributes (and its text)
function svgElement(tag, attributes, text) {
  var element = document.createElementNS('http://www.w3.org/2000/svg', tag);
  var keys = Object.keys(attributes);
  for (var i = 0; i < keys.length; i++) {
    element.setAttribute(keys[i], attributes[keys[i]]);
  }
  if (text !== undefined) {
    element.textContent = text;
  }
  return element;
}

// "x1,y1 x2,y2 ..." for a list of points
function pointsText(points) {
  var parts = [];
  for (var i = 0; i < points.length; i++) {
    parts.push(oneDecimal(points[i][0]) + ',' + oneDecimal(points[i][1]));
  }
  return parts.join(' ');
}

// ---------- Draw the chart "Mon évolution" ----------
// One point = one saved assessment. A missing value is never invented:
// we draw a thin dotted line between the real points.
function drawChart(box, data, chartId) {
  box.textContent = '';

  // size of the chart (the text keeps the same size on mobile and computer)
  var boxWidth = box.clientWidth || 720;
  var W = Math.round(Math.max(300, Math.min(720, boxWidth)));
  var H = 320;
  if (W < 500) {
    H = 250;
  }
  var left = 46;
  var right = 18;
  var top = 22;
  var bottom = 38;
  var innerWidth = W - left - right;
  var innerHeight = H - top - bottom;

  var labels = getValues(data.labels);
  var n = Math.max(1, labels.length - 1);
  var tips = labels;
  if (data.tips) {
    tips = getValues(data.tips);
  }
  var seuilModere = +data.m;
  var seuilEleve = +data.e;
  var series = getValues(data.series);
  var single = series.length === 1;

  // space inside, so the points do not touch the axis or the border
  var padding = 28;
  if (W < 500) {
    padding = 18;
  }

  // position x of the point number i
  function xOf(i) {
    if (labels.length === 1) {
      return left + innerWidth / 2;
    }
    return left + padding + i * (innerWidth - 2 * padding) / n;
  }

  // position y of a percentage (between 0 and 100)
  function yOf(value) {
    var v = Math.max(0, Math.min(100, value));
    return top + innerHeight - v / 100 * innerHeight;
  }

  var titleId = 'chart-t-' + chartId;
  var svg = svgElement('svg', { 'class': 'so-chart', viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-labelledby': titleId });
  svg.appendChild(svgElement('title', { id: titleId }, data.title || ''));

  // color gradient under the line
  var defs = svgElement('defs', {});
  var gradient = svgElement('linearGradient', { id: 'evo-area-' + chartId, x1: 0, y1: 0, x2: 0, y2: 1 });
  gradient.appendChild(svgElement('stop', { offset: '0%', 'class': 'area-top' }));
  gradient.appendChild(svgElement('stop', { offset: '100%', 'class': 'area-bottom' }));
  defs.appendChild(gradient);
  svg.appendChild(defs);

  // colored zones: high, moderate, low
  var zones = [['zone-eleve', 100, seuilEleve], ['zone-modere', seuilEleve, seuilModere], ['zone-faible', seuilModere, 0]];
  for (var z = 0; z < zones.length; z++) {
    svg.appendChild(svgElement('rect', {
      'class': zones[z][0],
      x: left,
      y: oneDecimal(yOf(zones[z][1])),
      width: innerWidth,
      height: oneDecimal(yOf(zones[z][2]) - yOf(zones[z][1]))
    }));
  }

  // horizontal lines 0 %, 25 %, 50 %, 75 %, 100 %
  var gridValues = [0, 25, 50, 75, 100];
  for (var g = 0; g < gridValues.length; g++) {
    var gy = yOf(gridValues[g]);
    svg.appendChild(svgElement('line', { 'class': 'grid', x1: left, x2: W - right, y1: oneDecimal(gy), y2: oneDecimal(gy) }));
    svg.appendChild(svgElement('text', { 'class': 'axis', x: left - 8, y: oneDecimal(gy + 4), 'text-anchor': 'end' }, gridValues[g] + ' %'));
  }

  // names of the zones
  var zoneNames = [['High', seuilEleve], ['Moderate', seuilModere], ['Low', 0]];
  for (var z = 0; z < zoneNames.length; z++) {
    svg.appendChild(svgElement('text', { 'class': 'zone-lbl', x: W - right - 8, y: oneDecimal(yOf(zoneNames[z][1]) - 7) }, zoneNames[z][0]));
  }

  // vertical lines and dates (not all the dates when there are many)
  var maxDates = 7;
  if (W < 500) {
    maxDates = 4;
  }
  var step = Math.max(1, Math.ceil(labels.length / maxDates));
  for (var i = 0; i < labels.length; i++) {
    svg.appendChild(svgElement('line', { 'class': 'guide', x1: oneDecimal(xOf(i)), x2: oneDecimal(xOf(i)), y1: top, y2: top + innerHeight }));
    if (i % step === 0 || i === labels.length - 1) {
      svg.appendChild(svgElement('text', { 'class': 'axis', x: oneDecimal(xOf(i)), y: H - 12, 'text-anchor': 'middle' }, String(labels[i])));
    }
  }

  // the lines (one for each indicator)
  for (var s = 0; s < series.length; s++) {
    var serie = series[s];

    // real points only: [x, y, value, position]
    var points = [];
    var values = getValues(serie.points);
    for (var i = 0; i < values.length; i++) {
      if (values[i] !== null) {
        points.push([xOf(i), yOf(+values[i]), +values[i], i]);
      }
    }
    if (points.length === 0) {
      continue;
    }

    var group = svgElement('g', { 'class': 'serie ' + serie.cls });

    // colored area under the line (only one line, and no missing point)
    if (single && points.length > 1 && points.length === labels.length) {
      var bottomY = oneDecimal(top + innerHeight);
      var areaPoints = oneDecimal(points[0][0]) + ',' + bottomY + ' ' + pointsText(points) + ' ' + oneDecimal(points[points.length - 1][0]) + ',' + bottomY;
      group.appendChild(svgElement('polygon', { 'class': 'area', fill: 'url(#evo-area-' + chartId + ')', points: areaPoints }));
    }

    // full line between following points, dotted line over a missing point
    var piece = [points[0]];
    for (var k = 1; k <= points.length; k++) {
      if (k < points.length && points[k][3] === points[k - 1][3] + 1) {
        piece.push(points[k]);
        continue;
      }
      if (piece.length > 1) {
        group.appendChild(svgElement('polyline', { points: pointsText(piece) }));
      }
      if (k < points.length) {
        group.appendChild(svgElement('polyline', { 'class': 'gap', points: pointsText([points[k - 1], points[k]]) }));
        piece = [points[k]];
      }
    }

    // the points (the last one is bigger) and their values
    var maxValuesShown = 10;
    if (W < 500) {
      maxValuesShown = 6;
    }
    var showValues = single && points.length <= maxValuesShown;
    for (var j = 0; j < points.length; j++) {
      var p = points[j];
      var isLast = j === points.length - 1;
      var circle = svgElement('circle', {
        cx: oneDecimal(p[0]),
        cy: oneDecimal(p[1]),
        r: isLast ? 6.5 : 5,
        'class': isLast ? 'last' : ''
      });
      circle.appendChild(svgElement('title', {}, serie.label + ' · ' + tips[p[3]] + ' : ' + formatPercent(p[2])));
      group.appendChild(circle);
      if (showValues) {
        group.appendChild(svgElement('text', { 'class': 'val', x: oneDecimal(p[0]), y: oneDecimal(Math.max(top + 10, p[1] - 12)), 'text-anchor': 'middle' }, formatPercent(p[2])));
      }
    }

    svg.appendChild(group);
  }

  box.appendChild(svg);
}

// ---------- "Mon évolution": chart with filters ----------
// The data come only from the saved assessments of the connected user.
function setupEvolution(root) {
  var data;
  try {
    data = JSON.parse(root.getAttribute('data-evolution'));
  } catch (e) {
    return;
  }

  var evals = getValues(data.evals);
  var metrics = data.metrics || {};
  var modes = data.modes || {};

  var box = root.querySelector('[data-evo-chart]');
  var legend = root.querySelector('[data-evo-legend]');
  var message = root.querySelector('[data-evo-msg]');
  var summary = root.querySelector('[data-evo-summary]');
  var modeSelect = root.querySelector('[data-evo-mode]');
  var metricSelect = root.querySelector('[data-evo-metric]');
  var multiToggle = root.querySelector('[data-evo-multi-toggle]');
  var multiBox = root.querySelector('[data-evo-multi]');
  var checkboxes = root.querySelectorAll('[data-evo-check]');
  var MAX_CHECKED = 4;

  var currentMode = data.mode;
  var currentMetric = 'global';

  // value of an indicator in one assessment (null if not measured)
  function valueOf(evaluation, metric) {
    if (metric === 'global') {
      return evaluation.global;
    }
    var value;
    if (evaluation.dims) {
      value = evaluation.dims[metric];
    }
    if (value === undefined || value === null) {
      return null;
    }
    return +value;
  }

  // assessments of the chosen type
  function evalsOfMode() {
    var list = [];
    for (var i = 0; i < evals.length; i++) {
      if (evals[i].mode === currentMode) {
        list.push(evals[i]);
      }
    }
    return list;
  }

  // indicators to show
  function selectedMetrics() {
    if (multiToggle && multiToggle.checked) {
      var list = [];
      for (var i = 0; i < checkboxes.length; i++) {
        if (checkboxes[i].checked) {
          list.push(checkboxes[i].value);
        }
      }
      return list;
    }
    return [currentMetric];
  }

  function countChecked() {
    var count = 0;
    for (var i = 0; i < checkboxes.length; i++) {
      if (checkboxes[i].checked) {
        count++;
      }
    }
    return count;
  }

  function metricName(metric) {
    return metrics[metric] || metric;
  }

  function showChart() {
    var list = evalsOfMode();
    var chosen = selectedMetrics();
    var modeLabel = '';
    if (modes[currentMode]) {
      modeLabel = modes[currentMode].label;
    }
    var last = list[list.length - 1];

    // one serie for each indicator
    var series = [];
    for (var m = 0; m < chosen.length; m++) {
      var cls = 'global';
      if (chosen.length > 1) {
        cls = 'cmp-' + (m + 1);
      }
      var points = [];
      for (var i = 0; i < list.length; i++) {
        points.push(valueOf(list[i], chosen[m]));
      }
      series.push({ label: metricName(chosen[m]), cls: cls, points: points });
    }

    var labels = [];
    var tips = [];
    for (var i = 0; i < list.length; i++) {
      labels.push(list[i].label);
      tips.push(list[i].dateH);
    }

    var title = 'Progress · ' + modeLabel;
    if (chosen.length === 1) {
      title = title + ' · ' + (metrics[chosen[0]] || '');
    }

    drawChart(box, {
      series: series,
      labels: labels,
      tips: tips,
      m: last ? last.m : data.seuils.m,
      e: last ? last.e : data.seuils.e,
      title: title
    }, 'evo');

    // legend
    legend.textContent = '';
    for (var s = 0; s < series.length; s++) {
      var span = document.createElement('span');
      span.className = 'lg ' + series[s].cls;
      span.textContent = series[s].label;
      legend.appendChild(span);
    }

    if (summary && list.length > 0) {
      summary.textContent = modeLabel + ' · ' + list.length + ' assessment(s)';
    }

    // messages under the chart
    var notes = [];
    if (list.length === 0) {
      notes.push('No assessments yet: start the questionnaire to see your first point appear.');
    } else if (chosen.length === 0) {
      notes.push('Tick at least one indicator to show.');
    } else {
      if (list.length === 1) {
        notes.push('Only one assessment of this type (' + list[0].date + '): take another assessment to follow your progress.');
      }
      for (var m = 0; m < chosen.length; m++) {
        var have = 0;
        for (var i = 0; i < list.length; i++) {
          if (valueOf(list[i], chosen[m]) !== null) {
            have++;
          }
        }
        if (have === 0) {
          notes.push('No data for “' + metricName(chosen[m]) + '” in your “' + modeLabel + '” assessments: this dimension was not assessed there.');
        } else if (have < list.length) {
          notes.push('« ' + metricName(chosen[m]) + '” was measured in ' + have + ' assessment(s) out of ' + list.length + ': assessments with no data stay empty.');
        }
      }
    }
    message.textContent = notes.join(' ');
    message.hidden = notes.length === 0;
  }

  // maximum 4 indicators at the same time
  function limitCheckboxes() {
    var count = countChecked();
    for (var i = 0; i < checkboxes.length; i++) {
      checkboxes[i].disabled = !checkboxes[i].checked && count >= MAX_CHECKED;
    }
  }

  if (modeSelect) {
    modeSelect.addEventListener('change', function () {
      currentMode = modeSelect.value;
      showChart();
    });
  }
  if (metricSelect) {
    metricSelect.addEventListener('change', function () {
      currentMetric = metricSelect.value;
      showChart();
    });
  }
  if (multiToggle) {
    multiToggle.addEventListener('change', function () {
      multiBox.hidden = !multiToggle.checked;
      if (metricSelect) {
        metricSelect.disabled = multiToggle.checked;
      }
      // nothing checked: check the indicator of the select
      if (multiToggle.checked && countChecked() === 0) {
        for (var i = 0; i < checkboxes.length; i++) {
          checkboxes[i].checked = checkboxes[i].value === currentMetric;
        }
      }
      limitCheckboxes();
      showChart();
    });
  }
  for (var i = 0; i < checkboxes.length; i++) {
    checkboxes[i].addEventListener('change', function () {
      limitCheckboxes();
      showChart();
    });
  }

  // draw again when the width of the page changes
  var lastWidth = box.clientWidth;
  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      if (box.clientWidth !== lastWidth) {
        lastWidth = box.clientWidth;
        showChart();
      }
    }, 150);
  });

  showChart();
}

var evolutionBlocks = document.querySelectorAll('[data-evolution]');
for (var i = 0; i < evolutionBlocks.length; i++) {
  setupEvolution(evolutionBlocks[i]);
}

// ---------- Forms to change the answers: one answer for each question ----------
var answersForms = document.querySelectorAll('form[data-answers-form]');
for (var i = 0; i < answersForms.length; i++) {
  answersForms[i].addEventListener('submit', function (event) {
    var firstBad = null;
    var fieldsets = this.querySelectorAll('fieldset[data-required]');
    for (var k = 0; k < fieldsets.length; k++) {
      var fieldset = fieldsets[k];
      var ok = fieldset.querySelector('input[type=radio]:checked') !== null;
      var errorBox = fieldset.querySelector('.so-field-error');
      fieldset.classList.toggle('invalid', !ok);
      if (errorBox) {
        if (ok) {
          errorBox.textContent = '';
        } else {
          errorBox.textContent = 'Choose an answer for this question.';
        }
      }
      if (!ok && !firstBad) {
        firstBad = fieldset;
      }
    }
    if (firstBad) {
      event.preventDefault();
      firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
}
