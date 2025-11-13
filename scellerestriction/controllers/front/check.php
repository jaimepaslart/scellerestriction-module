<?php
/**
 * Contrôleur Front : Check
 *
 * Vérifie si un blocage SCELLE a eu lieu et retourne le message d'erreur
 * Utilisé par l'AJAX pour afficher le message dans les catégories
 */

class ScelleRestrictionCheckModuleFrontController extends ModuleFrontController
{
    /**
     * @var bool
     */
    public $ajax = true;

    /**
     * Process AJAX request
     */
    public function displayAjax()
    {
        $response = [
            'blocked' => false,
            'message' => ''
        ];

        // Vérifier si un blocage a eu lieu (cookie défini dans l'override Cart.php)
        if (isset($this->context->cookie->scelle_blocked) && $this->context->cookie->scelle_blocked) {
            $response['blocked'] = true;
            $response['message'] = isset($this->context->cookie->scelle_error_message)
                ? $this->context->cookie->scelle_error_message
                : 'Ce produit ne peut pas être commandé seul.';

            // Nettoyer les cookies après lecture
            $this->context->cookie->__unset('scelle_blocked');
            $this->context->cookie->__unset('scelle_error_message');
            $this->context->cookie->write();
        }

        header('Content-Type: application/json');
        die(json_encode($response));
    }

    /**
     * Init content (fallback si pas AJAX)
     */
    public function initContent()
    {
        $this->displayAjax();
    }
}
