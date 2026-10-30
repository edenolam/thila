# Recette THILA — cahier des charges et maquette

Références : `THILA_cahier_des_charges_actualise_histoire_blog.pdf` (2 pages) et `THILA_maquette_UX_a_envoyer.pdf` (11 pages), remis par le client. Ce document distingue la réalisation de l’application des informations et accès encore nécessaires à sa publication.

## Correspondance avec les documents

| Exigence / écran | Réalisation | Vérification |
| --- | --- | --- |
| Identité lumineuse, ivoire, bleu pétrole, champagne, ciel et or rosé | Palette et typographies locales Cormorant Garamond / Inter ; facettes, traits et orbites sobres | Captures desktop et mobile ; contrastes corrigés |
| Accueil, promesse et deux boutons | Promesse, trois publics, découverte des offres et contact ; portrait de référence dans l’aperçu | Ancrages, affichage et navigation clavier |
| Vision | Texte du document, citation, trois mots-clés | Lecture et édition du contenu |
| Trois offres | Entrepreneurs, structures, organisations ; cartes et appels à l’action différenciés | Dispositions à trois colonnes puis une colonne ; liens vers contact |
| Approche | Fond bleu clair ; trois étapes et textes repris de la maquette | Desktop, tablette, mobile |
| Histoire | Première personne et signature de Nina, texte du PDF ; photo remplaçable depuis l’administration | Texte et portrait restent à valider par Nina |
| Blog sur l’accueil | Trois derniers articles visibles, triés par date puis identifiant | Test du nombre, de l’ordre et de l’exclusion des brouillons / exemples |
| Contact | Nom, e-mail, structure facultative et message ; formulaire sur fond bleu | Envoi dans Mailpit, validation, CSRF, spam, limite de tentatives et échec SMTP |
| Page Blog autonome | Introduction du PDF, trois catégories, cartes illustrées et pagination | Filtrage et absence de lien vers une page vide |
| Article | Titre, chapeau, illustration, intertitres, lecture aérée et retour au blog | Publication réelle depuis l’administration et test des niveaux de titres |
| Responsive | Menu simplifié, sections et cartes sur une colonne, blog et article lisibles | Accueil à 320, 390, 768 et 1440 px ; blog et article à 390 et 1440 px |
| Édition sans technique | EasyAdmin, emplacements nommés, éditeur riche, images et boutons | Parcours d’édition testé et guide intégré dans `/admin/guide` |
| Publier, modifier, supprimer les articles | Brouillon, aperçu privé, publication immédiate ou future, modification et suppression avec confirmation | Parcours complet par les formulaires administrateur |
| Accessibilité | Labels, erreurs associées aux champs, lien d’évitement, focus, navigation clavier, descriptions d’images, menu avec Échap | Axe Core sur les pages publiques et contrôles manuels ciblés |
| Rapidité | Pas de framework JS public, pas de vidéo ou animation lourde ; images légères et différées ; polices locales | Inspection des ressources et absence d’images cassées après chargement |
| SEO de base | Métadonnées, partage, URL canoniques, slugs, robots et sitemap ; brouillons privés | Tests du sitemap et des pages visibles / invisibles |
| Mentions légales et confidentialité | Pages et administration des contenus livrées | Identité juridique, hébergeur contractuel et informations de traitement réelles à fournir |
| Docker | PHP / Apache, MariaDB, Mailpit et volumes persistants | Application et migrations vérifiées avec MariaDB ; tests exécutables dans Docker |
| Hostinger mutualisé | Archive construite avec dépendances et séparation `thila/` / `public_html/` | Construction et vérification de la livraison relocalisée |
| Hostinger VPS | Image de production, Compose distinct, HTTPS Caddy, base privée et volumes | Construction et validation de configuration ; pas de déploiement distant |
| Accès et prise en main | Création / renouvellement interactif du compte personnel, guide dans l’administration, documentation de déploiement | Authentification testée ; aucun mot de passe par défaut |
| Hors périmètre | Aucun paiement, boutique, espace membre public, réservation ou animation lourde | Inspection des routes et interfaces |

## Captures

- [Accueil desktop](recette/accueil-desktop.png)
- [Accueil mobile](recette/accueil-mobile.png)
- [Blog desktop](recette/blog-desktop.png)
- [Blog mobile](recette/blog-mobile.png)
- [Article desktop](recette/article-desktop.png)
- [Article mobile](recette/article-mobile.png)

Les exemples de blog et le portrait sont signalés dans l’aperçu. Ils ne doivent pas être confondus avec des contenus définitifs fournis par Nina.

## Tests et limites

La suite fonctionnelle couvre la création d’un article avec téléversement réel, l’aperçu du brouillon, la publication, la modification et la suppression ; l’édition des textes ; les images invalides ou non décrites ; l’ordre des trois derniers articles ; le filtrage ; la pagination à neuf articles ; le sitemap ; les protections du contact et une panne SMTP.

Les contrôles navigateur portent sur l’accueil, le blog, un article, les mentions légales et la confidentialité, en plusieurs tailles d’écran. Les contrastes insuffisants et le débordement initial à 320 px ont été corrigés. Le rapport automatisé Axe Core est conservé dans `recette/accessibilite.json`. Aucun résultat automatisé ne suffit à certifier seul la conformité globale ou tous les usages d’un lecteur d’écran.

La production est vérifiée dans un environnement local isolé ; le certificat du vrai domaine, le SMTP professionnel et l’infrastructure Hostinger ne peuvent être validés avant fourniture des accès et paramètres.

## Éléments qui restent à fournir ou valider

| Élément | Ce qui est disponible | Ce qui manque |
| --- | --- | --- |
| Hébergement et domaine | Livraisons mutualisé et VPS prêtes dans le dépôt | Offre exacte, domaine et accès |
| Contact professionnel | Formulaire et envoi testés avec Mailpit | Adresse réelle, paramètres SMTP et test de réception externe |
| Histoire de Nina | Texte repris de la maquette et administrable | Validation de la fondatrice |
| Photographies | Emplacements, remplacement et descriptions administrables | Photos autorisées et validation des droits du portrait / visuels de référence |
| Articles définitifs | Trois exemples pour la recette, éditeur et publication opérationnels | Validation / rédaction éditoriale par THILA |
| Informations légales | Deux pages complètes en structure et éditables | Identité et coordonnées juridiques, hébergeur contractuel et traitement réel des messages |
| Compte personnel | Création et renouvellement avec `make admin` | Adresse et mot de passe choisis par le titulaire |
| Devis et prise en main | Guide livré et parcours documentés | Accord commercial éventuel entre Julien et Nina ; aucune valeur supposée |

Ces éléments ne sont pas déclarés terminés et aucune identité, coordonnée ou validation n’a été inventée.
