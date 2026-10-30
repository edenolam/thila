# Déploiement Hostinger

Les sources sont préparées pour les deux offres possibles. Aucune connexion au compte Hostinger ni publication n’a été effectuée. L’offre, le domaine et les secrets restent à fournir.

## Hébergement web PHP (mutualisé)

### Préparer la livraison

```bash
make hostinger-package
```

Cette commande construit une image PHP 8.4 de production, installe les dépendances sans outils de développement et produit `dist/thila-hostinger.tar.gz` avec :

```text
thila/          code Symfony, vendor, configuration, console
public_html/    index.php adapté, CSS, JS, polices et images publiques
INSTALLATION.txt
```

Les deux dossiers sont voisins. L’archive contient les dépendances : Composer sur le serveur n’est donc pas requis pour cette installation. Les secrets, la base locale et les photos téléversées sont exclus. Pour une mise à jour, conserver `.env.local` et `public_html/uploads/images/`.

### Configurer Hostinger

1. Choisir PHP 8.4 avec Ctype, iconv, intl, mbstring, PDO MySQL, DOM/XML, fileinfo, zip et OPcache. Régler `upload_max_filesize` à 5M et `post_max_size` à 8M ou plus.
2. Créer une base MariaDB et un utilisateur dédié dans hPanel. Relever sa version exacte et l’hôte de connexion.
3. Décompresser les dossiers au niveau du domaine, en conservant `thila/` hors de `public_html/`. Ne jamais copier `vendor/`, `.env` ou `config/` dans le dossier public.
4. Avant d’exposer le domaine, créer `thila/.env.local` :

```dotenv
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=REMPLACER_PAR_UN_SECRET_ALEATOIRE
DEFAULT_URI=https://votre-domaine.fr
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@HOTE:3306/BASE?serverVersion=VERSION-MariaDB&charset=utf8mb4"
PUBLIC_DIR="%kernel.project_dir%/../public_html"
MAILER_DSN="smtp://UTILISATEUR:MOT_DE_PASSE@SERVEUR_SMTP:587"
CONTACT_FROM=site@votre-domaine.fr
CONTACT_TO=contact@votre-domaine.fr
CONTACT_ENABLED=1
DEMO_MODE=0
```

Générer le secret avec `php -r 'echo bin2hex(random_bytes(32));'`. Encoder les caractères réservés des identifiants dans les URL de connexion. Le SMTP doit être celui du fournisseur réellement utilisé ; le port et l’authentification doivent correspondre à ses paramètres.

5. Depuis `thila/`, avec le binaire PHP 8.4 disponible sur l’offre :

```bash
php bin/console doctrine:migrations:migrate --no-interaction --env=prod
php bin/console app:seed-content --env=prod
php bin/console app:create-admin --env=prod
php bin/console cache:clear --env=prod --no-debug
```

6. Autoriser PHP à écrire dans `thila/var/` et `public_html/uploads/images/`, sans permissions 777. Conserver les `.htaccess` livrés, notamment dans `uploads/`.
7. Activer HTTPS. Tester les pages, l’administration, le téléversement d’une image et la réception réelle du contact. Vérifier que `.env`, `vendor/` et `config/` sont inaccessibles par HTTP.

Si l’offre permet une racine de domaine personnalisée, le projet peut être déployé directement avec la racine sur son dossier `public/`, en gardant `PUBLIC_DIR="%kernel.project_dir%/public"`.

## VPS avec Docker

`compose.prod.yaml` est autonome. Il utilise une image de production sans montage des sources, MariaDB privée et Caddy pour HTTPS. Mailpit est absent de cette configuration.

```bash
cp .env.prod.example .env.prod.local
# Renseigner domaine, secrets aléatoires, base et SMTP dans .env.prod.local.
make prod-config
make prod-up
make prod-migrate
make prod-admin
```

Le DNS du domaine doit pointer vers le VPS ; les ports 80 et 443 doivent être accessibles à Caddy pour obtenir le certificat. `APP_SECRET` doit compter au moins 32 caractères aléatoires. Utiliser des mots de passe de base hexadécimaux pour simplifier leur insertion dans la DSN. L’entrée de l’application reconstruit le cache et prépare les permissions ; elle n’exécute pas les migrations automatiquement.

Les volumes `production_database`, `production_uploads`, `production_var`, `caddy_data` et `caddy_config` persistent entre les livraisons. `make prod-down` les conserve. Ne pas utiliser `down --volumes` sur une installation contenant des données à conserver.

Pour une livraison suivante : sauvegarder, mettre à jour les sources, lancer `make prod-up` puis `make prod-migrate`. Créer l’administrateur une seule fois ; la commande permet ensuite de renouveler son mot de passe.

## Sauvegarde et restauration

Sauvegarder ensemble la base MariaDB et les images téléversées. Sur VPS :

```bash
mkdir -p backups
umask 077
docker compose --env-file .env.prod.local -f compose.prod.yaml exec -T database sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" mariadb-dump --single-transaction --user="$MARIADB_USER" "$MARIADB_DATABASE"' > backups/thila.sql
docker compose --env-file .env.prod.local -f compose.prod.yaml exec -T app tar -czf - -C public/uploads images > backups/images.tar.gz
```

Pour restaurer sur une installation cible configurée, placer le site en maintenance, sauvegarder son état actuel, puis importer la base et les images :

```bash
docker compose --env-file .env.prod.local -f compose.prod.yaml exec -T database sh -c 'MYSQL_PWD="$MARIADB_PASSWORD" mariadb --user="$MARIADB_USER" "$MARIADB_DATABASE"' < backups/thila.sql
docker compose --env-file .env.prod.local -f compose.prod.yaml exec -T app tar -xzf - -C public/uploads < backups/images.tar.gz
docker compose --env-file .env.prod.local -f compose.prod.yaml exec -T app sh -c 'chown -R www-data:www-data public/uploads/images && php bin/console cache:clear --env=prod'
```

Sur mutualisé, utiliser l’export/import MariaDB de hPanel et une copie du dossier `public_html/uploads/images`. Tester d’abord la restauration sur une cible distincte. Les sauvegardes ne doivent pas être placées dans le dossier public.

## Informations manquantes pour publier

Domaine et offre Hostinger ; accès au déploiement ; adresse professionnelle et paramètres SMTP ; identité juridique, coordonnées de l’éditeur et hébergeur contractuel ; validation du texte de Nina ; photographies et droits de diffusion. Les pages légales restent des contenus éditables à compléter avec ces informations réelles.
