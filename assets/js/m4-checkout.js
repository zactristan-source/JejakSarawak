
const form = document.querySelector('#checkout-form');
const message = document.querySelector('#checkout-message');

// Validation rules for each delivery field.
const rules = {
  fullName: {
    check: value =>
      value.length >= 3 &&
      value.length <= 100 &&
      /^[\p{L} .@/'-]+$/u.test(value),
    error: 'Enter a valid name (3-100 characters, permitted characters only).'
  },
  
  phone: {
    check: value =>
      /^(?:01\d{8,9}|\+601\d{8,9})$/.test(
        value.replace(/[\s-]/g, '')
      ),
    error: 'Please enter a valid Malaysian mobile number.'
  },

  address: {
    check: value =>
      value.length >= 10 && value.length <= 200,
   error: 'Delivery address must contain 10-200 characters.'
  },

  postcode: {
    check: value => /^\d{5}$/.test(value),
    error: 'Postcode must contain exactly 5 digits.'
  },

  city: {
    check: value => /^[\p{L} ]+$/u.test(value),
    error: 'City must contain letters and spaces only.'
  },

  state: {
    check: value =>
      value !== '' &&
      Array.from(form.elements.state.options).some(
        option => option.value === value
      ),
    error: 'Please select a state.'
  }
};

// Validate one individual field.
function validateField(fieldName) {
  const field = form.elements[fieldName];
  const rule = rules[fieldName];
  const value = field.value.trim();

  let feedback = document.getElementById(
    fieldName + '-feedback'
  );

  // Create feedback below the field if it does not exist.
  if (!feedback) {
    feedback = document.createElement('div');
    feedback.id = fieldName + '-feedback';
    field.insertAdjacentElement('afterend', feedback);
  }

  const isValid = rule.check(value);

  field.classList.toggle('field-invalid', !isValid);
  field.classList.toggle('field-valid', isValid);

  field.setAttribute('aria-invalid', String(!isValid));
  field.setAttribute('aria-describedby', feedback.id);

  feedback.className = isValid
    ? 'field-feedback valid'
    : 'field-feedback invalid';

  feedback.textContent = isValid
    ? 'Valid'
    : rule.error;

  return isValid;
}

// Validate whenever the customer changes a field.
Object.keys(rules).forEach(fieldName => {
  const field = form.elements[fieldName];

  field.addEventListener('input', () => {
    validateField(fieldName);
    message.textContent = '';
    message.className = 'message';
  });

  field.addEventListener('blur', () => {
    validateField(fieldName);
  });
});

// Handle checkout form submission.
form.addEventListener('submit', event => {
  event.preventDefault();

  message.className = 'message';
  message.textContent = '';

  let allValid = true;
  let firstInvalid = null;

  // Validate every field before payment.
  Object.keys(rules).forEach(fieldName => {
    if (!validateField(fieldName)) {
      allValid = false;

      if (!firstInvalid) {
        firstInvalid = form.elements[fieldName];
      }
    }
  });

  // Stop payment if any field is invalid.
  if (!allValid) {
    message.textContent =
      'Please correct the highlighted fields above.';
    message.classList.add('error');
    firstInvalid.focus();
    return;
  }

  // Dummy payment simulation.
  const scenario = form.querySelector(
    'input[name="scenario"]:checked'
  ).value;

  if (scenario === 'failure') {
    message.textContent =
      'Demo: payment failed. No order was created or stock deducted.';
    message.classList.add('error');
  } else {
    message.textContent =
      'Demo: simulated payment succeeded. No order or email was actually created. Backend integration is still required.';
    message.classList.add('ok');
  }
});
