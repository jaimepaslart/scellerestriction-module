<?php
/**
 * Contrôleur Front : CheckMessage
 * Vérifie si un message SCELLE est en attente dans le cookie
 */

class ScelleRestrictionCheckMessageModuleFrontController extends ModuleFrontController
{
    public function displayAjax()
    {
        $response = [
            'blocked' => false,
            'message' => '',
            'debug' => 'Controller appelé'
        ];

        // Debug: vérifier les cookies disponibles
        PrestaShopLogger::addLog(
            '[SCELLE DEBUG] CheckMessage appelé - Cookie scelle_blocked: ' .
            (isset($this->context->cookie->scelle_blocked) ? $this->context->cookie->scelle_blocked : 'non défini'),
            1,
            null,
            'ScelleRestriction',
            null,
            true
        );

        // Vérifier le cookie
        if (isset($this->context->cookie->scelle_blocked) && $this->context->cookie->scelle_blocked) {
            $response['blocked'] = true;
            $response['message'] = isset($this->context->cookie->scelle_error_message)
                ? $this->context->cookie->scelle_error_message
                : 'Ce produit ne peut pas être commandé seul.';

            PrestaShopLogger::addLog(
                '[SCELLE DEBUG] Message bloqué trouvé: ' . substr($response['message'], 0, 50),
                1,
                null,
                'ScelleRestriction',
                null,
                true
            );

            // Nettoyer les cookies
            $this->context->cookie->__unset('scelle_blocked');
            $this->context->cookie->__unset('scelle_error_message');
            $this->context->cookie->write();
        }

        // HACK pour serveur PHP built-in: Vérifier aussi le fichier temporaire
        $tempFile = sys_get_temp_dir() . '/scelle_blocked_' . session_id() . '.txt';
        if (file_exists($tempFile)) {
            $data = json_decode(file_get_contents($tempFile), true);
            if ($data && isset($data['blocked']) && $data['blocked']) {
                // Vérifier que le fichier n'est pas trop ancien (max 10 secondes)
                if ((time() - $data['time']) < 10) {
                    $response['blocked'] = true;
                    $response['message'] = $data['message'];
                    $response['debug'] = 'Message trouvé dans fichier temp';
                }
                // Supprimer le fichier après lecture
                unlink($tempFile);
            }
        }

        header('Content-Type: application/json');
        die(json_encode($response));
    }

    public function initContent()
    {
        $this->displayAjax();
    }
}
