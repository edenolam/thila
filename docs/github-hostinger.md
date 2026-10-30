# GitHub edenolam → Hostinger cliente → thila.eu

## État

Le dépôt confirmé est `https://github.com/edenolam/thila`, sur la branche principale `master`. L’accès Git SSH fonctionne et le commit initial du projet est présent à distance. Le connecteur API GitHub utilisé dans cette session renvoie encore 404 pour ce dépôt : son autorisation reste nécessaire pour créer et suivre les PR et les Actions avec cet outil.

Le workflow, les scripts et leurs tests sont préparés dans le projet. Les réglages des secrets GitHub et des protections n’ont pas encore été modifiés. Les paramètres vérifiés sont proposés dans la branche `chore/hostinger-thila-eu`, sans fusion sur `master`. La connexion SSH `u206477495@82.25.113.135:65002` avec la clé dédiée fonctionne. L’empreinte du serveur correspond à celle fournie : `SHA256:6bHxo1XFm32AoC4oFzVQSDR6jc+plhuWPr4a//ByGD4`.

L’inspection en lecture seule a confirmé :

- dossier public `/home/u206477495/domains/thila.eu/public_html`, contenant uniquement `default.php` de Hostinger ;
- PHP CLI par défaut 8.3.36, donc insuffisant pour le projet ;
- PHP 8.4.27 disponible via `/opt/alt/php84/usr/bin/php`, avec les extensions nécessaires ;
- `composer`, `rsync`, `flock`, `tar` et `curl` disponibles ;
- dossier privé proposé `/home/u206477495/thila` encore absent.

Aucun fichier du serveur n’a été modifié pendant ces vérifications. Le binaire PHP 8.4 et les chemins ci-dessus sont les valeurs par défaut du script de déploiement ; les variables GitHub peuvent les surcharger.

## Circuit

1. Branche et PR vers `master`.
2. `check` exécute `composer check` sur PHP 8.4 avec SQLite puis MariaDB 11.4. Les tests et les migrations sont isolés de la production.
3. Après fusion, `package` construit `dist/thila-hostinger.tar.gz` sans dépendances de développement et le conserve comme artefact du commit.
4. Si la variable **du dépôt** `HOSTINGER_DEPLOY_ENABLED` vaut `true`, le job `deploy` récupère cet artefact et utilise l’environnement `production`.
5. Le serveur prépare une version privée, conserve les photos et la configuration, passe brièvement en maintenance, applique les migrations, active le dossier public et vérifie la version attendue par HTTPS puis l’accueil.
6. Une erreur après le début de la maintenance restaure l’ancien dossier public lorsqu’il existe. Les migrations déjà appliquées ne sont pas annulées automatiquement. Les anciens dossiers et la version échouée restent disponibles pour diagnostic.

Les PR n’ont pas accès à la clé de production et ne déclenchent pas de livraison. Un seul déploiement `thila.eu` peut s’exécuter à la fois. Ne pas activer le déploiement avant le raccordement et l’inspection de l’hébergement réel.

## Dépôt GitHub

Le dépôt et sa branche `master` existent déjà. Autoriser l’application GitHub connectée à accéder à `edenolam/thila`, puis proposer les évolutions dans une branche et une PR.

Dans les paramètres du dépôt :

- Créer l’environnement `production`, limité à `master`.
- Configurer les contrôles de la PR comme requis dans une règle de protection applicable au dépôt.
- Ajouter les secrets et variables ci-dessous.
- Définir `HOSTINGER_DEPLOY_ENABLED=true` **au niveau du dépôt** une fois le raccordement effectué. Sans cette variable, les contrôles et la préparation fonctionnent mais le déploiement est ignoré.

La disponibilité des protections dépend des fonctionnalités du compte GitHub ; leur activation doit être vérifiée dans l’interface, pas supposée à partir du workflow.

### Secrets de l’environnement production

| Nom | Contenu |
| --- | --- |
| `HOSTINGER_SSH_KEY` | Clé privée dédiée au déploiement de THILA, dont la clé publique est autorisée sur le compte Hostinger de la cliente |
| `HOSTINGER_KNOWN_HOSTS` | Facultatif : entrée SSH vérifiée. En son absence, le workflow utilise `config/hostinger_known_hosts`, dont l’empreinte a été confirmée |

Ne pas réutiliser la clé ou le `known_hosts` de `repassage` par simple copie. Vérifier l’empreinte de l’hôte avec celle indiquée dans le hPanel de la cliente. La clé privée se renseigne dans GitHub, jamais dans le code, les logs ou la conversation.

### Variables de l’environnement production

| Nom | Contenu |
| --- | --- |
| `HOSTINGER_HOST` | `82.25.113.135` (valeur par défaut du script) |
| `HOSTINGER_PORT` | `65002` |
| `HOSTINGER_USER` | `u206477495` (valeur par défaut du script) |
| `HOSTINGER_PUBLIC_DIR` | `/home/u206477495/domains/thila.eu/public_html` |
| `HOSTINGER_APP_ROOT` | `/home/u206477495/thila` (dossier privé à préparer) |
| `HOSTINGER_PHP_BIN` | `/opt/alt/php84/usr/bin/php` ; ne pas utiliser `php`, actuellement en 8.3 |

Exemples de **structure**, à vérifier avant toute utilisation :

```text
/home/UTILISATEUR/thila/                         HOSTINGER_APP_ROOT
  shared/.env.local                             configuration privée
  shared/uploads/images/                        photos persistantes
  releases/COMMIT-RUN-TENTATIVE/thila/            code et vendor privés
  backups/before-COMMIT-RUN-TENTATIVE/           ancien dossier public
/home/UTILISATEUR/domains/thila.eu/public_html/   HOSTINGER_PUBLIC_DIR
```

Le dossier public reste physique. Son point d’entrée utilise le code privé de la version activée ; `uploads/images` renvoie au stockage persistant partagé.

## Préparation unique du serveur

Ces opérations demandent les vrais chemins et un accès au compte de la cliente. Avant de raccorder la pipeline, inspecter la version PHP, les extensions, le dossier du domaine, les permissions, les éventuels fichiers déjà présents et les commandes `bash`, `flock`, `rsync`, `tar` et `curl`. Sauvegarder tout contenu existant avant une première livraison.

Créer le dossier privé partagé puis son fichier `.env.local` avec des permissions réservées au compte SSH. Renseigner sur le serveur, sans afficher ni commiter les valeurs :

```dotenv
APP_ENV=prod
APP_DEBUG=0
APP_SECRET=SECRET_ALEATOIRE_REEL
DEFAULT_URI=https://thila.eu
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@HOTE:3306/BASE?serverVersion=VERSION-MariaDB&charset=utf8mb4"
MAILER_DSN="smtp://UTILISATEUR:MOT_DE_PASSE@SERVEUR_SMTP:587"
CONTACT_FROM=ADRESSE_PROFESSIONNELLE_REELLE
CONTACT_TO=DESTINATAIRE_REEL
CONTACT_ENABLED=1
DEMO_MODE=0
```

Le déploiement fixe `PUBLIC_DIR` au chemin public configuré. Générer `APP_SECRET` avec `php -r 'echo bin2hex(random_bytes(32));'`. Les comptes de base et les adresses e-mail doivent appartenir au projet de la cliente. Le domaine doit pointer vers son hébergement avec un certificat HTTPS valide avant le contrôle public.

L’accès administrateur se crée ensuite sur le serveur avec `php bin/console app:create-admin` depuis le dossier privé de la version active. L’exécution de cette commande et le test réel des e-mails restent des opérations de raccordement à effectuer quand les accès seront disponibles.

## Conservation et retour arrière

- La base n’est jamais remplacée par une base locale ou de test.
- `app:seed-content` initialise les contenus manquants sans rétablir les textes par défaut ni remplir les champs volontairement vidés par la cliente.
- Les photos existantes sont importées sans écraser les fichiers partagés ; les versions suivantes utilisent le même dossier persistant.
- La configuration privée est liée depuis le dossier partagé ; l’archive n’en contient pas de copie.
- Une courte maintenance bloque aussi les écritures administrateur pendant la migration et la bascule.
- `/health` vérifie la connexion à la base et renvoie l’identifiant de version, sans identifiants privés. La pipeline doit retrouver la version du commit livré, pas simplement un HTTP 200 d’une ancienne installation.
- Le retour arrière remet les fichiers précédents, sans annuler les migrations ni supprimer les photos. Pour restaurer la base, utiliser une sauvegarde selon une procédure distincte adaptée au changement concerné.

## Vérifications locales

```bash
make check
make test-deploy
```

Les simulations exécutent le véritable script d’activation avec des services remplacés localement : réussite, échec de migration, échec du contrôle de version, échec de l’accueil. Elles vérifient la conservation de la configuration et des photos, la suppression de la maintenance et le maintien du dossier public physique.

L’accès SSH réel, les chemins et le binaire PHP 8.4 ont été inspectés séparément. Les tests simulés ne valident pas les permissions d’écriture, le DNS, le certificat, le cache PHP web ni le SMTP de la cliente. La version PHP utilisée par le site web doit aussi être réglée sur 8.4 dans hPanel avant publication.

Références : [environnements GitHub Actions](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/control-deployments), [accès SSH Hostinger](https://www.hostinger.com/support/1583645-how-to-enable-ssh-access-in-hostinger/).

## Clé SSH dédiée préparée localement

La paire de clés se trouve dans `~/.ssh/thila_hostinger` et `~/.ssh/thila_hostinger.pub`. La clé privée n’est pas dans le projet et ne doit jamais y être copiée. Seule la clé publique doit être importée et autorisée dans le hPanel de la cliente.

Empreinte de cette **clé cliente de déploiement** : `SHA256:ZhGPpKS02aj28UeRoDeiLuCXhzJlgqsophXFmT8Mm7w`. Elle est distincte de l’empreinte du serveur donnée plus haut.

Après autorisation, inspection avec la clé dédiée et l’hôte vérifié :

```bash
ssh -i ~/.ssh/thila_hostinger -o IdentitiesOnly=yes -o UserKnownHostsFile=~/.ssh/thila_hostinger_known_hosts -o StrictHostKeyChecking=yes -p 65002 u206477495@82.25.113.135
```

La clé privée locale servira ensuite à renseigner `HOSTINGER_SSH_KEY` dans l’environnement GitHub `production`. Son contenu ne doit pas être envoyé dans la conversation.
