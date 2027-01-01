# Inventaire SEO - janvier 2027

## Domaine canonique

- Domaine préféré : `https://topictrail.me`
- Les variantes `http://topictrail.me`, `https://www.topictrail.me` et
  `http://www.topictrail.me` doivent rediriger en 301 vers l'apex.
- Le chemin et la requête doivent être conservés.

## Provenance des recettes

Les recettes actuellement importées proviennent de l'API Tasty/RapidAPI. Les
photos, textes, listes d'ingrédients et instructions restent soumis aux droits
de leur fournisseur ou propriétaire. La page affiche une attribution à Tasty
et une invitation à retirer le contenu lorsqu'une demande légitime est reçue.

Avant publication de nouveaux contenus issus de Tasty, chaque lot doit faire
l'objet d'une vérification documentaire. Les champs de base de données
`source_name`, `rights_status` et `indexable` permettent de suivre cette décision.

| Périmètre | Décision initiale |
|---|---|
| Recettes importées depuis Tasty | Conserver pour le moment avec attribution; statut `third_party_source_review` |
| Contenus dont les droits ne peuvent pas être vérifiés | Passer `indexable=false` plutôt que risquer une indexation |
| Photos, textes et instructions réutilisés | Enregistrer la licence ou retirer le contenu avant usage commercial |

## Vérification externe restante

- Bing Webmaster : connexion, soumission du sitemap et relevé des erreurs.
- Google Search Console : soumettre les nouvelles recettes importantes et suivre
  la canonicalisation pendant quatre semaines.
