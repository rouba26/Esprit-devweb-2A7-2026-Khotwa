/* Mes Mots / Say it better */
(function () {
  'use strict';

  function copyText(text, onDone) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () { onDone(true); }, function () { onDone(false); });
      return;
    }
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    onDone(ok);
  }

  function downloadText(filename, text) {
    var blob = new Blob([text + '\n'], { type: 'text/plain;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  }

  // View page copy button
  var viewCopy = document.querySelector('[data-mm-view-copy]');
  var viewBody = document.querySelector('[data-mm-view-body]');
  var viewStatus = document.querySelector('[data-mm-view-status]');
  if (viewCopy && viewBody) {
    viewCopy.addEventListener('click', function () {
      copyText(viewBody.textContent || '', function (ok) {
        if (!viewStatus) return;
        viewStatus.hidden = false;
        viewStatus.textContent = ok ? 'Copied.' : 'Select the text to copy it.';
      });
    });
  }

  var root = document.querySelector('[data-mm]');
  if (!root) return;

  var cfgNode = root.querySelector('[data-mm-config]');
  var cfg = cfgNode ? JSON.parse(cfgNode.textContent || '{}') : {};
  var S = cfg.strings || {};

  var steps = {
    setup: root.querySelector('[data-mm-step="setup"]'),
    interview: root.querySelector('[data-mm-step="interview"]'),
    fallback: root.querySelector('[data-mm-step="fallback"]'),
    editor: root.querySelector('[data-mm-step="editor"]')
  };

  var distressBox = root.querySelector('[data-mm-distress]');
  var distressText = root.querySelector('[data-mm-distress-text]');
  var statusBox = root.querySelector('[data-mm-status]');
  var consentBox = root.querySelector('[data-mm-consent]');
  var progressLabel = root.querySelector('[data-mm-progress-label]');
  var questionEl = root.querySelector('[data-mm-question]');
  var answerEl = root.querySelector('[data-mm-answer]');
  var draftNowBtn = root.querySelector('[data-mm-draft-now]');
  var bodyEl = root.querySelector('[data-mm-body]');
  var recipientInput = root.querySelector('[data-mm-recipient-input]');
  var emotionBox = root.querySelector('[data-mm-emotion]');

  var history = [];
  var currentQuestion = '';
  var busy = false;

  function showStep(name) {
    Object.keys(steps).forEach(function (k) {
      if (steps[k]) steps[k].hidden = k !== name;
    });
  }

  function showStatus(msg) {
    if (!statusBox) return;
    if (!msg) {
      statusBox.hidden = true;
      statusBox.textContent = '';
      return;
    }
    statusBox.textContent = msg;
    statusBox.hidden = false;
  }

  function showEmotion(em) {
    if (!emotionBox) return;
    if (!em || !em.label || em.dominant === 'neutral') {
      emotionBox.hidden = true;
      emotionBox.textContent = '';
      return;
    }
    while (emotionBox.firstChild) emotionBox.removeChild(emotionBox.firstChild);
    var label = document.createElement('strong');
    label.textContent = 'Detected signal: ' + em.label + (em.confidence ? ' (' + em.confidence + '%)' : '');
    emotionBox.appendChild(label);
    if (em.cta && em.route) {
      emotionBox.appendChild(document.createTextNode(' · '));
      var link = document.createElement('a');
      link.href = 'index.php?action=' + encodeURIComponent(em.route);
      link.textContent = em.cta;
      emotionBox.appendChild(link);
    }
    emotionBox.hidden = false;
  }

  function showDistress(msg) {
    if (!distressBox) return;
    if (msg && distressText) distressText.textContent = msg;
    distressBox.hidden = false;
    distressBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function selectedRadio(name, fallback) {
    var el = root.querySelector('input[name="' + name + '"]:checked');
    return el ? el.value : fallback;
  }

  function syncRecipient() {
    if (recipientInput) recipientInput.value = selectedRadio('mm_recipient', 'parent');
  }

  function fmt(template, a, b) {
    return String(template || '').replace('{1}', String(a)).replace('{2}', String(b));
  }

  function postForm(url, data) {
    var fd = new FormData();
    fd.append('csrf_token', cfg.csrf || '');
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (res) { return res.json(); });
  }

  function buildPlainLetter(pairs) {
    var rec = selectedRadio('mm_recipient', 'parent');
    var greeting = rec === 'friend'
      ? (S.draftGreetingFriend || 'Hey,')
      : (rec === 'professional' ? (S.draftGreetingProfessional || 'Hello,') : (S.draftGreetingParent || 'Dear Mom / Dad,'));
    var parts = [greeting, ''];
    pairs.forEach(function (p) {
      if (p.a && p.a.trim() !== '') {
        parts.push(p.a.trim());
        parts.push('');
      }
    });
    parts.push(S.draftClosing || 'Thank you for taking the time to read this.');
    return parts.join('\n');
  }

  function openFallback() {
    syncRecipient();
    showStep('fallback');
  }

  function askNext(answer, skip) {
    if (busy) return;
    if (!consentBox || !consentBox.checked) {
      showStatus(S.consentRequired || 'Please tick the consent box before starting with AI.');
      return;
    }
    busy = true;
    showStatus(S.thinking || 'Thinking…');

    var nextHistory = history.slice();
    if (currentQuestion) {
      nextHistory.push({ q: currentQuestion, a: skip ? '' : answer });
    }

    postForm(cfg.stepUrl, {
      consent: '1',
      recipient: selectedRadio('mm_recipient', 'parent'),
      goal: selectedRadio('mm_goal', 'listen'),
      answer: skip ? '' : answer,
      skip: skip ? '1' : '0',
      history: JSON.stringify(nextHistory)
    }).then(function (res) {
      busy = false;
      if (res && res.distress) {
        showStatus('');
        showDistress(res.message);
        return;
      }
      if (res && res.fallback) {
        showStatus(res.message || S.aiFallbackNote);
        openFallback();
        return;
      }
      if (!res || !res.ok) {
        showStatus((res && res.message) || S.errorGeneric);
        return;
      }
      showStatus('');
      history = nextHistory;
      if (res.done) {
        requestDraft('');
        return;
      }
      currentQuestion = res.question || '';
      if (questionEl) questionEl.textContent = currentQuestion;
      if (progressLabel) progressLabel.textContent = fmt(S.questionLabel || 'Question {1} of {2}', res.step || history.length + 1, cfg.maxQuestions || 6);
      if (answerEl) { answerEl.value = ''; answerEl.focus(); }
      if (draftNowBtn) draftNowBtn.hidden = !res.canDraft;
      showStep('interview');
    }).catch(function () {
      busy = false;
      showStatus(S.aiFallbackNote || S.errorGeneric);
      openFallback();
    });
  }

  function requestDraft(rewrite) {
    if (busy) return;
    if (!consentBox || !consentBox.checked) {
      showStatus(S.consentRequired || 'Please tick the consent box before starting with AI.');
      return;
    }
    busy = true;
    showStatus(rewrite ? (S.rewriting || 'Adjusting the tone…') : (S.drafting || 'Writing your letter…'));

    postForm(cfg.draftUrl, {
      consent: '1',
      recipient: selectedRadio('mm_recipient', 'parent'),
      goal: selectedRadio('mm_goal', 'listen'),
      rewrite: rewrite || '',
      body: bodyEl ? bodyEl.value : '',
      history: JSON.stringify(history)
    }).then(function (res) {
      busy = false;
      if (res && res.distress) {
        showStatus('');
        showDistress(res.message);
        return;
      }
      if (res && res.fallback) {
        showStatus(res.message || S.aiFallbackNote);
        syncRecipient();
        if (!rewrite && bodyEl && !bodyEl.value.trim()) {
          bodyEl.value = buildPlainLetter(history);
        }
        showStep('editor');
        return;
      }
      if (!res || !res.ok) {
        showStatus((res && res.message) || S.errorGeneric);
        return;
      }
      showStatus((res && res.status) ? res.status : '');
      syncRecipient();
      if (bodyEl) bodyEl.value = res.body || '';
      if (res.emotion) showEmotion(res.emotion);
      showStep('editor');
    }).catch(function () {
      busy = false;
      showStatus(S.aiFallbackNote || S.errorGeneric);
      syncRecipient();
      if (!rewrite && bodyEl && !bodyEl.value.trim()) {
        bodyEl.value = buildPlainLetter(history);
      }
      showStep('editor');
    });
  }

  var startBtn = root.querySelector('[data-mm-start]');
  if (startBtn) {
    startBtn.addEventListener('click', function () {
      history = [];
      currentQuestion = '';
      if (distressBox) distressBox.hidden = true;
      askNext('', true);
    });
  }

  var useFormBtn = root.querySelector('[data-mm-use-form]');
  if (useFormBtn) {
    useFormBtn.addEventListener('click', function () {
      if (distressBox) distressBox.hidden = true;
      showStatus('');
      openFallback();
    });
  }

  var nextBtn = root.querySelector('[data-mm-next]');
  if (nextBtn) {
    nextBtn.addEventListener('click', function () {
      var ans = answerEl ? answerEl.value.trim() : '';
      if (!ans) {
        showStatus(S.needAnswer || 'Write a short answer, or click Skip to move on.');
        return;
      }
      askNext(ans, false);
    });
  }

  var skipBtn = root.querySelector('[data-mm-skip]');
  if (skipBtn) {
    skipBtn.addEventListener('click', function () {
      askNext('', true);
    });
  }

  if (draftNowBtn) {
    draftNowBtn.addEventListener('click', function () {
      var ans = answerEl ? answerEl.value.trim() : '';
      if (currentQuestion && ans) {
        history.push({ q: currentQuestion, a: ans });
        currentQuestion = '';
      }
      requestDraft('');
    });
  }

  var buildFallbackBtn = root.querySelector('[data-mm-build-fallback]');
  if (buildFallbackBtn) {
    buildFallbackBtn.addEventListener('click', function () {
      var pairs = [];
      var inputs = root.querySelectorAll('[data-mm-fq]');
      inputs.forEach(function (ta) {
        var idx = Number(ta.getAttribute('data-mm-fq'));
        pairs.push({
          q: (cfg.fallbackQuestions && cfg.fallbackQuestions[idx]) || '',
          a: ta.value.trim()
        });
      });
      syncRecipient();
      if (bodyEl) bodyEl.value = buildPlainLetter(pairs);
      showStatus('');
      showStep('editor');
    });
  }

  root.querySelectorAll('[data-mm-rewrite]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var mode = btn.getAttribute('data-mm-rewrite') || '';
      if (!bodyEl || !bodyEl.value.trim()) {
        showStatus(S.emptyLetter || 'Write or draft a letter first.');
        return;
      }
      requestDraft(mode);
    });
  });

  root.querySelectorAll('[data-mm-reset]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      history = [];
      currentQuestion = '';
      showStatus('');
      showStep('setup');
    });
  });

  var copyBtn = root.querySelector('[data-mm-copy]');
  if (copyBtn && bodyEl) {
    copyBtn.addEventListener('click', function () {
      copyText(bodyEl.value, function (ok) {
        showStatus(ok ? (S.copied || 'Copied.') : (S.copyFail || 'Select the text and copy it.'));
      });
    });
  }

  var dlBtn = root.querySelector('[data-mm-download]');
  if (dlBtn && bodyEl) {
    dlBtn.addEventListener('click', function () {
      if (!bodyEl.value.trim()) {
        showStatus(S.emptyLetter || 'Write or draft a letter first.');
        return;
      }
      downloadText('mes-mots-letter.txt', bodyEl.value);
    });
  }
})();
