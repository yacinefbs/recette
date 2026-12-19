# Modèle de données

Ce document décrit les migrations du dépôt; il ne constitue pas une lecture de
la base de production. Les tables réellement présentes doivent être vérifiées
dans l’environnement concerné.

## Vue relationnelle

```mermaid
erDiagram
    RECIPES }o--o{ COOKING_GUIDES : relie
    COOKING_GUIDE_CATEGORIES ||--o{ COOKING_GUIDES : classe
    NUTRITION_SOURCES ||--o{ FOODS : source
    FOODS ||--o{ FOOD_NUTRIENTS : decrit
    INGREDIENTS ||--o{ INGREDIENT_SUBSTITUTES : origine
    INGREDIENTS o|--o{ INGREDIENT_SUBSTITUTES : substitut
    CARBON_COUNTRIES o|--o{ CARBON_EMISSION_FACTORS : region
    CARBON_EMISSION_SOURCES ||--o{ CARBON_EMISSION_FACTORS : documente
    CAR_OWNERSHIP_USERS ||--o{ CAR_OWNERSHIP_VEHICLES : possede
    CAR_OWNERSHIP_VEHICLES ||--o{ CAR_OWNERSHIP_EXPENSES : enregistre
    CAR_OWNERSHIP_VEHICLES ||--o{ CAR_OWNERSHIP_MAINTENANCE_SCHEDULES : planifie
    CAR_OWNERSHIP_VEHICLES ||--o{ CAR_OWNERSHIP_MAINTENANCE_RECORDS : historique
    CAR_OWNERSHIP_MAINTENANCE_SCHEDULES o|--o{ CAR_OWNERSHIP_MAINTENANCE_RECORDS : correspond
    CAR_OWNERSHIP_VEHICLES ||--o{ CAR_OWNERSHIP_FUEL_RECORDS : releve
    CAR_OWNERSHIP_EXPENSES o|--o{ CAR_OWNERSHIP_FUEL_RECORDS : depense_liee
```

La relation recettes-guides est matérialisée par `cooking_guide_recipes`.
Le lien d’un enregistrement carburant vers une dépense est nullable; sa clé
n’est pas déclarée unique dans la migration.

## Données éditoriales et outils

| Tables | Contenu et relations |
|---|---|
| `recipes` | Identifiant Tasty unique, nom, description, temps, portions, nutrition, sections/instructions JSON, chemin d’image et état de publication sociale. |
| `cooking_guide_categories`, `cooking_guides`, `cooking_guide_recipes` | Guides structurés, métadonnées SEO, sections JSON, FAQ/sources et lien plusieurs-à-plusieurs vers les recettes. |
| `ingredients`, `ingredient_substitutes` | Catalogue d’ingrédients, alias, densité, ratios/composants JSON, tags alimentaires et allergènes. Une substitution peut pointer vers un ingrédient existant ou seulement avoir un nom. |
| `nutrition_sources`, `foods`, `food_nutrients` | Sources de données, aliments multilingues, unités/équivalences et valeurs nutritionnelles par 100 g. |
| `carbon_countries`, `carbon_emission_sources`, `carbon_emission_factors` | Pays, références et facteurs carbone versionnés par année, catégorie, activité, carburant et unité. |
| `ad_provider_settings` | Une ligne par fournisseur d’annonces, état activé et timestamps. |

Les seeders par défaut chargent les données carbone, nutrition et guides.
`IngredientSubstitutionSeeder` existe mais n’est pas appelé par le seeder
principal.

Les sections et ingrédients importés d’une recette sont sérialisés dans des
colonnes JSON de `recipes`; il n’existe pas de clé étrangère entre recettes et
`ingredients`. `Food` expose une relation Eloquent `hasOne` vers
`FoodNutrient`, mais la migration ne déclare pas de contrainte `UNIQUE` sur
`food_nutrients.food_id`.

## Car Ownership

| Table | Rôle et champs clés |
|---|---|
| `car_ownership_users` | Comptes clients indépendants : nom, email, vérification et mot de passe. |
| `car_ownership_password_reset_tokens` | Jetons de réinitialisation associés à l’email. |
| `car_ownership_vehicles` | Propriétaire, marque/modèle/année, carburant, odomètre, achat et informations véhicule. VIN et plaque sont stockés sous forme chiffrée par les casts Eloquent. |
| `car_ownership_expenses` | Dépenses par véhicule, catégorie, montant, date, odomètre et source (`manual` ou `fuel_tracker`). |
| `car_ownership_maintenance_schedules` | Tâches d’entretien et intervalles/dates/odomètres saisis par le client. |
| `car_ownership_maintenance_records` | Interventions réalisées; lien facultatif vers un horaire. |
| `car_ownership_fuel_records` | Pleins/recharges, quantité et unité (`gallons` ou `kwh`), prix, coût total et indicateur plein/charge complète. Peut référencer une dépense. |

Les clés étrangères prévoient la suppression en cascade des données d’un
véhicule et de son propriétaire. Supprimer un horaire met à NULL le lien
`schedule_id` de l’historique; supprimer une dépense met à NULL le lien
`expense_id` du relevé de carburant.

## Tables d’infrastructure

Laravel utilise également `users`, `password_reset_tokens`, `sessions`,
`cache`, `cache_locks`, `jobs`, `job_batches` et `failed_jobs`, selon la
configuration d’exécution.

## Ordre de création Car Ownership

Pour une création manuelle MySQL, respecter les dépendances suivantes :

1. `car_ownership_users` et `car_ownership_password_reset_tokens`
2. `car_ownership_vehicles`
3. `car_ownership_expenses` et `car_ownership_maintenance_schedules`
4. `car_ownership_maintenance_records`
5. `car_ownership_fuel_records`

Les index des horaires et interventions portent des noms courts explicites
(`idx_co_ms_vehicle_due_date`, `idx_co_ms_vehicle_due_mileage`,
`idx_co_mr_vehicle_service`) pour respecter la limite MySQL de 64 caractères.
La migration source correspondante est
`src/database/migrations/2026_12_19_170000_create_car_ownership_tables.php`.
