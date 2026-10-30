# THILA

Site vitrine et blog réalisés avec Symfony 7.4 LTS, PHP 8.4, Twig, Doctrine et EasyAdmin, à partir des deux PDF THILA fournis. Docker pour le développement ; livraisons préparées pour Hostinger mutualisé ou VPS.

## Démarrer

Prérequis : Docker avec Compose et Make.

```bash
make install
make admin
```

`make install` construit les conteneurs, attend Apache et la fin de Composer, applique les migrations, initialise les textes et installe les trois exemples de la maquette. Les textes personnalisés ne sont pas écrasés. `make admin` demande une adresse et un mot de passe personnels ; aucun identifiant administrateur n’est livré dans les sources. Relancer cette commande avec la même adresse renouvelle le mot de passe.

- Site : http://localhost:8087
- Administration : http://localhost:8087/admin
- E-mails locaux : http://localhost:8027

Les ports se règlent avec `HTTP_PORT` et `MAILPIT_PORT` dans `.env`.

## Commandes

```bash
make help
make up                         # Relancer le projet
make logs                       # Suivre les journaux
make down                       # Arrêter sans supprimer les données
make test                       # Tests fonctionnels, base SQLite isolée
make check                      # Contrôles, tests et simulations du déploiement
make lint-php                   # Vérifier le style PHP et l’indentation
make fix-php                    # Corriger automatiquement le style PHP
make analyse                    # Analyse statique PHPStan, niveau 6
make console ARGS='debug:router'
make composer ARGS='show'
make hostinger-package          # Archive pour hébergement PHP mutualisé
```

Pour mettre à jour une installation issue de la base initiale :

```bash
make migrate
make console ARGS='app:seed-content --update-defaults'
make demo
```

L’option `--update-defaults` remplace uniquement les anciens textes restés identiques aux valeurs initiales ; les changements éditoriaux sont conservés.

Si une commande indique que le service `app` ne fonctionne pas, lancer `make up`
puis `make wait`. Après récupération de nouvelles dépendances, lancer
`make composer ARGS='install'`. Les commandes `make` utilisent le PHP 8.4 du
conteneur, indépendamment de la version PHP par défaut du terminal.

## Pages et administration

L’accueil comprend la présentation, la vision, les trois offres, l’approche, l’histoire de Nina, les trois derniers articles et le contact. Le blog possède ses catégories, sa pagination et des pages d’articles avec titre, chapeau, illustration, intertitres et texte aéré. Les pages légales sont éditables.

Dans l’administration, « Contenus du site » permet de modifier titres, introductions, textes, boutons, citation, signature et photos. « Articles du blog » permet de créer, modifier, prévisualiser, publier, dépublier et supprimer. Une date future programme la visibilité. La rubrique « Guide de prise en main » explique ces opérations sans commande technique.

Les fichiers acceptés sont JPEG, PNG et WebP, limités à 5 Mo et 5 000 pixels de côté. Une description est obligatoire pour les photos téléversées. Le HTML publié est filtré ; les intertitres issus de l’éditeur sont normalisés pour préserver le titre principal de la page.

Les données de développement sont persistées dans les volumes `database_data` et `app_uploads`. Les fichiers `config/content.json` initialisent les contenus ; les changements effectués dans l’administration sont enregistrés dans la base.

## Maquette et exemples

En développement, `.env.dev` active `DEMO_MODE=1` : le portrait illustratif et les trois exemples de blog permettent de vérifier les écrans fournis. Le premier exemple reprend le texte de la page Article du PDF ; les deux autres complètent la démonstration et restent à valider éditorialement.

Les articles marqués « Exemple de la maquette » sont toujours exclus de la production, même si une mauvaise configuration active `DEMO_MODE`. Pour publier un article à partir d’un exemple, valider son contenu et décocher ce champ. L’affichage automatique du portrait de démonstration est réservé au développement ; une photo enregistrée dans le contenu d’accueil s’affiche aussi en production. Les références et leurs sources sont documentées dans `public/assets/reference/README.md`.

À la demande de Julien, le portrait et les trois articles de la maquette ont été
enregistrés comme contenus publics dans la base de production. Leur publication
ne dépend plus du mode démonstration. Ils restent modifiables dans EasyAdmin ;
cette opération sur la base de production n’est pas reproduite automatiquement
par `make install` dans une autre base.

Le texte personnel reprend la maquette et doit être validé par Nina. Les éléments signalant la démonstration sont visibles uniquement dans l’aperçu local. Les articles et brouillons disposent d’un aperçu privé accessible à l’administrateur.

## Contact, référencement et accessibilité

Docker envoie les messages vers Mailpit. En production, renseigner `MAILER_DSN`, `CONTACT_FROM`, `CONTACT_TO` et `CONTACT_ENABLED=1` avec les paramètres réels. Aucun message n’est enregistré en base ; une erreur SMTP ne donne jamais lieu à une confirmation d’envoi.

Le formulaire comprend validation, CSRF, champ piège, limitation des tentatives et erreurs associées aux champs. Le site dispose d’un lien d’évitement, d’une navigation clavier, d’un menu mobile utilisable avec Échap et d’une navigation sans JavaScript. Les polices Cormorant Garamond et Inter sont hébergées localement avec leurs licences.

Le référencement comprend des titres et descriptions éditables, des adresses d’articles lisibles, les balises de partage, les URL canoniques, `robots.txt` et `sitemap.xml`. L’aperçu de démonstration est désindexé ; les brouillons sont privés. Aucun outil publicitaire ou de mesure d’audience n’est ajouté.

## Vérifications

`make test` initialise une base de test SQLite distincte de MariaDB. Les tests couvrent les parcours publics, l’authentification, la rédaction avec image, l’aperçu, la publication, la modification, la suppression, l’édition des pages, les derniers articles, les catégories, la pagination, les protections du contact et les erreurs SMTP.

`make check` exécute également PHP-CS-Fixer avec les conventions Symfony et
PHPStan au niveau 6 sur le code et les tests. Les lignes de journal correspondant
aux erreurs 404 et à l’échec SMTP sont attendues dans les tests de ces scénarios ;
le résultat final de PHPUnit indique si la suite a réussi.

La recette visuelle et le périmètre vérifié sont décrits dans [docs/conformite.md](docs/conformite.md). Les captures se trouvent dans [docs/recette](docs/recette). Les vérifications automatisées d’accessibilité complètent les contrôles de navigation et de mise en page ; elles ne constituent pas une certification.

## GitHub et Hostinger de la cliente

Le site est déployé sur l’offre Hostinger Premium de la cliente à l’adresse
https://thila.eu. La connexion MariaDB a été vérifiée et l’envoi du formulaire
vers `contact@thila.eu` a été confirmé par Julien. Le dépôt GitHub est
`edenolam/thila`. Voir [docs/github-hostinger.md](docs/github-hostinger.md) pour
les secrets, variables, conservation des données et contrôles de livraison ;
les constats de préparation qui y figurent décrivent l’état antérieur à la mise
en ligne.

`make check` et GitHub utilisent le même `composer check`. Le déploiement après fusion reste désactivé tant que `HOSTINGER_DEPLOY_ENABLED=true` n’est pas défini dans les variables du dépôt.

## Livraisons Hostinger alternatives

```bash
make hostinger-package
```

Produit `dist/thila-hostinger.tar.gz` avec les dépendances de production, le code privé dans `thila/` et les fichiers publics dans `public_html/`. Les chemins sont adaptés à cette organisation ; aucun secret local n’est embarqué.

Pour un VPS : copier `.env.prod.example` vers `.env.prod.local`, renseigner les paramètres, puis utiliser `make prod-config`, `make prod-up`, `make prod-migrate` et `make prod-admin`. Le fichier `compose.prod.yaml` est autonome, avec HTTPS via Caddy, MariaDB privée et stockage persistant.

Les instructions de déploiement, de sauvegarde et de restauration figurent dans [docs/hostinger.md](docs/hostinger.md).

## Informations nécessaires à la publication

Les informations juridiques de l’éditeur, les crédits et droits des visuels et
les modalités de conservation des données restent à compléter ou confirmer.
Nina Thilali OUSSADI est confirmée comme directrice de la publication ; son nom
et les coordonnées de l’hébergeur ont été ajoutés aux mentions légales publiques.
Les deux pages sont éditables dans EasyAdmin. Le
[brouillon juridique](docs/mentions-legales-confidentialite-brouillon.md) précise
les éléments manquants. Le texte « Notre histoire » publié a été adapté d’un
texte de Nina fourni par Julien ; il est conservé dans la base de production.

## Sans Docker

PHP 8.4 avec les extensions requises et Composer :

Les scripts Composer et les scripts de test appellent également `php`. Vérifier
donc que `php -v` indique PHP 8.4 ou supérieur avant de les lancer. Si le terminal
utilise une ancienne version, privilégier les commandes Docker ci-dessus.

```bash
php8.4 /usr/local/bin/composer install
php8.4 bin/console doctrine:migrations:migrate --no-interaction
php8.4 bin/console app:seed-content
php8.4 bin/console app:seed-demo
php8.4 bin/console app:create-admin
php8.4 -S 127.0.0.1:8087 -t public
```

Le `.env` utilise SQLite hors Docker. Le contact y reste désactivé jusqu’à configuration. Le serveur intégré est réservé au développement.
