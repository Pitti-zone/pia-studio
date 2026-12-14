// Retour visuel : désactive le bouton et affiche un chargement à l'envoi
document.addEventListener('submit', function (event) {
    var form = event.target;
    // Envoi annulé (ex. erreur détectée par login.js) : on ne touche à rien
    if (event.defaultPrevented) return;
    // Les recherches (GET) restent rapides, on ne touche qu'aux envois (POST)
    if (form.method.toLowerCase() !== 'post') return;

    var button = form.querySelector('button[type="submit"]');
    if (button) {
        button.disabled = true;
        if (button.classList.contains('btn-primary')) {
            button.classList.add('is-loading'); // rond violet => spinner
        } else {
            button.textContent = 'Envoi…';
        }
    }
});

// Toast affiché par le serveur : on le masque après 4 secondes
var serverToast = document.querySelector('.toast.is-visible');
if (serverToast) {
    setTimeout(function () { serverToast.classList.remove('is-visible'); }, 4000);
}

// Recherche avec délai de déclenchement : la liste se met à jour
// 400 ms après la dernière frappe (pas une requête à chaque lettre)
document.querySelectorAll('input[data-auto-search]').forEach(function (input) {
    var timer = null;
    var lastValue = input.value;

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            if (input.value.trim() === lastValue.trim()) return; // rien n'a changé
            var page = input.form.querySelector('input[name="page"]');
            if (page) page.value = 1; // nouvelle recherche : retour page 1
            input.form.submit();
        }, 400);
    });

    // Après le rechargement, on garde le curseur à la fin du texte tapé
    if (input.value !== '') {
        input.focus();
        input.setSelectionRange(input.value.length, input.value.length);
    }
});

// Filtres : la liste se met à jour dès qu'on change un statut, une date ou une catégorie
document.querySelectorAll('[data-auto-submit]').forEach(function (field) {
    field.addEventListener('change', function () {
        var page = field.form.querySelector('input[name="page"]');
        if (page) page.value = 1;
        field.form.submit();
    });
    // Validation côté client (formulaires marqués data-validate).
// Elle reprend les règles du serveur (required, maxlength, min, max, pattern…)
// pour prévenir plus tôt. Le serveur revérifie TOUT de toute façon.
(function () {
    function messageFor(el) {
        var v = el.validity;
        if (v.valueMissing) return 'Ce champ est obligatoire.';
        if (el.dataset.error && (v.patternMismatch || v.typeMismatch)) return el.dataset.error;
        if (v.typeMismatch && el.type === 'email') return 'Adresse email invalide.';
        if (v.tooShort) return 'Au moins ' + el.minLength + ' caractères.';
        if (v.tooLong) return 'Au maximum ' + el.maxLength + ' caractères.';
        if (v.badInput || v.stepMismatch) return 'Nombre entier attendu.';
        if (v.rangeUnderflow) return 'La valeur minimale est ' + el.min + '.';
        if (v.rangeOverflow) return 'La valeur maximale est ' + el.max + '.';
        if (v.customError) return el.validationMessage;
        return 'Valeur invalide.';
    }

    // Affiche (ou efface) l'erreur dans le bloc .field du design
    function showError(el, message) {
        var field = el.closest('.field');
        var text = field && field.querySelector('.field__error-text');
        if (field) field.classList.toggle('is-invalid', message !== '');
        if (text) text.textContent = message;
        el.setAttribute('aria-invalid', message ? 'true' : 'false');
        return Boolean(field && text);
    }

    // Message général en haut du formulaire (erreurs sans emplacement dédié)
    function showSummary(form, message) {
        var box = form.querySelector('[data-client-summary]');
        if (!message) { if (box) box.remove(); return; }
        if (!box) {
            box = document.createElement('p');
            box.className = 'alert alert--error';
            box.setAttribute('role', 'alert');
            box.setAttribute('data-client-summary', '');
            form.prepend(box);
        }
        box.textContent = message;
    }

    function validate(form) {
        var firstInvalid = null;
        var summary = '';

        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            if (el.type === 'hidden' || el.disabled) return;

            // Confirmation de mot de passe : doit être identique au champ cité
            if (el.dataset.match) {
                var other = form.querySelector('[name="' + el.dataset.match + '"]');
                el.setCustomValidity(other && other.value !== el.value ? 'Les deux mots de passe ne sont pas identiques.' : '');
            }

            var message = el.checkValidity() ? '' : messageFor(el);
            var shown = showError(el, message);
            if (message && !shown && !summary) summary = message;
            if (message && !firstInvalid) firstInvalid = el;
        });

        // Commande : au moins une ligne avec un produit
        if (form.hasAttribute('data-min-lines')) {
            var chosen = Array.prototype.some.call(form.querySelectorAll('select[name="product_id[]"]'), function (s) {
                return s.value !== '';
            });
            if (!chosen) {
                summary = summary || 'Ajoutez au moins une ligne (un produit).';
                firstInvalid = firstInvalid || form.querySelector('select[name="product_id[]"]');
            }
        }

        showSummary(form, summary);
        if (firstInvalid) firstInvalid.focus();
        return firstInvalid === null;
    }

    // Phase de capture : on valide AVANT le script qui désactive le bouton
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.hasAttribute('data-validate')) return;
        if (!validate(form)) event.preventDefault();
    }, true);

    // L'erreur d'un champ disparaît dès qu'on le corrige
    document.addEventListener('input', function (event) {
        var el = event.target;
        if (!el.form || !el.form.hasAttribute('data-validate')) return;
        if (el.getAttribute('aria-invalid') === 'true' && el.checkValidity()) showError(el, '');
    });
})();

});