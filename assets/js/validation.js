// ============================================================
// validation.js - Validation des formulaires côté client
// (complément obligatoire à la validation serveur PHP, jamais un remplacement)
// ============================================================

(function () {
  'use strict';

  window.addEventListener('load', function () {
    const forms = document.querySelectorAll('.needs-validation');

    Array.prototype.slice.call(forms).forEach(function (form) {

      // Règle spécifique : date de fin doit être postérieure à la date de début
      const dateDebut = form.querySelector('[name="date_debut"]');
      const dateFin = form.querySelector('[name="date_fin"]');
      if (dateDebut && dateFin) {
        const verifierDates = function () {
          if (dateDebut.value && dateFin.value && dateFin.value <= dateDebut.value) {
            dateFin.setCustomValidity('La date de fin doit être postérieure à la date de début.');
          } else {
            dateFin.setCustomValidity('');
          }
        };
        dateDebut.addEventListener('change', verifierDates);
        dateFin.addEventListener('change', verifierDates);
      }

      // Règle spécifique : probabilité / impact doivent être entre 1 et 5 (module risques)
      ['probabilite', 'impact'].forEach(function (nom) {
        const champ = form.querySelector('[name="' + nom + '"]');
        if (champ) {
          champ.addEventListener('input', function () {
            const val = parseInt(champ.value, 10);
            if (isNaN(val) || val < 1 || val > 5) {
              champ.setCustomValidity('La valeur doit être comprise entre 1 et 5.');
            } else {
              champ.setCustomValidity('');
            }
          });
        }
      });

      // Règle spécifique : montant doit être positif
      const montant = form.querySelector('[name="montant"]');
      if (montant) {
        montant.addEventListener('input', function () {
          montant.setCustomValidity(parseFloat(montant.value) > 0 ? '' : 'Le montant doit être supérieur à 0.');
        });
      }

      // Règle spécifique : confirmation de mot de passe (module utilisateurs)
      const motDePasse = form.querySelector('[name="mot_de_passe"]');
      const confirmation = form.querySelector('[name="confirmation_mot_de_passe"]');
      if (motDePasse && confirmation) {
        const verifierMdp = function () {
          if (motDePasse.value && confirmation.value !== motDePasse.value) {
            confirmation.setCustomValidity('Les mots de passe ne correspondent pas.');
          } else {
            confirmation.setCustomValidity('');
          }
        };
        motDePasse.addEventListener('input', verifierMdp);
        confirmation.addEventListener('input', verifierMdp);
      }

      // Activation du système de validation Bootstrap au moment de la soumission
      form.addEventListener('submit', function (event) {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add('was-validated');
      }, false);
    });
  });
})();
