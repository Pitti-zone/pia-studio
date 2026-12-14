/* =========================================================================
   Pia Studio — perte de connexion
   - Bandeau quand le navigateur passe hors ligne (et quand la connexion revient)
   - Envoi d'un formulaire POST bloqué si le serveur est injoignable :
     message clair + bouton « Réessayer », rien n'est perdu
   - Saisie conservée (sessionStorage) et restaurée si la page est rechargée
   - Les doublons à la ré-émission sont bloqués côté serveur par FormToken
   ========================================================================= */
(function () {
  'use strict';

  var body = document.body;
  var messages = {
    offline: 'Vous êtes hors ligne. Votre saisie est conservée.',
    failed: 'L’envoi n’a pas abouti (connexion perdue). Votre saisie est conservée.',
    retry: 'Réessayer',
    back: 'Connexion rétablie.',
    restored: 'Votre saisie précédente a été restaurée.'
  };
  try {
    var fromServer = JSON.parse(body.getAttribute('data-net-messages') || '{}');
    for (var k in fromServer) { messages[k] = fromServer[k]; }
  } catch (e) { /* on garde les messages par défaut */ }

  var PREFIX = 'pia-draft:';
  var PING_URL = '/assets/js/network.js';
  var PING_TIMEOUT = 5000;
  var pendingForm = null;      // formulaire bloqué, renvoyé par « Réessayer »
  var pendingSubmitter = null;

  /* ---------- Stockage (sessionStorage peut être indisponible) ---------- */
  var store = {
    get: function (key) { try { return JSON.parse(sessionStorage.getItem(key)); } catch (e) { return null; } },
    set: function (key, value) { try { sessionStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* ignoré */ } },
    remove: function (key) { try { sessionStorage.removeItem(key); } catch (e) { /* ignoré */ } }
  };

  /* ---------- Bandeau ---------- */
  var banner = document.createElement('div');
  banner.className = 'net-banner';
  banner.setAttribute('role', 'alert');
  banner.hidden = true;
  banner.innerHTML =
    '<svg class="icon" aria-hidden="true"><use href="#i-alert"/></svg>' +
    '<span class="net-banner__text"></span>' +
    '<button type="button" class="net-banner__retry"></button>';
  body.appendChild(banner);

  var bannerText = banner.querySelector('.net-banner__text');
  var retryButton = banner.querySelector('.net-banner__retry');
  retryButton.textContent = messages.retry;

  function showBanner(text) {
    bannerText.textContent = text;
    banner.hidden = false;
    body.classList.add('is-offline');
  }

  function hideBanner() {
    banner.hidden = true;
    body.classList.remove('is-offline');
  }

  function toast(text) {
    if (window.Pia && typeof window.Pia.toast === 'function') {
      window.Pia.toast(text);
    }
  }

  window.addEventListener('offline', function () { showBanner(messages.offline); });
  window.addEventListener('online', function () {
    hideBanner();
    toast(messages.back);
  });
  if (!navigator.onLine) { showBanner(messages.offline); }

  /* ---------- Le serveur répond-il ? ---------- */
  function ping() {
    if (!navigator.onLine) { return Promise.resolve(false); }

    var controller = window.AbortController ? new AbortController() : null;
    var timer = setTimeout(function () { if (controller) controller.abort(); }, PING_TIMEOUT);

    return fetch(PING_URL + '?ping=' + Date.now(), {
      method: 'GET',
      cache: 'no-store',
      signal: controller ? controller.signal : undefined
    }).then(function (response) {
      clearTimeout(timer);
      return response.ok;
    }).catch(function () {
      clearTimeout(timer);
      return false;
    });
  }

  /* ---------- Brouillons des formulaires POST ---------- */
  function isPost(form) {
    return form && form.method && form.method.toLowerCase() === 'post';
  }

  function draftKey(form) {
    return PREFIX + location.pathname + '|' + (form.getAttribute('action') || location.pathname);
  }

  // Champs sauvegardés : pas de mot de passe, pas de champ caché (jeton CSRF, FormToken…), pas de fichier
  function savableFields(form) {
    return Array.prototype.filter.call(form.elements, function (el) {
      if (!el.name || el.disabled) return false;
      var type = (el.type || '').toLowerCase();
      return ['password', 'hidden', 'file', 'submit', 'button', 'reset'].indexOf(type) === -1;
    });
  }

  function saveDraft(form) {
    var data = {};
    savableFields(form).forEach(function (el) {
      data[el.name] = data[el.name] || [];
      var type = (el.type || '').toLowerCase();
      data[el.name].push(type === 'checkbox' || type === 'radio' ? (el.checked ? el.value : null) : el.value);
    });
    store.set(draftKey(form), data);
  }

  function restoreDraft(form) {
    var data = store.get(draftKey(form));
    if (!data) return false;

    var seen = {};
    var changed = false;
    savableFields(form).forEach(function (el) {
      var values = data[el.name];
      if (!values) return;
      var i = seen[el.name] = (seen[el.name] === undefined ? 0 : seen[el.name] + 1);
      if (i >= values.length) return;

      var type = (el.type || '').toLowerCase();
      if (type === 'checkbox' || type === 'radio') {
        var checked = values[i] !== null;
        if (el.checked !== checked) { el.checked = checked; changed = true; }
      } else if (values[i] !== null && el.value !== values[i]) {
        el.value = values[i];
        changed = true;
      }
    });
    return changed;
  }

  var restoredAny = false;
  Array.prototype.forEach.call(document.forms, function (form) {
    if (!isPost(form) || form.hasAttribute('data-no-draft')) return;
    if (restoreDraft(form)) restoredAny = true;
  });
  if (restoredAny) { setTimeout(function () { toast(messages.restored); }, 300); }

  document.addEventListener('input', function (event) {
    var form = event.target.form;
    if (isPost(form) && !form.hasAttribute('data-no-draft')) saveDraft(form);
  });
  document.addEventListener('change', function (event) {
    var form = event.target.form;
    if (isPost(form) && !form.hasAttribute('data-no-draft')) saveDraft(form);
  });

  /* ---------- Envoi : on vérifie la connexion avant de partir ---------- */
  // Phase de capture : s'exécute après la validation (app.js) et avant le spinner
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!isPost(form) || event.defaultPrevented) return;

    // Deuxième passage après la vérification : on laisse partir
    if (form.dataset.netChecked === '1') {
      delete form.dataset.netChecked;
      store.remove(draftKey(form)); // envoyé : le brouillon n'est plus utile
      return;
    }

    event.preventDefault();
    var submitter = event.submitter || null;

    ping().then(function (ok) {
      if (!ok) {
        saveDraft(form);
        pendingForm = form;
        pendingSubmitter = submitter;
        showBanner(navigator.onLine ? messages.failed : messages.offline);
        return;
      }
      hideBanner();
      send(form, submitter);
    });
  }, true);

  function send(form, submitter) {
    form.dataset.netChecked = '1';
    if (typeof form.requestSubmit === 'function') {
      // requestSubmit relance la validation et garde le bouton cliqué
      form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
    } else {
      store.remove(draftKey(form));
      form.submit();
    }
  }

  retryButton.addEventListener('click', function () {
    retryButton.disabled = true;
    ping().then(function (ok) {
      retryButton.disabled = false;
      if (!ok) {
        showBanner(navigator.onLine ? messages.failed : messages.offline);
        return;
      }
      hideBanner();
      if (pendingForm) {
        var form = pendingForm;
        var submitter = pendingSubmitter;
        pendingForm = pendingSubmitter = null;
        send(form, submitter);
      } else {
        toast(messages.back);
      }
    });
  });
})();
