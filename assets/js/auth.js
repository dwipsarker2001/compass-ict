// COMPASS ICT — auth.js : client-side validation for login/register.
// This is only a convenience — the server (includes/auth.php) re-validates everything.

document.addEventListener('DOMContentLoaded', () => {

  const showError = (field, msg) => {
    let err = field.parentElement.querySelector('.field-error');
    if (!err) {
      err = document.createElement('small');
      err.className = 'field-error';
      err.style.color = '#B5231C';
      err.style.fontSize = '.8rem';
      err.style.display = 'block';
      err.style.marginTop = '5px';
      field.parentElement.appendChild(err);
    }
    err.textContent = msg;
    field.style.borderColor = '#B5231C';
  };
  const clearError = (field) => {
    const err = field.parentElement.querySelector('.field-error');
    if (err) err.remove();
    field.style.borderColor = '';
  };

  const loginForm = document.querySelector('#loginForm');
  if (loginForm) {
    loginForm.addEventListener('submit', (e) => {
      const email = loginForm.querySelector('[name=email]');
      const pass = loginForm.querySelector('[name=password]');
      clearError(email); clearError(pass);
      let ok = true;
      if (!/^\S+@\S+\.\S+$/.test(email.value.trim())) { showError(email, 'সঠিক ইমেইল দিন'); ok = false; }
      if (pass.value === '') { showError(pass, 'পাসওয়ার্ড দিন'); ok = false; }
      if (!ok) e.preventDefault();   // valid → the form posts to the server normally
    });
  }

  const normalizeMobile = (v) => {
    const bn = '০১২৩৪৫৬৭৮৯';
    v = v.replace(/[০-৯]/g, (d) => bn.indexOf(d)).replace(/[\s\-()]/g, '');
    if (v.startsWith('+880')) v = '0' + v.slice(4);
    else if (v.startsWith('880')) v = '0' + v.slice(3);
    return v;
  };

  const regForm = document.querySelector('#registerForm');
  if (regForm) {
    regForm.addEventListener('submit', (e) => {
      let ok = true;
      const f = (n) => regForm.querySelector('[name=' + n + ']');
      const name = f('full_name'), email = f('email'), mobile = f('mobile'), level = f('level');
      const pass = f('password'), confirm = f('confirm_password');
      [name, email, mobile, level, pass, confirm].forEach(clearError);

      if (name.value.trim().length < 3) { showError(name, 'পুরো নাম লিখুন'); ok = false; }
      if (!/^\S+@\S+\.\S+$/.test(email.value.trim())) { showError(email, 'সঠিক ইমেইল দিন'); ok = false; }
      if (!/^01[3-9]\d{8}$/.test(normalizeMobile(mobile.value))) { showError(mobile, 'সঠিক মোবাইল নম্বর দিন (01XXXXXXXXX)'); ok = false; }
      if (!level.value) { showError(level, 'একাডেমিক লেভেল নির্বাচন করুন'); ok = false; }
      if (pass.value.length < 8 || !/[A-Za-z]/.test(pass.value) || !/\d/.test(pass.value)) {
        showError(pass, 'কমপক্ষে ৮ অক্ষর, একটি ইংরেজি অক্ষর ও একটি সংখ্যা দিন'); ok = false;
      }
      if (confirm.value !== pass.value) { showError(confirm, 'পাসওয়ার্ড মিলছে না'); ok = false; }
      if (!ok) e.preventDefault();
    });
  }
});
