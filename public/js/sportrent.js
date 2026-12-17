/* =====================================================================
   SportRent - petites animations de l'interface
   JavaScript simple, sans librairie. Rien ici n'est nécessaire au
   fonctionnement de Symfony : c'est uniquement visuel.
   ===================================================================== */

document.addEventListener('DOMContentLoaded', function () {

    /* 1) Apparition des blocs au défilement
          Chaque élément .reveal reçoit la classe .visible quand il entre à l'écran. */
    var blocs = document.querySelectorAll('.reveal');

    if ('IntersectionObserver' in window) {
        var observateur = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (entree) {
                if (entree.isIntersecting) {
                    entree.target.classList.add('visible');
                    observateur.unobserve(entree.target);
                }
            });
        }, { threshold: 0.12 });

        blocs.forEach(function (bloc) { observateur.observe(bloc); });
    } else {
        blocs.forEach(function (bloc) { bloc.classList.add('visible'); });
    }


    /* 2) Compteurs animés : <strong data-compteur="500">0</strong> compte de 0 à 500 */
    function animerCompteur(element) {
        var cible = parseInt(element.getAttribute('data-compteur'), 10);
        var suffixe = element.getAttribute('data-suffixe') || '';
        var duree = 1600;
        var debut = null;

        function etape(temps) {
            if (!debut) { debut = temps; }
            var progression = Math.min((temps - debut) / duree, 1);
            var adouci = 1 - Math.pow(1 - progression, 3); // ralentit à la fin
            element.textContent = Math.round(cible * adouci) + suffixe;
            if (progression < 1) { requestAnimationFrame(etape); }
        }
        requestAnimationFrame(etape);
    }

    var compteurs = document.querySelectorAll('[data-compteur]');
    var moinsAnimations = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if ('IntersectionObserver' in window && !moinsAnimations) {
        var observateurCompteurs = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (entree) {
                if (entree.isIntersecting) {
                    animerCompteur(entree.target);
                    observateurCompteurs.unobserve(entree.target);
                }
            });
        }, { threshold: 0.6 });

        compteurs.forEach(function (c) { observateurCompteurs.observe(c); });
    } else {
        compteurs.forEach(function (c) {
            c.textContent = c.getAttribute('data-compteur') + (c.getAttribute('data-suffixe') || '');
        });
    }


    /* 3) Barre de progression en haut de la page */
    var barre = document.getElementById('sr-progress');
    if (barre) {
        window.addEventListener('scroll', function () {
            var max = document.documentElement.scrollHeight - window.innerHeight;
            barre.style.width = (max > 0 ? (window.scrollY / max) * 100 : 0) + '%';
        }, { passive: true });
    }


    /* 4) Estimation du prix sur la page d'un équipement.
          Le vrai prix est toujours calculé côté serveur par Symfony
          (Reservation::calculerPrixTotal) : ceci est seulement un aperçu. */
    var reservation = document.querySelector('.sr-booking[data-prix]');
    if (reservation) {
        var prixParJour = parseFloat(reservation.getAttribute('data-prix'));
        var dates = reservation.querySelectorAll('input[type="date"]');
        var estimation = reservation.querySelector('.sr-estimation');

        function calculerEstimation() {
            if (dates.length < 2 || !dates[0].value || !dates[1].value) {
                estimation.hidden = true;
                return;
            }
            var unJour = 24 * 60 * 60 * 1000;
            var jours = Math.round((new Date(dates[1].value) - new Date(dates[0].value)) / unJour) + 1;
            if (jours < 1) {
                estimation.hidden = true;
                return;
            }
            estimation.querySelector('[data-jours]').textContent = jours;
            estimation.querySelector('[data-total]').textContent = (jours * prixParJour).toFixed(2).replace('.', ',');
            estimation.hidden = false;
        }

        dates.forEach(function (champ) { champ.addEventListener('change', calculerEstimation); });
        calculerEstimation();
    }
});
