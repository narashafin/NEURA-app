/**
 * NEURA — auth.js
 * Menangani form login & register:
 *  - Validasi client-side sebelum kirim ke server
 *  - Fetch API (AJAX) ke backend PHP
 *  - Loading state pada tombol
 *  - Tampil alert sukses / error
 *  - Password strength meter (halaman register)
 */

'use strict';

/* ── Utilities ──────────────────────────────────────────────── */

/**
 * Tampilkan alert di dalam container
 * @param {HTMLElement} box  - container alert
 * @param {string} msg       - pesan
 * @param {'success'|'error'} type
 */
function showAlert(box, msg, type = 'error') {
  const icon = type === 'success' ? '✅' : '⚠️';
  box.innerHTML = `<div class="alert-${type}">${icon} ${msg}</div>`;
  box.classList.remove('hidden');
}

/** Sembunyikan alert */
function hideAlert(box) {
  box.classList.add('hidden');
  box.innerHTML = '';
}

/** Set loading state pada tombol submit */
function setLoading(btn, textEl, spinnerEl, loading) {
  btn.disabled = loading;
  textEl.classList.toggle('hidden', loading);
  spinnerEl.classList.toggle('hidden', !loading);
}

/** Tampilkan / sembunyikan pesan error field */
function fieldError(errEl, msg) {
  errEl.textContent = msg;
  errEl.classList.toggle('hidden', !msg);
}

/* ── Password strength meter ──────────────────────────────── */
function checkStrength(pw) {
  let score = 0;
  if (pw.length >= 8)           score++;
  if (/[A-Z]/.test(pw))        score++;
  if (/[a-z]/.test(pw))        score++;
  if (/[0-9]/.test(pw))        score++;
  if (/[^A-Za-z0-9]/.test(pw)) score++;  // karakter spesial bonus

  if (score <= 2) return { level: 'weak',   label: 'Lemah',  width: '33%' };
  if (score <= 3) return { level: 'fair',   label: 'Cukup',  width: '66%' };
  return               { level: 'strong', label: 'Kuat',   width: '100%' };
}

/* ─────────────────────────────────────────────────────────────
   LOGIN FORM
   ───────────────────────────────────────────────────────────── */
const loginForm = document.getElementById('loginForm');
if (loginForm) {
  const alertBox   = document.getElementById('alertBox');
  const submitBtn  = document.getElementById('submitBtn');
  const btnText    = document.getElementById('btnText');
  const btnSpinner = document.getElementById('btnSpinner');
  const emailInput = document.getElementById('email');
  const passInput  = document.getElementById('password');
  const emailErr   = document.getElementById('emailError');
  const passErr    = document.getElementById('passError');
  const togglePass = document.getElementById('togglePass');

  // Toggle visibilitas password
  togglePass.addEventListener('click', () => {
    const isText = passInput.type === 'text';
    passInput.type = isText ? 'password' : 'text';
  });

  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideAlert(alertBox);

    // ── Validasi client-side ──
    let valid = true;

    const email = emailInput.value.trim();
    const pass  = passInput.value;

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      fieldError(emailErr, 'Masukkan alamat email yang valid.');
      valid = false;
    } else {
      fieldError(emailErr, '');
    }

    if (!pass) {
      fieldError(passErr, 'Password tidak boleh kosong.');
      valid = false;
    } else {
      fieldError(passErr, '');
    }

    if (!valid) return;

    // ── Kirim ke server ──
    setLoading(submitBtn, btnText, btnSpinner, true);

    try {
      const formData = new FormData(loginForm);
      const res      = await fetch('php/login.php', {
        method: 'POST',
        body: formData,
      });

      const data = await res.json();

      if (data.success) {
        showAlert(alertBox, data.message, 'success');
        // Redirect setelah animasi singkat
        setTimeout(() => {
          window.location.href = data.redirect || 'dashboard.php';
        }, 700);
      } else {
        showAlert(alertBox, data.message, 'error');
        setLoading(submitBtn, btnText, btnSpinner, false);
      }
    } catch {
      showAlert(alertBox, 'Gagal terhubung ke server. Periksa koneksi kamu.', 'error');
      setLoading(submitBtn, btnText, btnSpinner, false);
    }
  });
}

/* ─────────────────────────────────────────────────────────────
   REGISTER FORM
   ───────────────────────────────────────────────────────────── */
const registerForm = document.getElementById('registerForm');
if (registerForm) {
  const alertBox      = document.getElementById('alertBox');
  const submitBtn     = document.getElementById('submitBtn');
  const btnText       = document.getElementById('btnText');
  const btnSpinner    = document.getElementById('btnSpinner');
  const nameInput     = document.getElementById('full_name');
  const emailInput    = document.getElementById('email');
  const passInput     = document.getElementById('password');
  const confirmInput  = document.getElementById('confirm_password');
  const nameErr       = document.getElementById('nameError');
  const emailErr      = document.getElementById('emailError');
  const passErr       = document.getElementById('passError');
  const confirmErr    = document.getElementById('confirmError');
  const strengthBar   = document.getElementById('strengthBar');
  const strengthLabel = document.getElementById('strengthLabel');
  const togglePass    = document.getElementById('togglePass');
  const toggleConfirm = document.getElementById('toggleConfirm');

  // Toggle password visibility
  togglePass.addEventListener('click', () => {
    passInput.type = passInput.type === 'text' ? 'password' : 'text';
  });
  toggleConfirm.addEventListener('click', () => {
    confirmInput.type = confirmInput.type === 'text' ? 'password' : 'text';
  });

  // Live strength meter
  passInput.addEventListener('input', () => {
    const pw = passInput.value;
    if (!pw) {
      strengthBar.style.width = '0';
      strengthLabel.textContent = '';
      return;
    }
    const { level, label, width } = checkStrength(pw);
    strengthBar.className = 'h-full rounded-full transition-all duration-300';
    strengthBar.classList.add(level);
    strengthBar.style.width = width;
    strengthLabel.textContent = `Kekuatan: ${label}`;
    strengthLabel.style.color = level === 'weak' ? '#ef4444' : level === 'fair' ? '#f59e0b' : '#10b981';
  });

  registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideAlert(alertBox);

    let valid = true;

    const name    = nameInput.value.trim();
    const email   = emailInput.value.trim();
    const pass    = passInput.value;
    const confirm = confirmInput.value;

    // Validasi nama
    if (name.length < 2) {
      fieldError(nameErr, 'Nama lengkap minimal 2 karakter.');
      valid = false;
    } else { fieldError(nameErr, ''); }

    // Validasi email
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      fieldError(emailErr, 'Masukkan alamat email yang valid.');
      valid = false;
    } else { fieldError(emailErr, ''); }

    // Validasi password
    if (pass.length < 8) {
      fieldError(passErr, 'Password minimal 8 karakter.');
      valid = false;
    } else if (!/[A-Z]/.test(pass) || !/[a-z]/.test(pass) || !/[0-9]/.test(pass)) {
      fieldError(passErr, 'Harus ada huruf besar, huruf kecil, dan angka.');
      valid = false;
    } else { fieldError(passErr, ''); }

    // Konfirmasi
    if (pass !== confirm) {
      fieldError(confirmErr, 'Konfirmasi password tidak cocok.');
      valid = false;
    } else { fieldError(confirmErr, ''); }

    if (!valid) return;

    setLoading(submitBtn, btnText, btnSpinner, true);

    try {
      const formData = new FormData(registerForm);
      const res      = await fetch('php/register.php', {
        method: 'POST',
        body: formData,
      });

      const data = await res.json();

      if (data.success) {
        showAlert(alertBox, data.message, 'success');
        setTimeout(() => {
          window.location.href = data.redirect || 'dashboard.php';
        }, 800);
      } else {
        showAlert(alertBox, data.message, 'error');
        setLoading(submitBtn, btnText, btnSpinner, false);
      }
    } catch {
      showAlert(alertBox, 'Gagal terhubung ke server. Periksa koneksi kamu.', 'error');
      setLoading(submitBtn, btnText, btnSpinner, false);
    }
  });
}
