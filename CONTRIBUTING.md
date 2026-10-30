# Circuit de livraison THILA

Le projet de la cliente est hébergé sur son compte Hostinger et son domaine `thila.eu`. Le dépôt GitHub appartient à `edenolam` ; le nom `thila` est proposé, à confirmer. Les identifiants Hostinger du projet `repassage` ne doivent pas être réutilisés.

Chaque changement passe par une branche dédiée et une pull request vers la branche principale `master`, comme dans `repassage`. Aucun push direct du code sur cette branche. Pour le premier raccordement, partir d’un dépôt privé initialisé avec un README, puis créer la branche de livraison du projet.

Exécuter `make check` avant de publier une PR. Le même `composer check` est lancé dans Docker et sur GitHub ; GitHub vérifie la suite sur SQLite et MariaDB. Les tests utilisent une base distincte et ne doivent jamais recevoir les accès de production.

Après fusion, GitHub prépare une archive immuable puis la livre si `HOSTINGER_DEPLOY_ENABLED=true` est défini dans les variables du dépôt. L’environnement GitHub `production` contient la clé SSH et les paramètres de l’hébergement de la cliente. Restreindre cet environnement à `master` et configurer la protection de branche pour imposer les contrôles ; les fichiers du dépôt ne règlent pas eux-mêmes ces paramètres GitHub.

Le déploiement conserve les secrets et les photos dans un dossier privé partagé, prépare le code hors de la racine web et remplace un dossier public physique. Il ne doit pas réinitialiser les textes ou les articles édités par la cliente. Les migrations doivent rester compatibles avec l’ancien code : le retour du dossier public précédent ne restaure pas la base.

Une intervention manuelle sur le serveur doit être convenue et documentée ; le circuit normal passe par GitHub. Rapporter séparément la PR, sa fusion, le résultat du déploiement et le contrôle HTTPS. Une configuration locale ou un test simulé réussi ne prouvent pas une publication réelle.
