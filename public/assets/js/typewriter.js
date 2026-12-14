/* ==========================================================
   Pia Studio — Typewriter
   Fait défiler une liste de mots avec un effet machine à écrire.

   HTML :
   <span class="typewriter" data-typewriter='["éclat","passion"]'>
     avec <span class="typewriter__text">éclat</span><span class="typewriter__caret"></span>.
   </span>

   Options (attributs data-*, facultatifs) :
   data-type-speed="75"  data-delete-speed="40"  data-hold="1900"  data-shuffle
   ========================================================== */
(() => {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  function shuffle(list, keepFirst) {
    const head = keepFirst ? [list[0]] : [];
    const rest = keepFirst ? list.slice(1) : list.slice();
    for (let i = rest.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random() * (i + 1));
      [rest[i], rest[j]] = [rest[j], rest[i]];
    }
    return head.concat(rest);
  }

  async function run(root) {
    const target = root.querySelector('.typewriter__text');
    let words;

    try {
      words = JSON.parse(root.dataset.typewriter || '[]');
    } catch (_) {
      return;
    }
    if (!target || words.length < 2) return;

    if ('shuffle' in root.dataset) words = shuffle(words, true);

    const typeSpeed   = Number(root.dataset.typeSpeed)   || 75;
    const deleteSpeed = Number(root.dataset.deleteSpeed) || 40;
    const hold        = Number(root.dataset.hold)        || 1900;

    // Array.from gère correctement les caractères accentués
    let index = 0;

    // Mouvement réduit : on change simplement de mot, sans animation
    if (reduceMotion) {
      setInterval(() => {
        index = (index + 1) % words.length;
        target.textContent = words[index];
      }, hold + 1000);
      return;
    }

    await wait(hold);

    while (true) {
      // Effacer
      root.classList.add('is-typing');
      let chars = Array.from(target.textContent);
      while (chars.length) {
        chars.pop();
        target.textContent = chars.join('');
        await wait(deleteSpeed);
      }

      await wait(250);

      // Taper le mot suivant
      index = (index + 1) % words.length;
      const next = Array.from(words[index]);
      for (let i = 1; i <= next.length; i++) {
        target.textContent = next.slice(0, i).join('');
        await wait(typeSpeed + Math.random() * 40); // léger rythme humain
      }

      root.classList.remove('is-typing');
      await wait(hold);
    }
  }

  document.querySelectorAll('[data-typewriter]').forEach(run);
})();
