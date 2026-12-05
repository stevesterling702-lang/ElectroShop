# ElectroShop

Boutique en ligne de produits électroniques développée en PHP (procédural, `mysqli`) et MySQL.
Projet étudiant : catalogue, panier, commandes, facture, espace d'administration.

## Fonctionnalités

- **Client** : inscription / connexion, catalogue filtré par catégorie, panier (AJAX), checkout avec adresses de livraison, historique des commandes, facture imprimable, formulaire de contact.
- **Admin** : tableau de bord, produits (ajout, modification, archivage, upload d'image), catégories, commandes et paiements (suivi de statut), utilisateurs, messages de contact.

## Installation

1. Placez le projet dans le dossier web de votre serveur (ex. `htdocs/ElectroShop` avec XAMPP, ou `www/ElectroShop` avec WAMP/Laragon).
2. Créez la base : importez `includes/db.sql` dans phpMyAdmin, ou en ligne de commande :
   ```bash
   mysql -u root -p < includes/db.sql
   ```
3. Configurez la connexion :
   ```bash
   cp includes/config.example.php includes/config.php
   ```
   puis adaptez `db_user` / `db_password` si besoin. Ce fichier est ignoré par Git.
4. Vérifiez que le dossier `uploads/produits/` est accessible en écriture par le serveur web.
5. Ouvrez `http://localhost/ElectroShop/`.

**Compte admin par défaut** : `admin@electroshop.local` / `Admin@1234`.
Changez ce mot de passe dès la première connexion (Admin → Utilisateurs).

Prérequis : PHP 8.1 ou plus, MySQL 5.7 / MariaDB 10.3 ou plus.

## Structure

```
Acceuil.php            Page d'accueil
index.php              Redirige vers Acceuil.php
auth/                  Connexion, inscription, déconnexion
pages/                 Boutique, panier, checkout, commandes, facture, contact
admin/                 Espace d'administration
includes/
  session.php          Démarrage de session sécurisé (à inclure en premier)
  security.php         Jeton CSRF, échappement HTML, requêtes préparées
  db.php               Connexion MySQL (lit includes/config.php)
  db.sql               Schéma + données de démonstration
  upload_helpers.php   Upload d'images produit
assets/                CSS et images du site
uploads/produits/      Images uploadées par les admins
```

## Sécurité

- Mots de passe hachés (`password_hash`).
- Requêtes SQL préparées (`db_select_one`, `db_select_all`, `db_execute` dans `includes/security.php`).
- Toute action qui modifie des données passe par un formulaire **POST** avec un **jeton CSRF** (`csrf_field()` dans le formulaire, `csrf_require()` en haut de la page).
- Les appels AJAX du panier envoient le jeton lu dans `<meta name="csrf-token">`.
- Cookies de session `HttpOnly` + `SameSite=Lax`, identifiant régénéré à la connexion.
- Les comptes désactivés ne peuvent pas se connecter.
- Upload d'images : extension **et** type MIME réel vérifiés, 4 Mo max.
- Les sorties HTML sont échappées avec `e()` / `htmlspecialchars`.

## Limites connues

- Le paiement (Mobile Money, carte, espèces) n'est pas relié à un prestataire : seul le statut de la commande est suivi par l'admin.
- Pas de vérification d'adresse e-mail à l'inscription.
