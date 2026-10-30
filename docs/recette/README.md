# Vérifications de la livraison

Recette du 29 octobre 2026, en local.

- `make check test` : contrôles Composer, YAML, Twig, injection des services et schéma MariaDB réussis ; **11 tests fonctionnels et 106 assertions** dans Docker.
- Chrome : accueil à 320, 390, 768 et 1440 px ; blog et article à 390 et 1440 px ; pages légales à 390 px. Aucun débordement horizontal ni image cassée après chargement.
- Axe Core 4.10.3 : aucune violation signalée parmi les règles automatisées WCAG 2 A/AA et 2.1 AA sélectionnées, sur les dix variantes de pages. Le rapport conserve aussi le nombre de contrôles nécessitant une revue humaine.
- Menu mobile : ouverture, fermeture et Échap vérifiés ; navigation par liens et ancrages conservée sans JavaScript.
- Archive Hostinger décompressée dans un conteneur de production isolé : migrations et initialisation réussies ; routes publiques et pages d’erreur vérifiées ; exemples et portrait illustratif exclus même avec le mode démonstration activé par erreur ; dépendances de développement absentes.

Voir [accessibilite.json](accessibilite.json), [production.txt](production.txt) et les six captures PNG de ce dossier. Ces contrôles ne constituent pas un audit exhaustif des usages d’un lecteur d’écran, ni un test de l’hébergement ou du SMTP professionnels encore inconnus.
