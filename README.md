# PiePHP

PiePHP est un petit framework PHP organisé autour du modèle MVC. Le projet est
en cours de développement dans le cadre du sujet PiePHP.

## Prérequis

- PHP 8.0 ou plus récent
- Apache avec `mod_rewrite` activé
- L'autorisation `AllowOverride All` pour le dossier du projet
- MySQL ou MariaDB pour les fonctionnalités utilisateur à venir
- L'extension PHP `pdo_mysql` pour la connexion à MySQL/MariaDB

## Installation et lancement avec Apache

1. Placez le dossier du projet dans le répertoire servi par Apache (souvent
   `htdocs` ou `/var/www/html`).
2. Activez `mod_rewrite` et autorisez les fichiers `.htaccess` dans la
   configuration du site Apache.
3. Démarrez Apache.
4. Ouvrez `http://localhost/W-WEB-300-PAR-3-1-piephp-10/` dans votre
   navigateur. Si vous avez renommé le dossier, remplacez son nom dans l'URL.

Le fichier `.htaccess` envoie les URL de l'application vers `index.php` et
autorise les fichiers publics de `webroot/`. Les pages PHP de l'application
doivent être consultées par leurs routes, pas en ouvrant directement les
fichiers de `src/`.

Le serveur PHP intégré (`php -S`) peut servir les pages PHP, mais il ne lit pas
`.htaccess`. Utilisez Apache pour vérifier les règles de réécriture et de
protection du projet.

## Base de données

La connexion PDO et le modèle utilisateur ne sont pas encore intégrés. Vous
pouvez préparer la base MySQL/MariaDB avec ces commandes :

```sql
CREATE DATABASE piephp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE piephp;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);
```

Quand `UserModel` sera ajouté, configurez-y l'hôte, le nom de la base, le nom
d'utilisateur et le mot de passe PDO adaptés à votre machine. Ne poussez pas de
mot de passe personnel sur GitHub.

## Routes prévues

| URL | Contrôleur et action attendus |
| --- | --- |
| `/` | `AppController::indexAction()` |
| `/user` | `UserController::indexAction()` |
| `/user/register` | `UserController::registerAction()` |
| `/user/login` | `UserController::loginAction()` |
| `/user/show` | `UserController::showAction()` |

Les routes utilisateur sont déclarées dans `src/routes.php`. Le contrôleur et
les actions utilisateur doivent être ajoutés par la suite ; jusque-là, ces
adresses renverront une page 404.

## Structure actuelle

```text
Core/       Classes principales du framework
src/        Contrôleurs, routes et vues de l'application
webroot/    Fichiers publics (CSS, JavaScript, images), à créer
index.php   Point d'entrée de l'application
```
