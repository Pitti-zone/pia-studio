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
});