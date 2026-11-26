# Tests des comptes utilisateurs

`user-account.php` vérifie les parcours HTTP contre une application locale
Apache/MySQL réellement lancée. Il utilise PHP CLI, `curl`, `pdo` et `pdo_mysql`,
sans bibliothèque de test supplémentaire.

## Précautions

- Configurer les variables `PIEPHP_DB_*` pour la même base que l’application web.
- Cibler un environnement local de développement, jamais une production.
- Utiliser de préférence une base de test séparée.
- Les tests créent deux comptes fictifs uniques en `@example.test`, puis les
  suppriment. Un nettoyage limité à leurs emails est aussi prévu en cas d’échec.
- Aucun compte existant n’est choisi pour les modifications ou suppressions.
- Les identifiants auto-incrémentés peuvent avancer : ils ne sont pas réinitialisés.
- Les cookies restent en mémoire ; aucun mot de passe, hash ou cookie n’est affiché.
- Des écritures réelles ont lieu : ces parcours HTTP ne sont pas une transaction
  unique annulable.

## Lancement

Après chargement de votre configuration locale privée :

```bash
php tests/user-account.php
```

L’URL par défaut est `http://127.0.0.1:8080`. La variable
`PIEPHP_TEST_BASE_URL` peut préciser une autre URL HTTP locale.

Sur la machine de Raphaël uniquement, la configuration préparée hors dépôt
peut être chargée dans le terminal Ubuntu :

```bash
set -a
source /etc/piephp-raph-local/database.env
set +a
php tests/user-account.php
```

Ne jamais copier le contenu de ce fichier privé dans Git ou dans les notes.
Sur une autre machine, fournir sa propre configuration locale.

## Parcours couverts

- Inscription, validation email et longueur, doublon, CSRF et hash.
- Refus des mots de passe de plus de 72 octets ou contenant un caractère nul,
  pour éviter troncature bcrypt ou erreur de hachage.
- Connexion, erreurs, renouvellement de session et déconnexion.
- Lecture du profil, modification de l’email et suppression.
- Validation des champs, confirmation, CSRF et méthodes HTTP.
- Isolation entre deux comptes, y compris avec un identifiant falsifié.
- Rejet d’une session dont le compte a été supprimé.
- Conservation du nombre de comptes après nettoyage.

Les mots de passe fictifs comportent des espaces périphériques et des
antislashs. Les tests vérifient que `Request::getPostRaw()` les préserve,
que l’inscription et la connexion les utilisent exactement, et qu’une
variante privée de ses espaces ou de son antislash est refusée.

Le lancement sous un sous-dossier et sur le Mac de Mayssae reste à vérifier
séparément. Un résultat positif n’est pas une garantie d’absence de tout défaut.

## Contrôle de style

Le contrôle PHP_CodeSniffer 4.0.4, standard PSR-12, a été effectué sur le modèle,
le contrôleur, les vues utilisateur et les tests.

Les vues, le modèle et les tests passent ce contrôle. Un écart reste dans le
contrôleur global `UserController` : son absence de namespace doit être résolue
avec les conventions de routage, d’autoload et de rendu du framework.
Le contrôle complet du périmètre n’est donc pas déclaré conforme à 100 %.

Les fonctions des tests sont dans `support/user-account-helpers.php` ;
`user-account.php` reste le point d’entrée à exécuter.
