// Scripts used on the user pages and the back office

// Hide the loading spinner when the page is loaded
window.addEventListener('load', function () {
  var spinner = document.querySelector('#spinner');
  if (spinner) {
    spinner.classList.add('done');
    setTimeout(function () {
      spinner.remove();
    }, 400);
  }
});

// Open / close the menu on mobile
var navToggle = document.querySelector('[data-nav-toggle]');
if (navToggle) {
  navToggle.addEventListener('click', function () {
    document.querySelector('.header').classList.toggle('open');
  });
}

// Open / close the sidebar of the back office
var sidebarToggle = document.querySelector('[data-sidebar-toggle]');
if (sidebarToggle) {
  sidebarToggle.addEventListener('click', function () {
    document.querySelector('#sidebar').classList.toggle('open');
  });
}

// Links "coming soon" do nothing
var soonLinks = document.querySelectorAll('a.soon');
for (var i = 0; i < soonLinks.length; i++) {
  soonLinks[i].addEventListener('click', function (event) {
    event.preventDefault();
  });
}

// Ask a confirmation before sending some forms (delete...)
var confirmForms = document.querySelectorAll('form[data-confirm]');
for (var i = 0; i < confirmForms.length; i++) {
  confirmForms[i].addEventListener('submit', function (event) {
    if (!window.confirm(this.getAttribute('data-confirm'))) {
      event.preventDefault();
    }
  });
}

// Ask a confirmation before clicking some buttons
var confirmButtons = document.querySelectorAll('[data-confirm-btn]');
for (var i = 0; i < confirmButtons.length; i++) {
  confirmButtons[i].addEventListener('click', function (event) {
    if (!window.confirm(this.getAttribute('data-confirm-btn'))) {
      event.preventDefault();
    }
  });
}

// Change the role of a user directly from the list
var autoSelects = document.querySelectorAll('select[data-autosubmit]');
for (var i = 0; i < autoSelects.length; i++) {
  autoSelects[i].addEventListener('change', function () {
    if (window.confirm('Changer le rôle de cet utilisateur ?')) {
      this.form.requestSubmit();
    } else {
      window.location.reload();
    }
  });
}

// Button "Voir / Cacher" to show the password
var passwordButtons = document.querySelectorAll('[data-pw-toggle]');
for (var i = 0; i < passwordButtons.length; i++) {
  passwordButtons[i].addEventListener('click', function () {
    var input = this.parentNode.querySelector('input');
    if (input.type === 'password') {
      input.type = 'text';
      this.textContent = 'Cacher';
    } else {
      input.type = 'password';
      this.textContent = 'Voir';
    }
  });
}

// Bar that shows if the password is strong
var passwordInput = document.querySelector('input[data-strength]');
var strengthBar = document.querySelector('#strength i');
if (passwordInput && strengthBar) {
  passwordInput.addEventListener('input', function () {
    var value = passwordInput.value;
    var score = 0;
    if (value.length >= 8) {
      score++;
    }
    if (/[a-z]/.test(value) && /[A-Z]/.test(value)) {
      score++;
    }
    if (/\d/.test(value)) {
      score++;
    }
    if (/[^A-Za-z0-9]/.test(value) || value.length >= 12) {
      score++;
    }
    var colors = ['#b3392f', '#b3392f', '#D79B69', '#8EB7A0', '#2e7d4f'];
    strengthBar.style.width = (score * 25) + '%';
    strengthBar.style.background = colors[score];
  });
}

// Show the "professional" fields only for a professional account
var proFields = document.querySelector('[data-pro-fields]');
if (proFields) {
  var updateProFields = function () {
    var radio = document.querySelector('input[data-type-switch]:checked');
    var roleSelect = document.querySelector('[data-role-select]');
    var isPro = false;
    if (radio) {
      isPro = radio.value === 'professional';
    } else if (roleSelect) {
      isPro = roleSelect.value === 'professional';
    }
    proFields.hidden = !isPro;
  };

  var typeRadios = document.querySelectorAll('input[data-type-switch]');
  for (var i = 0; i < typeRadios.length; i++) {
    typeRadios[i].addEventListener('change', updateProFields);
  }
  var roleSelect = document.querySelector('[data-role-select]');
  if (roleSelect) {
    roleSelect.addEventListener('change', updateProFields);
  }
  updateProFields();
}
