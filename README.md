# PiePHP

PiePHP est un petit framework PHP organisé autour du modèle MVC. Le projet est
en cours de développement dans le cadre du sujet PiePHP.

## Présentations du projet

- [Présentation PiePHP — 1](https://gamma.app/docs/i7adfwu08rsc716?agent=2026-11-26T18-35-10-031Z_080073e6-cab0-4d9a-a5e8-d347374f1972#card-ny2b671u70m7m43)
- [Présentation PiePHP — 2](https://gamma.app/docs/jgq4r24p9zvzjii?agent=2026-11-26T18-32-15-726Z_3883fc42-57ec-4b66-a166-acbb9e31626e#card-bjj78n7z0p7thz7)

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

## Routes de l'application

| URL | Contrôleur et action attendus |
| --- | --- |
| `/` | `Controller\AppController::indexAction()` |
| `/user` | `Controller\UserController::indexAction()` |
| `/user/register` | `Controller\UserController::registerAction()` |
| `/user/login` | `Controller\UserController::loginAction()` |
| `/user/show` | `Controller\UserController::showAction()` |
| `/user/edit` | `Controller\UserController::editAction()` |
| `/user/delete` | `Controller\UserController::deleteAction()` (POST) |
| `/user/logout` | `Controller\UserController::logoutAction()` (POST) |

Les routes utilisateur sont déclarées dans `src/routes.php`. L'inscription,
la connexion et la déconnexion nécessitent une base configurée et le schéma
importé. L'inscription et la connexion utilisent un jeton CSRF ; la page du
compte n'est accessible qu'après connexion.
## Presentation
https://gamma.app/docs/i7adfwu08rsc716?agent=2026-11-26T18-35-10-031Z_080073e6-cab0-4d9a-a5e8-d347374f1972#card-ny2b671u70m7m43
https://gamma.app/docs/PiePHP-comprendre-un-mini-framework-PHP-jgq4r24p9zvzjii?agent=2026-11-26T18-32-15-726Z_3883fc42-57ec-4b66-a166-acbb9e31626e&mode=present#card-bjj78n7z0p7thz7
## Fichiers publics

- `webroot/assets/` contient le symbole PiePHP et un schéma MVC en SVG.
- `webroot/css/reset.css` réinitialise les styles de navigateur ; `site.css`
  apporte les styles des pages.
- `webroot/js/jquery-4.1.0.min.js` contient jQuery 4.1.0 en version minifiée.
- `webroot/js/README.md` précise l'origine et la licence de jQuery.

## Structure actuelle

```text
Core/             Classes principales du framework
src/              Code de l'application
  Controller/     Contrôleurs
  Model/          Modèles
  View/           Vues
  routes.php      Définition des routes
webroot/          Fichiers publics (CSS, JavaScript et images)
index.php         Point d'entrée de l'application
```
