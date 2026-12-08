// Retour visuel : désactive le bouton et affiche "Envoi…" au clic
document.addEventListener('submit', function (event) {
    var form = event.target;
    // Les recherches (GET) restent rapides, on ne touche qu'aux envois (POST)
    if (form.method.toLowerCase() !== 'post') return;

    var button = form.querySelector('button[type="submit"]');
    if (button) {
        button.disabled = true;
        button.textContent = 'Envoi…';
    }
});