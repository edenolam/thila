# Circuit de livraison THILA

Le projet de la cliente est hébergé sur son compte Hostinger et son domaine `thila.eu`. Le dépôt GitHub est `edenolam/thila`. Les identifiants Hostinger du projet `repassage` ne doivent pas être réutilisés.

Chaque changement passe par une branche dédiée et une pull request vers la branche principale `master`, comme dans `repassage`. Aucun push direct du code sur cette branche. Pour le premier raccordement, partir d’un dépôt privé initialisé avec un README, puis créer la branche de livraison du projet.

Exécuter `make check` avant de publier une PR. Le même `composer check` est lancé dans Docker et sur GitHub ; GitHub vérifie la suite sur SQLite et MariaDB. Les tests utilisent une base distincte et ne doivent jamais recevoir les accès de production.

Le contrôle comprend PHP-CS-Fixer avec les conventions Symfony (indentation de
quatre espaces, espaces, imports et mise en forme) et PHPStan au niveau 6 avec les
extensions Symfony et Doctrine. PHPStan analyse `src/` et `tests/`, sans baseline
ni erreurs ignorées. Les métadonnées Doctrine sont chargées dans l’environnement
de test avec une URL SQLite isolée ; le cache Symfony de test est préparé avant
l’analyse. PHP-CS-Fixer couvre les fichiers PHP de `src/`, `tests/`, `config/`,
`public/`, `scripts/`, son propre fichier de configuration et `bin/console` ;
`config/reference.php`, généré par Symfony, est exclu.

- `make lint-php` : vérifier le style sans modifier les fichiers.
- `make fix-php` : corriger automatiquement le style.
- `make analyse` : exécuter PHPStan.

Sans Docker, avec PHP 8.4 ou supérieur et les dépendances de développement
installées, utiliser `composer lint:php`, `composer fix:php`, `composer analyse`
ou `composer check`. La pipeline vérifie le style sans le corriger et échoue si
l’un des contrôles échoue. Les outils sont des dépendances de développement et
ne sont pas installés dans l’archive de production.

Après fusion, GitHub prépare une archive immuable puis la livre si `HOSTINGER_DEPLOY_ENABLED=true` est défini dans les variables du dépôt. L’environnement GitHub `production` contient la clé SSH et les paramètres de l’hébergement de la cliente. Restreindre cet environnement à `master` et configurer la protection de branche pour imposer les contrôles ; les fichiers du dépôt ne règlent pas eux-mêmes ces paramètres GitHub.

Le déploiement conserve les secrets et les photos dans un dossier privé partagé, prépare le code hors de la racine web et remplace un dossier public physique. Il ne doit pas réinitialiser les textes ou les articles édités par la cliente. Les migrations doivent rester compatibles avec l’ancien code : le retour du dossier public précédent ne restaure pas la base.

Une intervention manuelle sur le serveur doit être convenue et documentée ; le circuit normal passe par GitHub. Rapporter séparément la PR, sa fusion, le résultat du déploiement et le contrôle HTTPS. Une configuration locale ou un test simulé réussi ne prouvent pas une publication réelle.
