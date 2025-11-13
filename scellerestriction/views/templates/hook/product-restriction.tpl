{*
 * Template : Restriction produit SCELLE
 *
 * Affiche un message d'information ou masque le bouton selon la configuration
 *
 * Variables disponibles :
 * - $scelle_can_be_added : bool - true si un produit autorisant est dans le panier
 * - $scelle_display_mode : int - mode d'affichage (1 = masquer, 2 = désactiver + message)
 * - $scelle_message : string - message à afficher
 * - $scelle_error_message : string - message d'erreur si ajout bloqué
 * - $scelle_mode_hide : int - constante MODE_HIDE (1)
 * - $scelle_mode_disable : int - constante MODE_DISABLE (2)
 *}

{* Afficher le message d'erreur si l'ajout a été bloqué *}
{if isset($scelle_error_message) && $scelle_error_message}
    <div class="scelle-restriction-alert alert alert-danger" role="alert" style="margin: 20px 0;">
        <i class="material-icons">error</i>
        <strong>Ajout bloqué :</strong> {$scelle_error_message|escape:'html':'UTF-8'}
    </div>
{/if}

{* Script pour détecter les changements du panier et recharger la page *}
<script type="text/javascript">
    document.addEventListener('DOMContentLoaded', function() {
        // Écouter les événements de mise à jour du panier PrestaShop
        if (typeof prestashop !== 'undefined') {
            prestashop.on('updateCart', function(event) {
                // Recharger la page après une mise à jour du panier
                // pour mettre à jour l'état de la restriction
                setTimeout(function() {
                    location.reload();
                }, 500);
            });
        }
    });
</script>

{* Si le produit ne peut pas être ajouté *}
{if !$scelle_can_be_added}

    {* MODE 2 : Intercepter le clic et afficher un message *}
    {if $scelle_display_mode == $scelle_mode_disable}
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                var addBtn = document.querySelector('button[data-button-action="add-to-cart"]');
                if (addBtn) {
                    // Intercepter le clic sur le bouton
                    addBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();

                        // Créer et afficher le message d'erreur
                        var existingAlert = document.querySelector('.scelle-restriction-alert');
                        if (existingAlert) {
                            existingAlert.remove();
                        }

                        var alertDiv = document.createElement('div');
                        alertDiv.className = 'scelle-restriction-alert alert alert-danger';
                        alertDiv.setAttribute('role', 'alert');
                        alertDiv.style.cssText = 'margin: 20px 0; padding: 25px 30px; border-left: 4px solid #dc3545; background: linear-gradient(135deg, #fff5f5 0%, #ffe8e8 100%); position: relative; animation: slideDown 0.4s ease-out; box-shadow: 0 6px 20px rgba(220, 53, 69, 0.12); border-radius: 12px; font-size: 15px; line-height: 1.7;';
                        alertDiv.innerHTML = '<div style="display: flex; align-items: flex-start; gap: 15px;"><svg style="flex-shrink: 0; width: 24px; height: 24px; margin-top: 2px;" viewBox="0 0 24 24" fill="none" stroke="#dc3545" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg><div style="flex: 1;"><div style="color: #721c24; font-weight: 600; margin-bottom: 8px; font-size: 16px;">Ajout impossible</div><div style="color: #5a1a1a; font-size: 14px;">{$scelle_message|escape:"javascript":"UTF-8"}</div></div></div>';

                        // Insérer le message juste avant le bouton d'ajout au panier
                        var productActions = document.querySelector('.product-add-to-cart');

                        if (productActions) {
                            productActions.insertBefore(alertDiv, productActions.firstChild);
                        }

                        // Faire défiler vers le message
                        alertDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

                        // Supprimer le message après 10 secondes
                        setTimeout(function() {
                            alertDiv.style.transition = 'opacity 0.5s, transform 0.5s';
                            alertDiv.style.opacity = '0';
                            alertDiv.style.transform = 'translateY(-20px)';
                            setTimeout(function() {
                                alertDiv.remove();
                            }, 500);
                        }, 10000);

                        return false;
                    }, true); // useCapture = true pour intercepter avant les autres handlers
                }
            });
        </script>
        <style>
            @keyframes slideDown {
                0% {
                    opacity: 0;
                    transform: translateY(-15px) scale(0.95);
                }
                60% {
                    transform: translateY(2px) scale(1.01);
                }
                100% {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }
        </style>
    {/if}

    {* MODE 1 : Le masquage se fait via CSS *}
    {if $scelle_display_mode == $scelle_mode_hide}
        <style>
            .product-add-to-cart,
            .product-quantity,
            .add-to-cart {
                display: none !important;
            }
        </style>
    {/if}

{/if}
