# Référencement de THILA

## Premier audit — 3 novembre 2026

Les pages publiques de https://thila.eu répondent en HTTP 200. L’accueil possède
un titre, une description et une URL canonique. Le fichier `robots.txt` référence
le sitemap ; celui-ci contient les pages publiques et les trois articles publiés.
La connexion à l’administration possède déjà une balise `noindex,nofollow`.

Cet audit ne prouve pas l’indexation effective par Google. Aucun accès Search
Console ni rapport de performance n’a été consulté.

## Améliorations techniques de cette branche

- Titres, descriptions et URL canoniques propres aux catégories et aux pages
  paginées. Les paramètres de suivi ne sont pas repris dans les URL canoniques.
- Actualisation des métadonnées quand le blog est filtré sans rechargement.
- Descriptions spécifiques aux mentions légales et à la confidentialité.
- Image de partage par défaut et métadonnées de carte sociale ; une illustration
  éditoriale remplace cette image pour les articles qui en disposent.
- Données structurées JSON-LD `Organization` et `WebSite` sur l’accueil public ;
  `BlogPosting` et `BreadcrumbList` sur les articles publics. Aucun SIRET, adresse,
  profil social ou auteur n’est inventé. Les aperçus privés et la démonstration
  ne reçoivent pas ces données structurées.
- Retrait de `Disallow: /connexion` pour permettre aux moteurs de lire la balise
  `noindex`. L’administration reste protégée par authentification et son chemin
  reste exclu dans `robots.txt`.
- Retrait de `lastmod` du sitemap : la date de publication n’est pas une date
  fiable de dernière modification. Elle reste renseignée comme `datePublished`
  dans les données structurées des articles. Ajouter un vrai suivi des dates de
  modification avant de réintroduire `lastmod` ou `dateModified`.

Les contenus enregistrés dans EasyAdmin ne sont pas écrasés par ces modifications.

## À travailler avec THILA

1. Positionnement confirmé par Julien : toute la France, avec les trois formats
   accompagnements, ateliers et conférences, tous importants. Ne pas ajouter de
   ville, de certification ou de modalité d’intervention non confirmée.
2. Définir les intentions de recherche autour de l’entrepreneuriat neuro-inclusif,
   de l’accessibilité cognitive et de l’accompagnement des entrepreneurs
   neurodivergents ; relier chaque intention à un contenu utile et vérifié.
3. Améliorer le titre et la description de l’accueil dans EasyAdmin, puis envisager
   des pages détaillées pour les offres prioritaires. Les sections de la page
   d’accueil ne constituent pas des pages indépendantes pour chaque offre.
4. Valider les articles publiés et identifier leur auteur réel avant d’ajouter une
   propriété `author`. Préparer un calendrier éditorial et des liens internes
   pertinents entre offres et articles.
5. Vérifier la propriété `thila.eu` dans Google Search Console, soumettre
   `https://thila.eu/sitemap.xml` et inspecter l’accueil et les articles après
   déploiement. Suivre l’indexation, les requêtes, les clics et les impressions.
6. Mesurer les performances sur mobile et les Core Web Vitals. Les images de marque
   sont des PNG haute définition : mesurer leur poids et leur impact avant une
   optimisation des formats, sans altérer le logo.
7. Compléter l’identité juridique et les informations de confidentialité, et
   confirmer les profils publics qui pourraient être reliés à THILA.

## Sources officielles

- Organisation : https://developers.google.com/search/docs/appearance/structured-data/organization
- Articles : https://developers.google.com/search/docs/appearance/structured-data/article
- Indexation et balise robots : https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag
- Sitemap : https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap

Ces améliorations aident les moteurs à interpréter le site ; elles ne garantissent
ni son indexation, ni une position, ni l’affichage d’un résultat enrichi.

## Pages des trois formats

Une page administrable est ajoutée pour chaque format, avec une présentation
spécifique, des liens depuis les offres de l’accueil, des liens entre formats,
un accès au contact et une entrée dans le sitemap. Les contenus sont initialisés
par `app:seed-content` pendant le déploiement, sans écraser les textes existants.
La migration `Version20261103190000` remplace uniquement les anciens titre et
description SEO par défaut par le positionnement commun des trois formats. Les
métadonnées personnalisées sont conservées. La signature visuelle de l’accueil
reste inchangée. Les modalités, tarifs et disponibilités restent à préciser lors
du contact ; aucune présence physique ou prestation à distance n’est présumée.
