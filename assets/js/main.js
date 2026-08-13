// ============================================================
// main.js - comportements généraux de l'interface
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

  // Confirmation avant toute suppression (attribut data-confirm sur les liens/boutons)
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      const message = el.getAttribute('data-confirm') || 'Confirmez-vous cette action ?';
      if (!confirm(message)) {
        e.preventDefault();
      }
    });
  });

  // Fermeture automatique des messages d'alerte après 5 secondes
  document.querySelectorAll('.alert-auto-dismiss').forEach(function (alertEl) {
    setTimeout(function () {
      const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
      bsAlert.close();
    }, 5000);
  });

});
