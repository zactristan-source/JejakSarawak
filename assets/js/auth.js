/* Client-side validation (mirrors includes/validation.php; the SERVER remains the authority). */
(() => {
  const STATES = ['Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis','Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','Kuala Lumpur','Labuan','Putrajaya'];
  const len = s => [...s].length;
  const normPhone = s => (s.trim().startsWith('+60') ? '0' + s.trim().slice(3) : s.trim());

  const pwChecks = pw => ({
    len: len(pw) >= 10 && len(pw) <= 64,
    upper: /\p{Lu}/u.test(pw), lower: /\p{Ll}/u.test(pw),
    digit: /\d/.test(pw), special: /[^\p{L}\p{N}\s]/u.test(pw),
  });

  const rules = {
    full_name: v => { v = v.trim(); if (!v) return 'Full name is required.';
      if (len(v) < 3 || len(v) > 100) return 'Full name must be 3–100 characters.';
      if (!/^[\p{L} '\-.@/]+$/u.test(v) || !/\p{L}/u.test(v)) return "Full name may contain only letters, spaces and ' - . @ /"; return null; },
    email: v => { v = v.trim(); if (!v) return 'Email address is required.';
      if (len(v) > 100) return 'Email address must be at most 100 characters.';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Enter a valid email address.'; return null; },
    phone: v => { if (!v.trim()) return 'Contact number is required.';
      return /^01\d{8,9}$/.test(normPhone(v)) ? null : 'Enter a Malaysian mobile number: 01 followed by 8–9 digits (e.g. 0128765432 or +60128765432).'; },
    address: v => { v = v.trim(); if (!v) return 'Delivery address is required.';
      return (len(v) < 10 || len(v) > 200) ? 'Delivery address must be 10–200 characters.' : null; },
    postcode: v => { v = v.trim(); if (!v) return 'Postcode is required.'; return /^\d{5}$/.test(v) ? null : 'Postcode must be exactly 5 digits.'; },
    city: v => { v = v.trim(); if (!v) return 'City is required.'; return len(v) < 2 || len(v) > 100 ? 'City must be 2–100 characters.' : null; },
    state: v => !v ? 'Please select a state.' : (STATES.includes(v) ? null : 'Please choose a state from the list.'),
    password: v => { const c = pwChecks(v);
      if (!c.len) return 'Password must be 10–64 characters.';
      const m = []; if (!c.upper) m.push('an uppercase letter'); if (!c.lower) m.push('a lowercase letter');
      if (!c.digit) m.push('a number'); if (!c.special) m.push('a special character');
      return m.length ? 'Password must include ' + m.join(', ') + '.' : null; },
    password_confirm: (v, f) => !v ? 'Please confirm your password.' : (v !== f.elements.password.value ? 'Passwords do not match.' : null),
    current_password: v => v ? null : 'Current password is required.',
  };
  // On the sign-in form we only require presence (never reveal password rules to attackers).
  const loginRules = { email: rules.email, password: v => v ? null : 'Password is required.' };

  function show(input, msg) {
    const out = document.getElementById('err-' + input.name);
    if (!out) return;
    out.textContent = msg || ''; out.hidden = !msg;
    input.setAttribute('aria-invalid', msg ? 'true' : 'false');
  }

  document.querySelectorAll('form[data-auth-form]').forEach(form => {
    const set = form.dataset.authForm === 'login' ? loginRules : rules;
    const check = input => { const r = set[input.name]; if (!r || input.readOnly) return null; const m = r(input.value, form); show(input, m); return m; };

    form.querySelectorAll('input, select').forEach(i => {
      i.addEventListener('blur', () => check(i));
      i.addEventListener('input', () => { if (i.getAttribute('aria-invalid') === 'true') check(i); });
    });

    const pw = form.elements.password, list = document.getElementById('pw-checklist');
    if (pw && list && form.dataset.authForm !== 'login') {
      pw.addEventListener('input', () => { const c = pwChecks(pw.value);
        list.querySelectorAll('li').forEach(li => li.classList.toggle('ok', !!c[li.dataset.check])); });
    }

    form.querySelectorAll('input[type=password]').forEach(i => {       // show/hide password
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'pw-toggle'; b.textContent = 'Show'; b.setAttribute('aria-label', 'Show password');
      b.addEventListener('click', () => { const s = i.type === 'password'; i.type = s ? 'text' : 'password'; b.textContent = s ? 'Hide' : 'Show'; });
      i.insertAdjacentElement('afterend', b);
    });

    form.addEventListener('submit', ev => {
      let first = null;
      form.querySelectorAll('input, select').forEach(i => { if (check(i) && !first) first = i; });
      if (first) { ev.preventDefault(); first.focus(); return; }
      const btn = form.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; btn.textContent = 'Please wait…'; }
    });
  });
})();
