// Scripts of the public pages (home, about, explore...)

document.documentElement.classList.add('js');
var reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

var header = document.getElementById('hd');
var burger = header.querySelector('.burger');

// Thin reading line under the header
var meter = document.createElement('span');
meter.className = 'scroll-meter';
meter.setAttribute('aria-hidden', 'true');
header.appendChild(meter);

// Hero headline: each word rises in turn (screen readers still read the whole sentence)
var heroTitle = document.querySelector('.hero2 h1');
if (heroTitle && !reduceMotion) {
  heroTitle.setAttribute('aria-label', heroTitle.textContent.trim());
  var words = heroTitle.textContent.trim().split(/\s+/);
  heroTitle.textContent = '';
  words.forEach(function (word, n) {
    var span = document.createElement('span');
    span.className = 'w';
    span.setAttribute('aria-hidden', 'true');
    span.style.setProperty('--w', n);
    span.textContent = word;
    heroTitle.append(span, n < words.length - 1 ? ' ' : '');
  });
}

// Everything that depends on the scroll position, updated once per frame
var ticking = false;
function onScroll() {
  ticking = false;
  var y = window.scrollY;
  header.classList.toggle('scrolled', y > 10);
  var max = document.documentElement.scrollHeight - innerHeight;
  meter.style.setProperty('--read', max > 0 ? Math.min(1, y / max) : 0);

}
window.addEventListener('scroll', function () {
  if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
}, { passive: true });
window.addEventListener('resize', onScroll);
onScroll();

// Open or close the mobile menu
function setMenu(open) {
  header.classList.toggle('open', open);
  burger.setAttribute('aria-expanded', open);
  document.documentElement.classList.toggle('menu-on', open);
  burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
}

burger.onclick = function () {
  setMenu(!header.classList.contains('open'));
};

// Blocks appear with an animation when they come on the screen
var observer = new IntersectionObserver(function (entries) {
  for (var i = 0; i < entries.length; i++) {
    // shown when it comes on the screen, hidden again when it leaves,
    // so the entrance plays every time the reader scrolls to it
    entries[i].target.classList.toggle('in', entries[i].isIntersecting);
  }
}, { threshold: 0.15, rootMargin: '0px 0px -6% 0px' });

var revealBlocks = document.querySelectorAll('.reveal,.journey,.journey2,.j-step,.pick button');
// blocks that sit side by side appear one after the other
for (var i = 0; i < revealBlocks.length; i++) {
  var siblings = revealBlocks[i].parentElement.querySelectorAll(':scope > .reveal, :scope > button');
  var index = Array.prototype.indexOf.call(siblings, revealBlocks[i]);
  if (index > 0) revealBlocks[i].style.setProperty('--d', Math.min(index, 6) * 0.1 + 's');
}
for (var i = 0; i < revealBlocks.length; i++) {
  observer.observe(revealBlocks[i]);
}

// All the clicks of the page
document.addEventListener('click', function (event) {
  // button that opens a modal window (checked first: some of these are links)
  var opener = event.target.closest('[data-open]');
  if (opener) {
    var target = document.getElementById(opener.dataset.open);
    if (target) {
      event.preventDefault();
      openModal(target, opener);
      return;
    }
  }

  var link = event.target.closest('a[href]');

  // link to another page of the site: small fade animation before leaving
  if (link && !link.target && !link.getAttribute('href').includes('#') && link.origin === location.origin
      && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
    event.preventDefault();
    document.body.classList.add('leaving');
    setTimeout(function () {
      location.href = link.href;
    }, 250);
    return;
  }

  // click on a link of the menu: close the menu
  if (link && header.classList.contains('open')) {
    setMenu(false);
  }


  // close the modal (X button, or click outside the box)
  if (event.target.closest('.modal-x') || event.target.classList.contains('modal')) {
    closeModal(event.target.closest('.modal'));
  }
});

// Escape key: close the modals and the menu
window.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    var openModals = document.querySelectorAll('.modal.open');
    for (var i = 0; i < openModals.length; i++) {
      closeModal(openModals[i]);
    }
    setMenu(false);
  }
});

// Back button of the browser: remove the fade
window.addEventListener('pageshow', function () {
  document.body.classList.remove('leaving');
});

// "What do you need?" buttons
var nextSteps = {
  understand: ['Understanding is a good place to start. A few guided questions can help you put words on what you are going through.', 'smart-orientation', 'Go to Smart Orientation'],
  talk: ['You deserve to be heard. Emotional & Social Support is a place to listen, share and feel less alone, at your own pace.', 'emotional-support', 'Go to Emotional & Social Support'],
  help: ['Supporting someone starts with listening without judgment. Prevention & Education explains how to approach that conversation.', 'prevention', 'Read the guides']
};
var nextOut = document.getElementById('next-out');
var choiceButtons = document.querySelectorAll('[data-choice]');
for (var i = 0; i < choiceButtons.length; i++) {
  choiceButtons[i].onclick = function () {
    var clicked = this;
    var choice = nextSteps[clicked.dataset.choice];

    for (var k = 0; k < choiceButtons.length; k++) {
      choiceButtons[k].setAttribute('aria-pressed', choiceButtons[k] === clicked);
    }

    nextOut.innerHTML = '';
    var paragraph = document.createElement('p');
    paragraph.textContent = choice[0];
    var button = document.createElement('a');
    button.className = 'btn btn-primary';
    button.href = 'index.php?action=info&page=' + choice[1];
    button.textContent = choice[2];
    nextOut.append(paragraph, button);
    nextOut.hidden = false;
  };
}

// Small quiz "myth or fact"
var quiz = document.getElementById('quiz');
if (quiz) {
  var answerButtons = quiz.querySelectorAll('[data-ans]');
  for (var i = 0; i < answerButtons.length; i++) {
    answerButtons[i].onclick = function () {
      var text = 'Not quite, it is a myth. ';
      if (this.dataset.ans === 'myth') {
        text = 'Correct, it is a myth. ';
      }
      quiz.querySelector('.fb').textContent = text + 'Asking for help takes courage. It is a strength, not a weakness.';
    };
  }
}

// Demo forms: only show the result
var demoForms = document.querySelectorAll('form[data-proto]');
for (var i = 0; i < demoForms.length; i++) {
  demoForms[i].addEventListener('submit', function (event) {
    event.preventDefault();
    this.querySelector('.proto-result').hidden = false;
  });
}

// Time capsule: a message saved in the browser for a future date
var capsuleForm = document.getElementById('capsule-form');
if (capsuleForm) {
  // the date must be tomorrow or later
  var tomorrow = new Date(Date.now() + 86400000);
  capsuleForm.date.min = tomorrow.toISOString().slice(0, 10);

  capsuleForm.onsubmit = function (event) {
    event.preventDefault();
    var error = document.getElementById('capsule-error');
    document.getElementById('capsule-ok').hidden = true;

    if (!capsuleForm.msg.value.trim() || !capsuleForm.date.value || capsuleForm.date.value < capsuleForm.date.min) {
      error.textContent = 'Enter a message and a future date.';
      error.hidden = false;
      return;
    }
    error.hidden = true;

    try {
      var capsules = JSON.parse(localStorage.getItem('khotwa_capsules') || '[]');
      capsules.push({ msg: capsuleForm.msg.value, date: capsuleForm.date.value });
      localStorage.setItem('khotwa_capsules', JSON.stringify(capsules));
    } catch (e) {
      error.textContent = 'Unable to save in this browser.';
      error.hidden = false;
      return;
    }

    capsuleForm.reset();
    document.getElementById('capsule-ok').hidden = false;
  };
}

// Open / close a modal window, and give the focus back to the button that opened it
var lastOpener = null;
function openModal(modal, opener) {
  lastOpener = opener || null;
  modal.classList.add('open');
  document.documentElement.classList.add('modal-on');
  var first = modal.querySelector('input:not([type=hidden]),textarea,button');
  if (first) setTimeout(function () { first.focus(); }, 60);
}
function closeModal(modal) {
  if (!modal || !modal.classList.contains('open')) return;
  modal.classList.remove('open');
  document.documentElement.classList.remove('modal-on');
  if (lastOpener) lastOpener.focus();
}

// Sign-in window: keep the keyboard inside it while it is open
document.addEventListener('keydown', function (event) {
  var modal = document.querySelector('.modal.open');
  if (!modal || event.key !== 'Tab') return;
  var items = modal.querySelectorAll('a[href],button,input:not([type=hidden]),textarea');
  var first = items[0], last = items[items.length - 1];
  if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
  else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
});

// Show / hide the password
var pwButtons = document.querySelectorAll('[data-pw-show]');
for (var i = 0; i < pwButtons.length; i++) {
  pwButtons[i].onclick = function () {
    var input = document.getElementById(this.getAttribute('aria-controls'));
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    this.textContent = show ? 'Hide' : 'Show';
  };
}

// Sign-in form: say what is missing before sending
var signinForm = document.querySelector('.signin-form');
if (signinForm) {
  signinForm.addEventListener('submit', function (event) {
    var error = signinForm.querySelector('.signin-error');
    var email = signinForm.email.value.trim();
    var message = '';
    if (!email || !signinForm.password.value) {
      message = 'Enter your email and password.';
    } else if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
      message = 'Enter a valid email address.';
    }
    if (message) {
      event.preventDefault();
      error.textContent = message;
      error.hidden = false;
      signinForm.classList.remove('shake');
      void signinForm.offsetWidth;
      signinForm.classList.add('shake');
      return;
    }
    error.hidden = true;

    // check the login in the background so a mistake keeps the visitor in the window
    if (!window.fetch) return;
    event.preventDefault();
    var submit = signinForm.querySelector('.signin-submit');
    submit.classList.add('is-busy');
    fetch(signinForm.action, {
      method: 'POST',
      body: new FormData(signinForm),
      credentials: 'same-origin',
      headers: { 'X-Khotwa-Signin': '1' }
    }).then(function (response) {
      return response.json();
    }).then(function (answer) {
      if (answer.ok) {
        submit.classList.add('is-done');
        location.href = answer.redirect || 'index.php?action=dashboard';
        return;
      }
      submit.classList.remove('is-busy');
      showSigninError(answer.errors && answer.errors.length ? answer.errors.join(' ') : 'Login failed. Please try again.');
      signinForm.password.value = '';
      signinForm.password.focus();
    }).catch(function () {
      // something went wrong with the background check: send the form the normal way
      submit.classList.remove('is-busy');
      HTMLFormElement.prototype.submit.call(signinForm);
    });
  });

  function showSigninError(message) {
    var error = signinForm.querySelector('.signin-error');
    error.textContent = message;
    error.hidden = false;
    signinForm.classList.remove('shake');
    void signinForm.offsetWidth;
    signinForm.classList.add('shake');
  }
}

// Visitor not logged in: every button of the page opens the sign-in window first
// (not the Sign up button, and not the buttons inside a window)
(function () {
  var signin = document.getElementById('signin');
  if (!signin) return;
  document.addEventListener('click', function (event) {
    var button = event.target.closest('.btn, button[data-open], a[href]');
    if (!button || button.closest('.modal')) return;
    // the buttons of a form on the page (sign up, log in...) do their own job
    if (button.closest('form')) return;
    var href = button.getAttribute('href') || '';
    if (/action=(register|forgot|reset)\b/.test(href)) return;
    // pages open to everyone (same list as index.php)
    if (/^index\.php\?action=info&page=(about|contact|privacy|recovery-journey)(#|$)/.test(href)) return;
    // plain links: only the ones that lead to another page of the site need an account
    if (!button.matches('.btn, button[data-open]')) {
      var m = href.match(/^index\.php\?action=([a-z_]+)/);
      if (!m || m[1] === 'home' || m[1] === 'logout') return;
    }
    event.preventDefault();
    event.stopPropagation();
    // after logging in, go where the button was going
    var next = '';
    if (href.indexOf('index.php?') === 0 && href.indexOf('action=login') === -1) {
      next = href;
    } else if (href.charAt(0) === '#' && href.length > 1) {
      next = (location.search || '?action=home').replace(/^\?/, 'index.php?') + href;
    } else if (button.dataset.open) {
      next = (location.search || '?action=home').replace(/^\?/, 'index.php?');
    }
    signin.querySelector('input[name=next]').value = next;
    openModal(signin, button);
  }, true);

  // sent back here after trying to open a page: open the window straight away
  if (signin.hasAttribute('data-autoopen')) {
    openModal(signin, null);
    if (history.replaceState) history.replaceState(null, '', 'index.php');
  }
})();

// Experience cards: the hover background follows the cursor
var xpCards = document.querySelectorAll('.xp-pair .xp');
for (var c = 0; c < xpCards.length; c++) {
  xpCards[c].addEventListener('pointermove', function (event) {
    var box = this.getBoundingClientRect();
    this.style.setProperty('--mx', (event.clientX - box.left) + 'px');
    this.style.setProperty('--my', (event.clientY - box.top) + 'px');
  });
}

// The warm light of the site background follows the cursor
var siteBg = document.querySelector('.site-bg');
if (siteBg && window.matchMedia('(hover:hover)').matches) {
  document.addEventListener('pointermove', function (event) {
    siteBg.style.setProperty('--ex-x', event.clientX + 'px');
    siteBg.style.setProperty('--ex-y', event.clientY + 'px');
    siteBg.classList.add('lit');
  }, { passive: true });
  document.documentElement.addEventListener('pointerleave', function () { siteBg.classList.remove('lit'); });
}

// Edit my profile: pick a KHOTWA icon or upload your own photo
var avDialog = document.querySelector('[data-avatar-dialog]');
var photoInput = document.querySelector('[data-photo-input]');
if (avDialog && photoInput) {
  var avPreview = document.querySelector('[data-photo-preview]');
  var avHint = document.querySelector('[data-photo-name]');
  var avIcon = document.querySelector('[data-avatar-icon]');
  var avUse = avDialog.querySelector('[data-avatar-use]');
  var avRemove = document.querySelector('input[name=remove_photo]');
  var avItems = Array.prototype.slice.call(avDialog.querySelectorAll('[data-avatar]'));
  var avPicked = null;
  var pickIcon = function (item) {
    avPicked = item;
    avItems.forEach(function (el) { el.setAttribute('aria-checked', el === item ? 'true' : 'false'); });
    avUse.disabled = !item;
  };
  document.querySelector('[data-open-avatars]').addEventListener('click', function () {
    pickIcon(avItems.filter(function (el) { return el.dataset.avatar === avIcon.value; })[0] || null);
    avDialog.showModal();
  });
  avItems.forEach(function (item) {
    item.addEventListener('click', function () { pickIcon(item); });
    item.addEventListener('dblclick', function () { pickIcon(item); avUse.click(); });
  });
  avDialog.querySelectorAll('[data-avatar-close]').forEach(function (button) {
    button.addEventListener('click', function () { avDialog.close(); });
  });
  avDialog.addEventListener('click', function (event) { if (event.target === avDialog) avDialog.close(); });
  avUse.addEventListener('click', function () {
    if (!avPicked) return;
    avIcon.value = avPicked.dataset.avatar;
    photoInput.value = '';
    if (avRemove) avRemove.checked = false;
    avPreview.src = avPicked.querySelector('img').src;
    avHint.textContent = 'Icon selected. Save to keep it.';
    avDialog.close();
  });
  avDialog.querySelector('[data-avatar-upload]').addEventListener('click', function () { photoInput.click(); });
  photoInput.addEventListener('change', function () {
    var file = photoInput.files && photoInput.files[0];
    if (!file) return;
    avIcon.value = '';
    if (avRemove) avRemove.checked = false;
    avHint.textContent = file.name + ' · save to keep it';
    if (avDialog.open) avDialog.close();
    if (/^image\/(jpeg|png|webp)$/.test(file.type)) {
      var reader = new FileReader();
      reader.onload = function () { avPreview.src = reader.result; };
      reader.readAsDataURL(file);
    }
  });
}

// Edit my profile: one section at a time, chosen with the tabs
var peTabs = document.querySelector('[data-pe-tabs]');
if (peTabs) {
  var peButtons = Array.prototype.slice.call(peTabs.querySelectorAll('[role=tab]'));
  var showPanel = function (id, focus) {
    peButtons.forEach(function (button) {
      var on = button.getAttribute('aria-controls') === id;
      button.setAttribute('aria-selected', on ? 'true' : 'false');
      button.tabIndex = on ? 0 : -1;
      document.getElementById(button.getAttribute('aria-controls')).hidden = !on;
      if (on && focus) button.focus();
    });
  };
  peButtons.forEach(function (button, i) {
    button.addEventListener('click', function () { showPanel(button.getAttribute('aria-controls'), false); });
    button.addEventListener('keydown', function (event) {
      var step = event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
      if (!step) return;
      event.preventDefault();
      var next = peButtons[(i + step + peButtons.length) % peButtons.length];
      showPanel(next.getAttribute('aria-controls'), true);
    });
  });
  var wanted = location.hash.slice(1);
  showPanel(document.getElementById(wanted) && peButtons.some(function (b) { return b.getAttribute('aria-controls') === wanted; }) ? wanted : peTabs.dataset.open, false);
}
