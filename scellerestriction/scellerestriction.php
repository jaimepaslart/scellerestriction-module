<?php
/**
 * Module Scelle Restriction - Version finale propre
 * Empêche l'ajout du produit SCELLE (ID 451) sans produit autorisant
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class ScelleRestriction extends Module
{
    const SCELLE_PRODUCT_ID = 451;
    const SCELLE_REFERENCE = 'SCELLE';
    const ALLOWED_REFERENCES = ['PO20FMC', 'PO20FN', 'PO20FG', 'POS', 'PO05DUS', 'PO20MK'];
    const MODE_HIDE = 1;
    const MODE_DISABLE = 2;

    public function __construct()
    {
        $this->name = 'scellerestriction';
        $this->tab = 'front_office_features';
        $this->version = '2.0.0';
        $this->author = 'Paul Bihr';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Restriction Scellé');
        $this->description = $this->l('Empêche l\'achat du produit SCELLE sans un produit autorisant dans le panier');
        $this->confirmUninstall = $this->l('Êtes-vous sûr de vouloir désinstaller ce module ?');
    }

    public function install()
    {
        Configuration::updateValue('SCELLE_DISPLAY_MODE', self::MODE_DISABLE);
        Configuration::updateValue('SCELLE_MESSAGE', 'Ce produit ne peut pas être commandé seul. Ajoutez d\'abord une pièce d\'or (20 Francs, Souverain, 5 Dollars ou 20 Marks) à votre panier.');

        return parent::install()
            && $this->registerHook('header')
            && $this->registerHook('displayHeader')
            && $this->registerHook('actionCartSave');
    }

    public function uninstall()
    {
        Configuration::deleteByName('SCELLE_DISPLAY_MODE');
        Configuration::deleteByName('SCELLE_MESSAGE');
        return parent::uninstall();
    }

    /**
     * Vérifier si le panier contient un produit autorisant
     */
    private function cartHasAllowedProduct($cart = null)
    {
        if ($cart === null) {
            $cart = $this->context->cart;
        }
        
        if (!Validate::isLoadedObject($cart)) {
            return false;
        }

        $products = $cart->getProducts();
        foreach ($products as $product) {
            if (isset($product['reference']) && in_array($product['reference'], self::ALLOWED_REFERENCES)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Hook: Header - Injecter les variables JS et le code
     */
    public function hookDisplayHeader($params)
    {
        return $this->hookHeader($params);
    }

    public function hookHeader($params)
    {
        $hasAllowedProduct = $this->cartHasAllowedProduct();
        $displayMode = (int)Configuration::get('SCELLE_DISPLAY_MODE');
        $message = Configuration::get('SCELLE_MESSAGE');

        // Ajouter le fichier JS externe (seulement si controller existe)
        if (isset($this->context->controller) && $this->context->controller) {
            $this->context->controller->addJS($this->_path . 'views/js/scelle.js');
        }

        // Variables définies inline (nécessaires pour le JS externe)
        $output = "
        <script type='text/javascript'>
        var scelle_can_add = " . ($hasAllowedProduct ? 'true' : 'false') . ";
        var scelle_product_id = " . self::SCELLE_PRODUCT_ID . ";
        var scelle_display_mode = " . $displayMode . ";
        var scelle_mode_hide = " . self::MODE_HIDE . ";
        var scelle_mode_disable = " . self::MODE_DISABLE . ";
        var scelle_message = " . json_encode($message) . ";
        </script>
        <style>
        @keyframes slideDown {
            0% { opacity: 0; transform: translateX(-50%) translateY(-15px) scale(0.95); }
            60% { transform: translateX(-50%) translateY(2px) scale(1.01); }
            100% { opacity: 1; transform: translateX(-50%) translateY(0) scale(1); }
        }
        </style>
        ";

        // Si pas de controller (CLI/test), ajouter manuellement le script
        if (!isset($this->context->controller) || !$this->context->controller) {
            $output .= "\n<script type='text/javascript' src='" . $this->_path . "views/js/scelle.js'></script>\n";
        }

        return $output;
    }

    /**
     * Hook: Après sauvegarde du panier - Retirer SCELLE si ajouté sans autorisation
     */
    public function hookActionCartSave($params)
    {
        $cart = $this->context->cart;

        if (!Validate::isLoadedObject($cart)) {
            return;
        }

        // Vérifier si SCELLE est dans le panier
        $products = $cart->getProducts();
        $scelleFound = false;
        $scelleQty = 0;
        $scelleIdProductAttribute = 0;

        foreach ($products as $product) {
            if ((int)$product['id_product'] === self::SCELLE_PRODUCT_ID) {
                $scelleFound = true;
                $scelleQty = (int)$product['cart_quantity'];
                $scelleIdProductAttribute = (int)$product['id_product_attribute'];
                break;
            }
        }

        if (!$scelleFound) {
            return;
        }

        // Vérifier s'il y a un produit autorisant
        if (!$this->cartHasAllowedProduct($cart)) {
            // Retirer SCELLE du panier
            $cart->updateQty($scelleQty, self::SCELLE_PRODUCT_ID, $scelleIdProductAttribute, false, 'down', 0, null, true, true);

            // Cookie pour afficher le message
            setcookie('scelle_blocked', '1', time() + 60, '/');
            setcookie('scelle_error_message', Configuration::get('SCELLE_MESSAGE'), time() + 60, '/');

            // Aussi dans le cookie PrestaShop pour compatibilité
            $this->context->cookie->__set('scelle_blocked', '1');
            $this->context->cookie->__set('scelle_error_message', Configuration::get('SCELLE_MESSAGE'));
            $this->context->cookie->write();
        }
    }

    /**
     * Configuration du module (interface backoffice de l'ancien module)
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitScelleRestriction')) {
            $displayMode = (int)Tools::getValue('SCELLE_DISPLAY_MODE');
            $message = Tools::getValue('SCELLE_MESSAGE');

            if (!in_array($displayMode, [self::MODE_HIDE, self::MODE_DISABLE])) {
                $output .= $this->displayError($this->l('Mode d\'affichage invalide.'));
            } elseif (empty($message)) {
                $output .= $this->displayError($this->l('Le message ne peut pas être vide.'));
            } else {
                Configuration::updateValue('SCELLE_DISPLAY_MODE', $displayMode);
                Configuration::updateValue('SCELLE_MESSAGE', $message);
                $output .= $this->displayConfirmation($this->l('Configuration enregistrée avec succès.'));
            }
        }

        return $output . $this->renderForm();
    }

    protected function renderForm()
    {
        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Configuration'),
                    'icon' => 'icon-cogs'
                ],
                'input' => [
                    [
                        'type' => 'radio',
                        'label' => $this->l('Mode d\'affichage'),
                        'name' => 'SCELLE_DISPLAY_MODE',
                        'required' => true,
                        'values' => [
                            [
                                'id' => 'mode_hide',
                                'value' => self::MODE_HIDE,
                                'label' => $this->l('Masquer complètement le bouton "Ajouter au panier"')
                            ],
                            [
                                'id' => 'mode_disable',
                                'value' => self::MODE_DISABLE,
                                'label' => $this->l('Afficher un message d\'erreur lors de la tentative d\'ajout')
                            ]
                        ]
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->l('Message d\'erreur'),
                        'name' => 'SCELLE_MESSAGE',
                        'desc' => $this->l('Message affiché quand l\'utilisateur tente d\'ajouter SCELLE sans produit autorisant'),
                        'rows' => 4,
                        'cols' => 60,
                        'required' => true
                    ]
                ],
                'submit' => [
                    'title' => $this->l('Enregistrer'),
                    'class' => 'btn btn-default pull-right'
                ]
            ]
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->submit_action = 'submitScelleRestriction';
        $helper->default_form_language = (int)Configuration::get('PS_LANG_DEFAULT');

        $helper->fields_value['SCELLE_DISPLAY_MODE'] = Configuration::get('SCELLE_DISPLAY_MODE');
        $helper->fields_value['SCELLE_MESSAGE'] = Configuration::get('SCELLE_MESSAGE');

        return $helper->generateForm([$fieldsForm]);
    }
}
// FIN DU FICHIER - tout le code inline a été supprimé et remplacé par le JS externe

// ANCIEN CODE SUPPRIMÉ POUR ÉVITER LA DUPLICATION
// (maintenant dans views/js/scelle.js)

// Ne pas ajouter de code ici - c'est la fin de la classe
