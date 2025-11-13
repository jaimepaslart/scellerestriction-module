<?php
/**
 * Contrôleur Front : CanAddScelle
 * Vérifie si le produit SCELLE peut être ajouté au panier
 */

class ScelleRestrictionCanAddScelleModuleFrontController extends ModuleFrontController
{
    public function displayAjax()
    {
        $response = [
            'canAdd' => true,
            'message' => '',
            'debug' => 'Vérification effectuée'
        ];

        // Récupérer l'ID du produit
        $id_product = (int)Tools::getValue('id_product');

        if (!$id_product) {
            $response['canAdd'] = false;
            $response['message'] = 'Produit non spécifié';
            $this->ajaxDie(json_encode($response));
        }

        // Charger le produit
        $product = new Product($id_product);

        if (!Validate::isLoadedObject($product)) {
            $response['canAdd'] = false;
            $response['message'] = 'Produit introuvable';
            $this->ajaxDie(json_encode($response));
        }

        // Vérifier si c'est SCELLE
        if ($product->reference !== 'SCELLE') {
            // Pas SCELLE, on peut l'ajouter
            $response['canAdd'] = true;
            $this->ajaxDie(json_encode($response));
        }

        // C'est SCELLE, vérifier si un produit autorisant est dans le panier
        $ALLOWED_REFERENCES = ['PO20FMC', 'PO20FN', 'PO20FG', 'POS', 'PO05DUS', 'PO20MK'];
        $cart = $this->context->cart;

        if (!Validate::isLoadedObject($cart)) {
            // Pas de panier, bloquer
            $response['canAdd'] = false;
            $response['message'] = Configuration::get('SCELLE_MESSAGE') ?:
                'Ce produit ne peut pas être commandé seul. Ajoutez d\'abord une pièce d\'or (20 Francs, Souverain, 5 Dollars ou 20 Marks) à votre panier.';
            $this->ajaxDie(json_encode($response));
        }

        // Vérifier les produits du panier
        $hasAllowedProduct = false;
        $cartProducts = $cart->getProducts();

        foreach ($cartProducts as $cartProduct) {
            if (isset($cartProduct['reference']) && in_array($cartProduct['reference'], $ALLOWED_REFERENCES)) {
                $hasAllowedProduct = true;
                break;
            }
        }

        if (!$hasAllowedProduct) {
            // Aucun produit autorisant, bloquer
            $response['canAdd'] = false;
            $response['message'] = Configuration::get('SCELLE_MESSAGE') ?:
                'Ce produit ne peut pas être commandé seul. Ajoutez d\'abord une pièce d\'or (20 Francs, Souverain, 5 Dollars ou 20 Marks) à votre panier.';
        }

        $this->ajaxDie(json_encode($response));
    }

    public function initContent()
    {
        $this->displayAjax();
    }

    protected function ajaxDie($value)
    {
        header('Content-Type: application/json');
        die($value);
    }
}
