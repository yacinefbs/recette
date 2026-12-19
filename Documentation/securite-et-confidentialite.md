# Sécurité et confidentialité

## Authentification et autorisation

- Social Admin utilise le guard Laravel `web` et les comptes administrateurs
  de `users`.
- Car Ownership a son guard et sa table client propres. La connexion à l’un
  n’accorde pas l’accès à l’autre.
- Les données de véhicules exigent une session Car Ownership et une adresse
  email vérifiée. Les contrôleurs chargent les véhicules à travers le compte
  connecté plutôt que par identifiant seul.
- Les formulaires utilisent CSRF Laravel. L’exception déclarée dans
  `bootstrap/app.php` est limitée à `/mcp`; cet endpoint est limité en débit.
- Les routes sensibles (connexion, création de compte, recherche et calcul)
  déclarent des limites de requêtes dans `routes/web.php`.

## Données personnelles et fichiers

- VIN et plaque d’immatriculation sont castés en attributs `encrypted` par
  Eloquent. La valeur de `APP_KEY` doit être sauvegardée et rester stable;
  changer la clé sans stratégie de ré-encryption rend ces valeurs illisibles.
- Les comptes Car Ownership offrent un export JSON privé et une suppression de
  compte avec suppression en cascade des véhicules et enregistrements.
- Le convertisseur limite le fichier à 2 Mio, le CSV à 10 000 lignes/100
  colonnes et les images à 6 millions de pixels. Il renvoie le résultat en
  téléchargement avec `Cache-Control: no-store, private`; les fichiers uploadés
  ne sont pas destinés à être conservés.
- L’import Tasty, au contraire, télécharge et conserve les images de recettes
  dans `public/images/recipes`.

## Consentement, analytics et annonces

Le code inclut Google Analytics 4, Google Tag Manager et une intégration
Microsoft Clarity. Le fragment de consentement initialise le Consent Mode avec
les catégories refusées par défaut; la page vue GA est envoyée seulement si le
consentement est accordé, et Clarity n’est chargé qu’après consentement. GTM est
initialisé par le fragment analytique; vérifier la configuration et les tags
réellement publiés dans GTM lors d’une revue de conformité.

Les annonces sont conditionnées par les paramètres AdSense/Adsterra en base et
par le mécanisme de consentement du site. La désactivation d’un fournisseur
dans Social Admin invalide le cache applicatif des paramètres.

## Secrets et configuration

Ne pas committer `.env`, `APP_KEY`, jetons Facebook, clés RapidAPI ou mots de
passe SQL. Le dépôt contient `.env.example` à titre de modèle; il ne doit pas
servir de configuration de production. Désactiver le mode debug en production
et protéger les ports d’administration et de base de données.

## Limites fonctionnelles à ne pas surinterpréter

- Le décodeur VIN NHTSA ne fournit pas accidentologie, titre, propriétaire ni
  historique d’un véhicule.
- Le coût de possession n’est pas une estimation de valeur de marché; aucune
  valeur de revente n’est supposée par le dashboard.
- Les rappels d’entretien reposent sur les intervalles fournis par l’utilisateur,
  pas sur une base universelle du constructeur.
- Les facteurs carbone disponibles sont ceux configurés et chargés dans la
  base; l’estimation ne constitue pas un bilan de cycle de vie complet.
- Les horaires Facebook ne sont pas synchronisés automatiquement après envoi;
  vérifier l’état dans Meta Business Suite si un appel expire ou si une
  planification est modifiée.

## Revue avant mise en production

1. Vérifier les guards, les URLs, HTTPS, cookies et consentement sur le domaine
   réel.
2. Vérifier la clé d’application et les secrets via un gestionnaire adapté.
3. Vérifier que les migrations et seeders requis ont été exécutés dans le bon
   environnement.
4. Tester vérification email et réinitialisation avec le mailer de production.
5. Vérifier les permissions Facebook, les quotas API et le comportement de
   l’export/suppression sur un compte de test.
