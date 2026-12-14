/* ==========================================================
   Pia Studio — Script commun à toutes les pages
   - Tracker souris (point + anneau)
   - Lumière au survol des éléments .glow
   - Halo de fond qui suit la souris
   - Toast : window.Pia.toast('message')
   - Menu latéral mobile, menus déroulants, [data-toast]
   ========================================================== */
(() => {
  'use strict';

  const root = document.documentElement;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---------- Toast ---------- */
  const toast = document.getElementById('toast');
  const toastText = document.getElementById('toastText');
  let toastTimer;

  function showToast(message, duration = 3200) {
    if (!toast) return;
    toastText.textContent = message;
    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('is-visible'), duration);
  }

  // Petite API partagée avec les scripts des pages
  window.Pia = { toast: showToast, reduceMotion };

  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-toast]');
    if (!trigger) return;
    if (trigger.tagName === 'A') e.preventDefault();
    showToast(trigger.dataset.toast);
  });

  /* ---------- Souris : tracker, glow, halo ---------- */
  if (finePointer && !reduceMotion) {
    const cursor = document.getElementById('cursor');
    const bgCursor = document.getElementById('bgCursor');
    const INTERACTIVE = 'a, button, [role="button"], label, select, summary, .glow, .chip, [data-dropzone]';
    const TEXT = 'input:not([type="checkbox"]):not([type="radio"]):not([type="file"]), textarea';

    let mouseX = -100;
    let mouseY = -100;
    let ringX = mouseX;
    let ringY = mouseY;
    let haloX = window.innerWidth / 2;
    let haloY = window.innerHeight / 2;
    let target = null;
    let pending = false;

    // Pose --mx / --my sur l'élément survolé et tous ses parents .glow
    function updateGlow() {
      pending = false;
      root.style.setProperty('--gx', `${mouseX}px`);
      root.style.setProperty('--gy', `${mouseY}px`);

      let el = target && target.closest ? target.closest('.glow') : null;
      while (el) {
        const rect = el.getBoundingClientRect();
        el.style.setProperty('--mx', `${mouseX - rect.left}px`);
        el.style.setProperty('--my', `${mouseY - rect.top}px`);
        el = el.parentElement ? el.parentElement.closest('.glow') : null;
      }
    }

    window.addEventListener('pointermove', (e) => {
      mouseX = e.clientX;
      mouseY = e.clientY;
      target = e.target;

      if (cursor) {
        cursor.classList.add('is-visible');
        cursor.classList.toggle('is-text', Boolean(target.closest(TEXT)));
        cursor.classList.toggle('is-hover', !target.closest(TEXT) && Boolean(target.closest(INTERACTIVE)));
      }
      if (bgCursor) bgCursor.classList.add('is-active');

      if (!pending) {
        pending = true;
        requestAnimationFrame(updateGlow);
      }
    }, { passive: true });

    document.addEventListener('pointerleave', () => {
      cursor?.classList.remove('is-visible');
      bgCursor?.classList.remove('is-active');
    });

    window.addEventListener('pointerdown', () => cursor?.classList.add('is-down'));
    window.addEventListener('pointerup', () => cursor?.classList.remove('is-down'));

    // Boucle d'animation : l'anneau et le halo suivent avec un retard (lerp)
    (function loop() {
      ringX += (mouseX - ringX) * 0.2;
      ringY += (mouseY - ringY) * 0.2;
      haloX += (mouseX - haloX) * 0.06;
      haloY += (mouseY - haloY) * 0.06;

      if (cursor) {
        cursor.style.setProperty('--dx', `${mouseX}px`);
        cursor.style.setProperty('--dy', `${mouseY}px`);
        cursor.style.setProperty('--rx', `${ringX}px`);
        cursor.style.setProperty('--ry', `${ringY}px`);
      }
      if (bgCursor) {
        bgCursor.style.setProperty('--x', `${haloX}px`);
        bgCursor.style.setProperty('--y', `${haloY}px`);
      }
      requestAnimationFrame(loop);
    })();
  }

  /* ---------- Menu latéral (mobile) ---------- */
  const body = document.body;

  document.querySelectorAll('[data-sidebar-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      body.classList.add('sidebar-open');
      btn.setAttribute('aria-expanded', 'true');
    });
  });

  document.querySelectorAll('[data-sidebar-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      body.classList.remove('sidebar-open');
      document.querySelector('[data-sidebar-open]')?.setAttribute('aria-expanded', 'false');
    });
  });

  /* ---------- Menus déroulants ---------- */
  function closeDropdowns(except) {
    document.querySelectorAll('.dropdown.is-open').forEach((dd) => {
      if (dd === except) return;
      dd.classList.remove('is-open');
      dd.querySelector('[data-dropdown-toggle]')?.setAttribute('aria-expanded', 'false');
    });
  }

  document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-dropdown-toggle]');

    if (toggle) {
      const dropdown = toggle.closest('.dropdown');
      const willOpen = !dropdown.classList.contains('is-open');
      closeDropdowns(dropdown);

      if (willOpen) {
        // Ouvre vers le haut si le menu sortirait de l'écran
        const spaceBelow = window.innerHeight - toggle.getBoundingClientRect().bottom;
        dropdown.classList.toggle('is-up', spaceBelow < 240);
      }

      dropdown.classList.toggle('is-open', willOpen);
      toggle.setAttribute('aria-expanded', String(willOpen));
      if (willOpen) dropdown.querySelector('[role="menuitem"]')?.focus({ preventScroll: true });
      return;
    }

    if (!e.target.closest('.dropdown__menu')) closeDropdowns();
    else closeDropdowns(); // un choix ferme le menu
  });

  /* ---------- Clavier : Échap, Ctrl+K ---------- */
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeDropdowns();
      body.classList.remove('sidebar-open');
    }

    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      const search = document.querySelector('[data-global-search]');
      if (search) {
        e.preventDefault();
        search.focus();
      }
    }
  });
})();
