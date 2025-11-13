/**
 * Scelle Restriction - JavaScript
 * Bloque l'ajout du produit SCELLE (ID 451) si pas de produit autorisant
 */

(function() {
    'use strict';

    console.log('[SCELLE] Module chargé');
    console.log('[SCELLE] Peut ajouter:', scelle_can_add);
    console.log('[SCELLE] Mode:', scelle_display_mode);

    // Fonction pour afficher le message d'erreur
    function showScelleError(message) {
        var container = document.getElementById('scelle-error-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'scelle-error-container';
            document.body.appendChild(container);
        }

        var alertDiv = document.createElement('div');
        alertDiv.className = 'scelle-alert';
        alertDiv.innerHTML = 
            '<div class="scelle-alert-icon">⚠</div>' +
            '<div class="scelle-alert-content">' +
                '<div class="scelle-alert-title">Ajout impossible</div>' +
                '<div class="scelle-alert-message">' + message + '</div>' +
            '</div>';

        container.innerHTML = '';
        container.appendChild(alertDiv);

        setTimeout(function() {
            alertDiv.classList.add('scelle-alert-fadeout');
            setTimeout(function() {
                alertDiv.remove();
            }, 500);
        }, 8000);
    }

    // MODE HIDE: Masquer les boutons pour SCELLE
    if (scelle_display_mode === scelle_mode_hide && !scelle_can_add) {
        console.log('[SCELLE] Mode HIDE activé - masquage des boutons');

        function hideScelle Buttons() {
            // Trouver tous les articles/miniatures de produits
            var articles = document.querySelectorAll(
                'article[data-id-product="' + scelle_product_id + '"],' +
                '.product-miniature[data-id-product="' + scelle_product_id + '"],' +
                '.js-product-miniature[data-id-product="' + scelle_product_id + '"]'
            );

            console.log('[SCELLE] Trouvé', articles.length, 'article(s) SCELLE');

            articles.forEach(function(article) {
                // Masquer le bouton d'ajout au panier
                var addBtn = article.querySelector('[data-button-action="add-to-cart"]');
                if (addBtn) {
                    addBtn.style.display = 'none';
                    console.log('[SCELLE] Bouton masqué');
                }
            });

            // Fiche produit
            if (prestashop && prestashop.page && prestashop.page.page_name === 'product') {
                var productId = prestashop.page.id_product;
                if (parseInt(productId) === scelle_product_id) {
                    var productAddBtn = document.querySelector('.product-add-to-cart [data-button-action="add-to-cart"]');
                    if (productAddBtn) {
                        productAddBtn.style.display = 'none';
                        console.log('[SCELLE] Bouton fiche produit masqué');
                    }
                }
            }
        }

        // Exécuter au chargement et après chaque mise à jour
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', hideScelleButtons);
        } else {
            hideScelleButtons();
        }

        // Observer les changements DOM (produits chargés dynamiquement)
        var observer = new MutationObserver(hideScelleButtons);
        observer.observe(document.body, { childList: true, subtree: true });
    }

    // MODE DISABLE: Bloquer le clic et afficher un message
    if (scelle_display_mode === scelle_mode_disable && !scelle_can_add) {
        console.log('[SCELLE] Mode DISABLE activé - interception des clics');

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-button-action="add-to-cart"]');
            if (!btn) return;

            // Trouver l'article parent
            var article = btn.closest('article, .product-miniature, .js-product-miniature, .product, .product-container');
            if (!article) {
                // Fiche produit
                if (prestashop && prestashop.page && prestashop.page.page_name === 'product') {
                    var productId = prestashop.page.id_product;
                    if (parseInt(productId) === scelle_product_id) {
                        console.log('[SCELLE] Clic bloqué sur fiche produit');
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        showScelleError(scelle_message);
                        return false;
                    }
                }
                return;
            }

            // Miniature
            var productId = article.getAttribute('data-id-product');
            if (productId && parseInt(productId) === scelle_product_id) {
                console.log('[SCELLE] Clic bloqué sur miniature');
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                showScelleError(scelle_message);
                return false;
            }
        }, true); // useCapture = true
    }

    // Vérifier le cookie après chaque mise à jour du panier (au cas où SCELLE passerait)
    if (typeof prestashop !== 'undefined') {
        prestashop.on('updateCart', function() {
            // Vérifier si un message est dans le cookie
            if (document.cookie.indexOf('scelle_blocked=1') !== -1) {
                showScelleError(scelle_message);
                // Nettoyer le cookie
                document.cookie = 'scelle_blocked=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT';
                document.cookie = 'scelle_message=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT';
            }
        });
    }
})();
