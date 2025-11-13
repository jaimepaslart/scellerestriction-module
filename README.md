# Module PrestaShop : Scelle Restriction

Module PrestaShop 1.7+ qui restreint l'ajout du produit SCELLE (ID 451) sans produits autorisants dans le panier.

## Fonctionnalités

### Deux modes de fonctionnement

**MODE_HIDE (1) :**
- Masque le bouton "Ajouter au panier" sur les miniatures (catégories, listes)
- Masque le bouton "Ajouter au panier" sur la fiche produit
- Le bouton réapparaît automatiquement quand un produit autorisant est ajouté au panier

**MODE_DISABLE (2) :**
- Affiche un message d'erreur élégant si le client tente d'ajouter SCELLE sans produit autorisant
- Retire automatiquement le produit SCELLE du panier
- Message personnalisable depuis le back office

## Configuration

- **Produit SCELLE :** ID 451
- **Produits autorisants :** PO20FMC, PO20FN, PO20FG, POS, PO05DUS, PO20MK

## Installation

1. Télécharger le ZIP du module
2. Se connecter au back office PrestaShop
3. Aller dans **Modules > Gestionnaire de modules > Uploader un module**
4. Sélectionner le fichier ZIP
5. Installer et activer le module
6. Configurer le mode et le message dans **Modules > Scelle Restriction**

## Compatibilité

- PrestaShop 1.7.0.0 minimum
- PHP 7.0 minimum

## Auteur

Paul Bihr

## Version

1.0.0
