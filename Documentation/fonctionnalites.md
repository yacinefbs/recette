# Fonctionnalités et routes

Les chemins ci-dessous sont définis dans `src/routes/web.php`. Les routes
peuvent imposer validation, authentification ou limitation de débit; consultez
leur déclaration avant d’intégrer un client.

## Pages publiques

| Domaine | Routes représentatives | Fonction |
|---|---|---|
| Accueil et recettes | `/`, `/recipes`, `/recipes/{id}`, `/category/{slug}` | Portail de recherche d’outils et navigation des recettes. Les recettes peuvent être importées via Tasty. |
| Guides | `/cooking-tips`, `/cooking-tips/{category}/{guide}` | Guides éditoriaux structurés par catégories. |
| Conversions de fichiers | `/tools/file-converter`, `/tools/{converter}` | CSV↔JSON, XML→JSON, PNG→JPG et JPG→PNG. |
| Outils de cuisine | `/tools/cooking-timer`, `/tools/cooking-converter`, `/tools/air-fryer-calculator`, `/tools/baking-calculator` | Minuteur, conversions culinaires, calculs de cuisson et de pâte. |
| Alimentation | `/tools/nutrition-calculator`, `/tools/ingredient-substitution`, `/tools/pantry-inventory`, `/what-can-i-cook` | Recherche nutritionnelle, substitutions et idées de recettes selon le contenu du garde-manger. |
| Coûts et dates | `/tools/electricity/*`, `/tools/fuel-cost-calculator`, `/tools/recipe-cost-calculator`, `/tools/working-days-calculator` | Estimations de coûts et calculs de jours ouvrés/jours fériés. |
| Carbone | `/tools/carbon-footprint-calculator`, `/tools/car-carbon-calculator`, `/tools/flight-carbon-calculator`, `/tools/electricity-carbon-calculator`, `/tools/household-carbon-calculator`, `/tools/personal-carbon-footprint` | Estimations fondées sur les facteurs UK Government 2026 disponibles dans la base. |
| Car Ownership | `/car-ownership`, `/car-ownership/cost-calculator` | Page d’information et calculateur public de coût de possession. |

Les calculateurs publics ne nécessitent pas de compte, sauf lorsqu’une route
spécifique indique le contraire.

## APIs publiques

| Méthode et chemin | Utilité |
|---|---|
| `POST /api/carbon/{car,flight,electricity,household,personal}` | Calcule une estimation carbone et renvoie un résultat JSON. |
| `GET /api/carbon/countries` et `/api/carbon/factors` | Expose les pays et facteurs carbone disponibles. |
| `GET /api/countries`, `/api/countries/{country}/regions`, `/api/holidays/{country}/{year}` | Fournit pays, régions et jours fériés. |
| `POST /api/working-days/{calculate,add,subtract}` | Opérations de jours ouvrés. |
| `POST /tools/file-converter/{converter}/convert` | Convertit un fichier et renvoie un téléchargement privé. |
| `GET /.well-known/mcp/server-card.json`, `POST /mcp` | Découverte et endpoint MCP Streamable HTTP. `GET /mcp` répond 405. |
| `GET /recipes/feed` | Flux de recettes; accès contrôlé par le jeton de flux configuré. |

Les routes de calcul et de recherche appliquent des limites de débit déclarées
dans `web.php`. Les réponses d’erreur ne sont pas toutes identiques : certaines
APIs renvoient `{success, message}`, le convertisseur renvoie un message JSON,
et les erreurs de validation Laravel suivent le format de la requête.

## Car Ownership Assistant — espace privé

Les routes sous `/car-ownership` incluent :

- inscription, connexion, déconnexion, vérification email et récupération du
  mot de passe;
- dashboard client et CRUD de véhicules;
- décodage VIN via NHTSA;
- dépenses, horaires d’entretien et historique des interventions;
- carburant/recharge et consommation moyenne;
- export JSON et suppression du compte.

Toutes les routes de données privées exigent `auth:car_ownership` et
`verified:car_ownership`. L’identité et les données de cet espace sont séparées
de Social Admin.

Le calcul de coût de possession ajoute le prix d’achat une fois, les coûts
opérationnels et les intérêts saisis. Il n’invente pas de valeur de revente;
le principal d’un prêt ne doit pas être ajouté comme dépense supplémentaire.
Le coût moyen par mile n’est affiché que si le kilométrage depuis l’achat est
connu et positif.

## Social Admin

Entrée : `/social-admin/login`; les sections protégées sont sous
`/social-admin`.

- **Recipes** : import Tasty, recherche, publication, planification et
  synchronisation de recettes Facebook.
- **Promote TopicTrail tools** : message éditable pour publier ou planifier des
  liens vers des pages publiques.
- **Advertising** : activation/désactivation de Google AdSense et Adsterra via
  la table `ad_provider_settings`.

La planification appelle directement Facebook Graph. Le statut local doit être
resynchronisé manuellement; les changements faits dans Meta Business Suite ne
sont pas automatiquement réconciliés.
