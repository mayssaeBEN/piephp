# PiePHP

PiePHP est un petit framework PHP organisé autour du modèle MVC. Le projet est
en cours de développement dans le cadre du sujet PiePHP.

## Prérequis

- PHP 8.0 ou plus récent
- Apache avec `mod_rewrite` activé
- L'autorisation `AllowOverride All` pour le dossier du projet
- MySQL ou MariaDB
- Les extensions PHP `pdo` et `pdo_mysql`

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

## Configuration de la base de données

Importez le schéma avec le client MySQL :

```sql
SOURCE database/schema.sql;
```

Le modèle lit les paramètres PDO depuis ces variables d'environnement :

| Variable | Valeur par défaut |
| --- | --- |
| `PIEPHP_DB_HOST` | `127.0.0.1` |
| `PIEPHP_DB_NAME` | `piephp` |
| `PIEPHP_DB_USER` | `root` |
| `PIEPHP_DB_PASSWORD` | vide |

Configurez-les dans l'environnement d'Apache ou dans votre configuration
locale. Avec Apache, vous pouvez les définir dans le bloc `VirtualHost` du
site avec des directives `SetEnv`, par exemple :

```apache
SetEnv PIEPHP_DB_HOST 127.0.0.1
SetEnv PIEPHP_DB_NAME piephp
SetEnv PIEPHP_DB_USER root
SetEnv PIEPHP_DB_PASSWORD votre_mot_de_passe_local
```

Gardez cette configuration locale hors du dépôt. Ne poussez pas de mot de
passe personnel sur GitHub.

Le modèle `Model\UserModel` utilise PDO et des requêtes préparées. Les mots de
passe sont hachés avec `password_hash()` avant l'enregistrement.

## Routes prévues

| URL | Contrôleur et action attendus |
| --- | --- |
| `/` | `AppController::indexAction()` |
| `/user` | `UserController::indexAction()` |
| `/user/register` | `UserController::registerAction()` |
| `/user/login` | `UserController::loginAction()` |
| `/user/show` | `UserController::showAction()` |
| `/user/logout` | `UserController::logoutAction()` (POST) |

Les routes utilisateur sont déclarées dans `src/routes.php`. L'inscription,
la connexion et la déconnexion nécessitent une base configurée et le schéma
importé. L'inscription et la connexion utilisent un jeton CSRF ; la page du
compte n'est accessible qu'après connexion.

## Structure actuelle

```text
Core/       Classes principales du framework
src/        Contrôleurs, routes et vues de l'application
webroot/    Fichiers publics (CSS, JavaScript, images), à créer
index.php   Point d'entrée de l'application
```
