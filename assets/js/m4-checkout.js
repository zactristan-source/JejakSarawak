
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
    check: value =>
        /^\d{5}$/.test(value) &&
        value !== '00000',
    error: 'Please enter a valid 5-digit postcode.'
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

function showServerError(fieldName, errorMessage) {
    const field = form.elements[fieldName];

    if (!field) {
        return;
    }

    let feedback = document.getElementById(
        fieldName + '-feedback'
    );

    if (!feedback) {
        feedback = document.createElement('div');
        feedback.id = fieldName + '-feedback';
        field.insertAdjacentElement('afterend', feedback);
    }

    field.classList.remove('field-valid');
    field.classList.add('field-invalid');

    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', feedback.id);

    feedback.className = 'field-feedback invalid';
    feedback.textContent = errorMessage;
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

form.addEventListener('submit', async event => {
    event.preventDefault();

    message.className = 'message';
    message.textContent = '';

    let allValid = true;
    let firstInvalid = null;

    // 1. Client-side validation.
    Object.keys(rules).forEach(fieldName => {
        if (!validateField(fieldName)) {
            allValid = false;

            if (!firstInvalid) {
                firstInvalid = form.elements[fieldName];
            }
        }
    });

    if (!allValid) {
        message.textContent =
            'Please correct the highlighted fields above.';
        message.classList.add('error');
        firstInvalid.focus();
        return;
    }

    // 2. Collect form information.
    const formData = new FormData(form);
    const button = document.querySelector('#place-order');

    // 3. Show loading state.
    button.disabled = true;
    button.textContent = 'Processing...';

    try {
        // 4. Send POST request to PHP.
        const response = await fetch('process.php', {
            method: 'POST',
            body: formData
        });

        // 5. Read JSON response.
        const result = await response.json();

        // 6. Handle server-side validation errors.
        if (!response.ok || result.success !== true) {

            if (result.errors) {
                Object.entries(result.errors).forEach(
                    ([fieldName, errorMessage]) => {
                        showServerError(fieldName, errorMessage);
                    }
                );
            }

            message.textContent =
                result.message || 'Checkout validation failed.';

            message.classList.add('error');
            return;
        }

        // 7. Temporary dummy payment simulation.
        const scenario = formData.get('scenario');

        if (scenario === 'failure') {
            message.textContent =
                'Demo: payment failed. No order was created or stock deducted.';

            message.classList.add('error');

        } else {
            message.textContent =
                'Server validation passed. Dummy payment succeeded. No order has been created yet.';

            message.classList.add('ok');
        }

    } catch (error) {
        // 8. Handle network or unexpected response errors.
        console.error(error);

        message.textContent =
            'Unable to process checkout. Please try again.';

        message.classList.add('error');

    } finally {
        // 9. Restore the payment button.
        button.disabled = false;
        button.textContent = 'Simulate payment';
    }
});
