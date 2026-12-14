/* ==========================================================
   Pia Studio — Login (maquette, sans backend)
   Validation, affichage du mot de passe, Verr. Maj,
   chargement simulé puis redirection.
   ========================================================== */
(() => {
  'use strict';

  const $ = (sel, ctx = document) => ctx.querySelector(sel);

  const form = $('#loginForm');
  if (!form) return;

  const card      = $('#loginCard');
  const email     = $('#email');
  const password  = $('#password');
  const toggle    = $('#togglePassword');
  const remember  = $('#remember');
  const submitBtn = $('#submitBtn');
  const capsHint  = $('#password-caps');
  const formAlert = $('#formAlert');

  const STORAGE_KEY = 'pia_remember_email';
  const toast = (msg) => window.Pia?.toast(msg);

  /* ---------- Règles de validation ---------- */
  const rules = {
    email(value) {
      const v = value.trim();
      if (!v) return 'Veuillez saisir votre adresse e-mail.';
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) return 'Cette adresse e-mail ne semble pas valide.';
      return '';
    },
    password(value) {
      if (!value) return 'Veuillez saisir votre mot de passe.';
      if (value.length < 8) return 'Le mot de passe doit contenir au moins 8 caractères.';
      return '';
    },
  };

  const touched = new Set();

  function validateField(input) {
    const message = rules[input.name](input.value);
    const field = input.closest('.field');
    field.classList.toggle('is-invalid', Boolean(message));
    field.classList.toggle('is-valid', !message && input.value !== '');
    field.querySelector('.field__error-text').textContent = message;
    input.setAttribute('aria-invalid', String(Boolean(message)));
    return !message;
  }

  [email, password].forEach((input) => {
    input.addEventListener('blur', () => {
      if (input.value !== '') touched.add(input.name);
      if (touched.has(input.name)) validateField(input);
    });
    input.addEventListener('input', () => {
      if (formAlert) formAlert.hidden = true;
      if (touched.has(input.name)) validateField(input);
    });
  });

  /* ---------- Afficher / masquer le mot de passe ---------- */
  toggle.addEventListener('click', () => {
    const visible = password.type === 'text';
    password.type = visible ? 'password' : 'text';
    toggle.setAttribute('aria-pressed', String(!visible));
    toggle.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
    password.focus();
  });

  /* ---------- Verr. Maj ---------- */
  const checkCaps = (e) => {
    if (typeof e.getModifierState !== 'function') return;
    capsHint.classList.toggle('is-visible', e.getModifierState('CapsLock'));
  };
  password.addEventListener('keydown', checkCaps);
  password.addEventListener('keyup', checkCaps);
  password.addEventListener('blur', () => capsHint.classList.remove('is-visible'));

  /* ---------- Se souvenir de moi ---------- */
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved && !email.value) {
      email.value = saved;
      remember.checked = true;
    }
  } catch (_) { /* stockage indisponible */ }

  function persistEmail() {
    try {
      if (remember.checked) localStorage.setItem(STORAGE_KEY, email.value.trim());
      else localStorage.removeItem(STORAGE_KEY);
    } catch (_) { /* ignore */ }
  }

  function shake() {
    if (window.Pia?.reduceMotion) return;
    card.classList.remove('is-shaking');
    void card.offsetWidth;
    card.classList.add('is-shaking');
  }

  /* ---------- Envoi (simulé) ---------- */
  form.addEventListener('submit', (e) => {
    e.preventDefault();

    touched.add('email');
    touched.add('password');
    const okEmail = validateField(email);
    const okPassword = validateField(password);

    if (!okEmail || !okPassword) {
      (okEmail ? password : email).focus();
      shake();
      return;
    }

    submitBtn.classList.add('is-loading');
    submitBtn.setAttribute('aria-busy', 'true');

    // Maquette : on simule la réponse du serveur.
    // Sous Flight : remplacer par un fetch(form.action, { method: 'POST', ... }).
    setTimeout(() => {
      persistEmail();
      submitBtn.classList.remove('is-loading');
      submitBtn.classList.add('is-success');
      submitBtn.removeAttribute('aria-busy');
      toast('Connexion réussie. Bienvenue chez Pia Studio !');
      setTimeout(() => { window.location.href = 'clients.php'; }, 1200);
    }, 1300);
  });

  /* ---------- Connexions sociales ---------- */
  document.querySelectorAll('[data-provider]').forEach((btn) => {
    btn.addEventListener('click', () => toast(`Connexion via ${btn.dataset.provider} : à brancher plus tard.`));
  });
})();
