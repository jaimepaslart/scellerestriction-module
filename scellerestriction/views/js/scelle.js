/**
 * Scelle Restriction - JavaScript
 * Deux modes : HIDE (masquer bouton) ou DISABLE (afficher message d'erreur)
 */

(function() {
    'use strict';

    // Vérifier que les variables sont définies
    if (typeof scelle_can_add === 'undefined') {
        return;
    }

    // Fonction pour afficher le message d'erreur
    function showScelleAlert(message) {
        var container = document.getElementById('custom-error-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'custom-error-container';
            container.style.cssText = 'position: fixed; top: 20px; left: 20px; z-index: 99999; max-width: 500px;';
            document.body.appendChild(container);
        }

        container.innerHTML = '';

        var alertDiv = document.createElement('div');
        alertDiv.className = 'scelle-global-alert';
        alertDiv.style.cssText = 'padding: 20px 25px; border-left: 4px solid #dc3545; background: linear-gradient(135deg, #fff5f5 0%, #ffe8e8 100%); animation: slideDown 0.4s ease-out; box-shadow: 0 6px 20px rgba(220, 53, 69, 0.2); border-radius: 8px; font-size: 14px; line-height: 1.6; margin-bottom: 10px;';
        alertDiv.innerHTML = '<div style="display: flex; align-items: flex-start; gap: 12px;"><svg style="flex-shrink: 0; width: 22px; height: 22px; margin-top: 1px;" viewBox="0 0 24 24" fill="none" stroke="#dc3545" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg><div style="flex: 1;"><div style="color: #721c24; font-weight: 600; margin-bottom: 6px; font-size: 15px;">Ajout impossible</div><div style="color: #5a1a1a; font-size: 13px;">' + message + '</div></div></div>';

        container.appendChild(alertDiv);

        setTimeout(function() {
            alertDiv.style.transition = 'opacity 0.5s, transform 0.5s';
            alertDiv.style.opacity = '0';
            alertDiv.style.transform = 'translateX(-10px)';
            setTimeout(function() { alertDiv.remove(); }, 500);
        }, 8000);
    }

    // Fonction pour gérer l'affichage des boutons SCELLE (MODE_HIDE uniquement)
    function updateScelleButtons() {
        if (scelle_display_mode !== scelle_mode_hide) {
            return; // Mode DISABLE : on ne gère pas les boutons
        }

        // Cas 1 : Miniatures de produits (listes, catégories, recherche)
        var articles = document.querySelectorAll('[data-id-product="' + scelle_product_id + '"]');

        articles.forEach(function(article) {
            var btn = article.querySelector('[data-button-action="add-to-cart"]');
            if (!btn) return;

            if (scelle_can_add) {
                btn.style.display = '';
            } else {
                btn.style.display = 'none';
            }
        });

        // Cas 2 : Page produit (vérifier si on est sur la page du produit SCELLE)
        if (typeof prestashop !== 'undefined' && prestashop.page && prestashop.page.page_name === 'product') {
            // Essayer plusieurs méthodes pour récupérer l'ID du produit
            var productId = prestashop.page.id_product;

            // Méthode 2 : depuis l'attribut body id
            if (!productId && document.body.getAttribute('id')) {
                var match = document.body.getAttribute('id').match(/product-(\d+)/);
                if (match) productId = match[1];
            }

            // Méthode 3 : depuis le formulaire add-to-cart
            if (!productId) {
                var form = document.querySelector('#add-to-cart-or-refresh');
                if (form) {
                    var inputId = form.querySelector('input[name="id_product"]');
                    if (inputId) productId = inputId.value;
                }
            }

            // Méthode 4 : depuis l'URL
            if (!productId && window.location.pathname) {
                var urlMatch = window.location.pathname.match(/\/(\d+)-/);
                if (urlMatch) productId = urlMatch[1];
            }

            if (productId == scelle_product_id) {
                // Chercher tous les boutons add-to-cart sur la page produit
                var productButtons = document.querySelectorAll('.product-add-to-cart [data-button-action="add-to-cart"]');

                productButtons.forEach(function(btn) {
                    var addContainer = btn.closest('.add');

                    if (scelle_can_add) {
                        btn.style.display = '';
                        if (addContainer) addContainer.style.display = '';
                    } else {
                        btn.style.display = 'none';
                        if (addContainer) addContainer.style.display = 'none';
                    }
                });
            }
        }
    }

    // MODE_HIDE : Appliquer au chargement et observer les changements
    if (scelle_display_mode === scelle_mode_hide) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', updateScelleButtons);
        } else {
            updateScelleButtons();
        }

        // Observer les changements DOM (produits chargés en AJAX)
        var observer = new MutationObserver(updateScelleButtons);
        observer.observe(document.body, { childList: true, subtree: true });
    }

    // Vérifier le cookie après mise à jour du panier
    if (typeof prestashop !== 'undefined') {
        prestashop.on('updateCart', function(event) {
            // MODE_DISABLE : Afficher le message si bloqué
            if (scelle_display_mode === scelle_mode_disable) {
                if (document.cookie.indexOf('scelle_blocked=1') !== -1) {
                    showScelleAlert(scelle_message);
                    document.cookie = 'scelle_blocked=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT';
                    document.cookie = 'scelle_error_message=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT';
                }
            }

            // MODE_HIDE : Mettre à jour l'affichage des boutons après ajout/retrait
            if (scelle_display_mode === scelle_mode_hide) {
                setTimeout(function() {
                    updateScelleButtons();
                }, 300);
            }
        });
    }
})();
