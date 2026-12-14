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