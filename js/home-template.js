// Scripts of the public pages (home, about, explore...)

var header = document.getElementById('hd');
var burger = header.querySelector('.burger');

// Header with a shadow when we scroll
window.addEventListener('scroll', function () {
  header.classList.toggle('scrolled', window.scrollY > 10);
}, { passive: true });

// Open or close the mobile menu
function setMenu(open) {
  header.classList.toggle('open', open);
  burger.setAttribute('aria-expanded', open);
  if (open) {
    burger.setAttribute('aria-label', 'Close menu');
    burger.textContent = '✕';
  } else {
    burger.setAttribute('aria-label', 'Open menu');
    burger.textContent = '☰';
  }
}

burger.onclick = function () {
  setMenu(!header.classList.contains('open'));
};

// Blocks appear with an animation when they come on the screen
var observer = new IntersectionObserver(function (entries) {
  for (var i = 0; i < entries.length; i++) {
    if (entries[i].isIntersecting) {
      entries[i].target.classList.add('in');
      observer.unobserve(entries[i].target);
    }
  }
}, { threshold: 0.15 });

var revealBlocks = document.querySelectorAll('.reveal,.journey');
for (var i = 0; i < revealBlocks.length; i++) {
  observer.observe(revealBlocks[i]);
}

// All the clicks of the page
document.addEventListener('click', function (event) {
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

  // button that opens a modal window
  var opener = event.target.closest('[data-open]');
  if (opener) {
    event.preventDefault();
    var modal = document.getElementById(opener.dataset.open);
    modal.classList.add('open');
    modal.querySelector('textarea,input,button').focus();
    return;
  }

  // close the modal (X button, or click outside the box)
  if (event.target.closest('.modal-x') || event.target.classList.contains('modal')) {
    event.target.closest('.modal').classList.remove('open');
  }
});

// Escape key: close the modals and the menu
window.addEventListener('keydown', function (event) {
  if (event.key === 'Escape') {
    var openModals = document.querySelectorAll('.modal.open');
    for (var i = 0; i < openModals.length; i++) {
      openModals[i].classList.remove('open');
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
    button.textContent = choice[2] + ' →';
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
