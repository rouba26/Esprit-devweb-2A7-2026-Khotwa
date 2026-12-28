// Checks the forms (with data-validate) before sending them
// The server checks everything again: this is only to help the user

var usernameRegex = /^[a-zA-Z0-9_\-]{3,50}$/;
var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
var phoneRegex = /^[0-9 +]{8,20}$/;
var timeRegex = /^([01]\d|2[0-3]):[0-5]\d$/;

// Shows (or removes) the error message under a field
// Returns true if there is no error
function setError(input, message) {
  // remove the old message
  var oldMessage = input.parentNode.querySelector(':scope > .field-error');
  if (!oldMessage && input.closest('.pw')) {
    oldMessage = input.closest('.pw').parentNode.querySelector(':scope > .field-error');
  }
  if (oldMessage) {
    oldMessage.remove();
  }

  if (message) {
    input.classList.add('invalid');
    var div = document.createElement('div');
    div.className = 'field-error';
    div.textContent = message;
    // for a password, put the message after the "Voir" button
    var place = input;
    if (input.closest('.pw')) {
      place = input.closest('.pw');
    }
    place.insertAdjacentElement('afterend', div);
    return false;
  }

  input.classList.remove('invalid');
  return true;
}

// Checks one field, returns true if it is OK
function checkField(form, input) {
  // hidden fields are not checked
  if (input.closest('[hidden]')) {
    return true;
  }

  var name = input.name;
  var value = input.value.trim();
  var message = '';

  if (name === 'password') {
    var optional = input.getAttribute('data-optional') === '1' && value === '';
    if (!optional) {
      if (value === '') {
        message = 'Please fill this in.';
      } else if (input.autocomplete === 'new-password') {
        if (input.value.length < 8 || input.value.length > 72) {
          message = '8 to 72 characters.';
        } else if (!/[A-Za-z]/.test(input.value) || !/\d/.test(input.value)) {
          message = 'At least one letter and one number.';
        }
      }
    }
  } else if (name === 'password_confirm') {
    var password = form.querySelector('[name=password]');
    if (value === '' || (password && password.value !== input.value)) {
      message = 'The two passwords do not match.';
    }
  } else if (name === 'username') {
    if (!usernameRegex.test(value)) {
      message = '3 to 50 characters: letters, numbers, _ or -.';
    }
  } else if (name === 'email') {
    if (value.length > 150 || !emailRegex.test(value)) {
      message = 'Invalid email address.';
    }
  } else if (name === 'telephone') {
    if (!phoneRegex.test(value)) {
      message = 'Invalid number.';
    }
  } else if (name === 'captcha') {
    if (!/^\d{1,3}$/.test(value)) {
      message = 'Answer with a number.';
    }
  } else if (name === 'horaire_debut' || name === 'horaire_fin') {
    if (value && !timeRegex.test(value)) {
      message = 'Use the format HH:MM.';
    }
  } else if (name === 'ville') {
    if (value.length < 2 || value.length > 100) {
      message = 'Please give a city.';
    }
  } else if (name === 'specialite') {
    if (value === '') {
      message = 'Choose a specialty.';
    }
  } else if (name === 'numero_ordre') {
    if (value.length < 3 || value.length > 50) {
      message = '3 characters minimum.';
    }
  } else if (name === 'description') {
    if (value.length > 500) {
      message = '500 characters maximum.';
    }
  } else if (name === 'photo') {
    if (input.files.length > 0) {
      var file = input.files[0];
      var goodType = file.type === 'image/jpeg' || file.type === 'image/png' || file.type === 'image/webp';
      if (file.size > 2 * 1024 * 1024 || !goodType) {
        message = 'JPG, PNG or WEBP photo, 2 MB at most.';
      }
    }
  } else if (name === 'old_password') {
    if (value === '') {
      message = 'Please fill this in.';
    }
  }

  return setError(input, message);
}

// All the fields of a form that we check
function getFields(form) {
  return form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea');
}

var formsToCheck = document.querySelectorAll('form[data-validate]');
for (var f = 0; f < formsToCheck.length; f++) {
  var form = formsToCheck[f];

  // check a field when the user leaves it
  var fields = getFields(form);
  for (var j = 0; j < fields.length; j++) {
    fields[j].addEventListener('blur', function () {
      checkField(this.form, this);
    });
  }

  // check all the fields before sending
  form.addEventListener('submit', function (event) {
    var theForm = this;
    var ok = true;
    var firstError = null;

    var allFields = getFields(theForm);
    for (var k = 0; k < allFields.length; k++) {
      if (!checkField(theForm, allFields[k])) {
        ok = false;
        if (firstError === null) {
          firstError = allFields[k];
        }
      }
    }

    // the end time must be after the start time
    var start = theForm.querySelector('[name=horaire_debut]');
    var end = theForm.querySelector('[name=horaire_fin]');
    if (ok && start && end && !start.closest('[hidden]') && start.value && end.value && start.value >= end.value) {
      setError(end, 'The end must be after the start.');
      ok = false;
      firstError = end;
    }

    if (!ok) {
      event.preventDefault();
      if (firstError) {
        firstError.focus();
      }
    }
  });
}
