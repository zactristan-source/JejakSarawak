(() => {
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
    check: value =>
        value.length >= 1 &&
        value.length <= 100 &&
        /^[\p{L} ]+$/u.test(value),

    error: 'City must contain 1-100 characters, letters and spaces only.'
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


// Handle actual checkout submission.

const button = document.querySelector('#place-order');

let submitting = false;
let checkoutCompleted = false;

form.addEventListener('submit', async event => {

    event.preventDefault();

    // Prevent repeated submissions.
    if (submitting || checkoutCompleted || button.disabled) {
        return;
    }

    message.className = 'message';
    message.textContent = '';

    let allValid = true;
    let firstInvalid = null;

    // 1. Client-side delivery validation.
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

    // 2. Collect form data, including the CSRF token.
    const formData = new FormData(form);

    submitting = true;

    button.disabled = true;
    button.textContent = 'Processing...';

    try {

        // 3. Submit the checkout request.
        const response = await fetch(form.action, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        const result = await response.json();

        // 4. Handle validation or payment failure.
        if (!response.ok || result.success !== true) {

            if (result.errors) {

                Object.entries(result.errors).forEach(
                    ([fieldName, errorMessage]) => {
                        showServerError(
                            fieldName,
                            errorMessage
                        );
                    }
                );
            }

            message.textContent =
                result.message || 'Checkout failed.';

            message.classList.add('error');

            return;
        }

        // 5. Handle successful payment.
        checkoutCompleted = true;

        message.textContent =
            result.message +
            ' Order reference: ' +
            result.order_reference;

        message.classList.add('ok');

        button.textContent = 'Order placed';
        window.location.assign(
            'receipt.php?order_id=' +
            encodeURIComponent(result.order_id)
);

    } catch (error) {

        console.error(error);

        // The request may have reached the server.
        // Do not immediately submit another payment.
        checkoutCompleted = true;

        message.textContent =
            'Unable to confirm the checkout result. ' +
            'Please refresh and check your cart before retrying.';

        message.classList.add('error');

        button.textContent = 'Refresh page';

    } finally {

        submitting = false;

        // Allow retry only when checkout was not completed.
        if (!checkoutCompleted) {

            button.disabled = false;
            button.textContent = 'Place order';
        }
    }
});
})();