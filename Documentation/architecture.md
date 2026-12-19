# Architecture de l’application

## Vue d’ensemble

TopicTrail est une application web monolithique Laravel : pages serveur Blade,
contrôleurs HTTP, services métier et modèles Eloquent partagent un même
déploiement. JavaScript et CSS sont construits avec Vite; il n’y a pas de
frontend SPA séparé.

```mermaid
flowchart LR
    Browser[Navigateur] --> Apache[Apache et PHP]
    Apache --> Router[Laravel routes/web.php]
    Router --> Controllers[Contrôleurs HTTP]
    Controllers --> Services[Services métier]
    Controllers --> Models[Modèles Eloquent]
    Services --> Models
    Models --> DB[(Base SQL)]
    Controllers --> Views[Templates Blade]
    Views --> Browser
    Services --> External[Services externes]
    External --> Services
    Vite[Vite: CSS et JavaScript] --> Assets[Assets publics compilés]
    Assets --> Browser
```

## Points d’entrée et couches

| Élément | Rôle |
|---|---|
| `src/public/index.php` | Entrée HTTP publique Laravel. Le serveur web doit exposer `src/public`, pas la racine du dépôt. |
| `src/bootstrap/app.php` | Assemble les routes, les middlewares et le traitement des exceptions. |
| `src/routes/web.php` | Routes des pages, formulaires, APIs JSON, outils et espaces privés. |
| `src/app/Http/Controllers/` | Validation des requêtes, orchestration des réponses et appels aux services. |
| `src/app/Services/` | Calculs, intégrations HTTP, conversions et règles métier. |
| `src/app/Models/` | Modèles Eloquent et relations vers les tables SQL. |
| `src/resources/views/` | Pages Blade, layouts, fragments SEO et interfaces d’administration. |
| `src/database/migrations/` et `src/database/seeders/` | Évolution du schéma et chargement de données initiales/de référence. |
| `src/public/` | Assets statiques, images sociales et fichiers publics. |

## Domaines fonctionnels

- **Contenu éditorial** : recettes, guides de cuisine, substituts d’ingrédients,
  nutrition.
- **Outils publics** : conversions de fichiers et d’unités, calculateurs,
  planification de repas et outils de cuisine.
- **Empreinte carbone** : calculs fondés sur des facteurs de référence stockés
  dans la base.
- **Social Admin** : import et promotion de recettes/outils sur Facebook,
  planification et paramètres de régies publicitaires.
- **Car Ownership Assistant** : suivi privé de véhicules, dépenses, carburant,
  entretien et compte client.
- **SEO et intégration agent** : sitemap, robots, métadonnées, flux de contenu
  et serveur MCP.

## Séparation des espaces authentifiés

L’espace Social Admin utilise le guard `web` et les comptes de la table `users`.
Car Ownership utilise le guard `car_ownership`, le modèle
`CarOwnershipUser` et la table `car_ownership_users`. Ces identités ne sont pas
interchangeables. Les routes de données Car Ownership exigent aussi un email
vérifié.

## Flux représentatifs

### Publication sociale

```text
Social Admin → SocialAdminController → FacebookPublisher
             → Facebook Graph API
```

Les publications planifiées sont envoyées à Facebook avec une date future.
Facebook assure ensuite la publication; l’application ne fait pas tourner un
scheduler pour chaque post. La synchronisation de statut est une action
manuelle depuis l’interface.

### Car Ownership

```text
Client → routes /car-ownership → guard car_ownership
       → contrôleur → service/modèle Eloquent → tables car_ownership_*
```

Les écritures carburant et leur dépense liée sont groupées dans une transaction.
Les requêtes de véhicule sont filtrées par le propriétaire connecté.

### Services externes

Les appels externes sont effectués côté serveur. Les intégrations actuelles
comprennent RapidAPI/Tasty, Nager.Date, NHTSA vPIC et Facebook Graph API.

## Déploiement courant du dépôt

Le `Dockerfile` construit une image Apache/PHP. `docker-compose.yml` orchestre
l’application et MySQL; phpMyAdmin est également défini pour le développement.
Les détails opérationnels et les limites de l’entrypoint sont dans
[Exploitation et déploiement](exploitation.md).
