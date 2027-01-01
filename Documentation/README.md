# Documentation TopicTrail

Documentation technique de l’application TopicTrail, rédigée à partir du dépôt
au 19 décembre 2026. Elle décrit le code présent, pas un état certifié de la
production. La base de production n’a pas été inspectée.

## Parcours

- [Architecture](architecture.md) — composants, couches et flux principaux.
- [Fonctionnalités et routes](fonctionnalites.md) — pages publiques, outils,
  interfaces privées et principales API.
- [Modèle de données](modele-de-donnees.md) — tables, relations et données de
  référence.
- [Exploitation et déploiement](exploitation.md) — Docker, configuration,
  migrations manuelles, tests et intégrations.
- [Sécurité et confidentialité](securite-et-confidentialite.md) — comptes,
  données personnelles, consentement et limites connues.

## Références dans le dépôt

- Routes web : `src/routes/web.php`
- Configuration Laravel : `src/config/`
- Migrations : `src/database/migrations/`
- Services : `src/app/Services/`
- Vues : `src/resources/views/`
- Tests : `src/tests/`
- Conteneur : `Dockerfile`, `docker-compose.yml`, `docker/entrypoint.sh`

Les fichiers du dépôt restent la source de vérité pour le comportement et le
schéma. Cette documentation doit être mise à jour lorsque ces contrats changent.

## Corrections SEO

- Règles détaillées : [seo-corrections-2027.md](seo-corrections-2027.md)
- Migration des champs SEO et des slugs des recettes :
  `src/database/migrations/2027_01_01_000000_add_seo_fields_to_recipes.php`
