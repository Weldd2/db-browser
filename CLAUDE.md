## Contexte du projet

Je veux créer un gestionnaire de base de données PostgreSQL minimaliste avec une UX moderne, accessible via navigateur web.

## Contraintes techniques

**Stack imposée :**
- Backend : Symfony (PHP) avec Doctrine DBAL
- Frontend : Vue.js 3 (Composition API)
- Base de données cible : PostgreSQL uniquement

**Périmètre fonctionnel strict :**
- Gestion d'UNE SEULE connexion PostgreSQL à la fois
- Pas de multi-user, pas d'authentification complexe
- Environnement de développement local (pas de déploiement cloud dans l'immédiat)

## Features attendues

### 1. Connexion à PostgreSQL
- Formulaire simple : host, port, database, username, password
- Stockage temporaire de la connexion (session ou LocalStorage côté front)
- Test de connexion avant validation
- Affichage clair des erreurs de connexion

### 2. Navigation dans la structure
- Vue arborescente des schemas PostgreSQL
- Liste des tables par schema
- Affichage de la structure d'une table (colonnes, types, contraintes)
- **UX prioritaire** : navigation fluide, pas de multiples clics, tout accessible rapidement

### 3. Éditeur SQL
- Intégration de CodeMirror 6 ou Monaco Editor
- Coloration syntaxique SQL (dialecte PostgreSQL)
- **IMPORTANT** : Support des vim motions (extensions disponibles pour les deux éditeurs)
- Possibilité d'exécuter la requête (Ctrl+Enter ou équivalent)
- Historique basique des requêtes exécutées

### 4. Affichage des résultats
- Tableau simple avec les résultats de la requête
- Affichage du nombre de lignes retournées
- Affichage du temps d'exécution
- Gestion des erreurs SQL (affichage lisible de l'erreur PostgreSQL)
- Pas besoin de pagination dans le MVP (limiter à 1000 lignes par exemple)

## Principes d'architecture

**Backend Symfony :**
- API REST simple (pas de GraphQL)
- Utiliser Doctrine DBAL (pas l'ORM) pour exécuter les requêtes SQL brutes
- Routes principales :
  - POST `/api/connection/test` - tester une connexion
  - POST `/api/connection/connect` - établir la connexion
  - GET `/api/schemas` - lister les schemas
  - GET `/api/schemas/{schema}/tables` - lister les tables d'un schema
  - GET `/api/tables/{schema}/{table}` - structure d'une table
  - POST `/api/query` - exécuter une requête SQL

**Frontend Vue.js :**
- SPA simple (pas de SSR)
- Pinia pour la gestion d'état (stockage connexion active, historique requêtes)
- Composition API partout
- Utilisation de https://ui.shadcn.com/docs/components comme langage visuel

**Sécurité :**
- Côté Symfony : validation stricte des inputs
- Pas d'exécution de requêtes multiples (bloquer les `;` sauf dans les strings)
- Protection contre les injections SQL (même si l'utilisateur a déjà accès à la DB)
- CORS configuré correctement entre Symfony et Vue

## Ce que je NE veux PAS

- Pas de gestion multi-connexions simultanées
- Pas de visualisation graphique des relations entre tables (pas de ERD)
- Pas d'export de données (CSV, JSON) dans le MVP
- Pas de système d'autocomplétion SQL avancé
- Pas de gestion des migrations ou modifications de schéma
- Pas de Docker dans les premières versions (développement en local)

## UX/UI prioritaire

L'objectif principal est d'avoir une **navigation fluide et rapide** :
- Pas de multiples niveaux de clics comme dans pgAdmin
- Sidebar avec l'arborescence toujours visible
- Zone principale divisée : éditeur en haut, résultats en bas
- Tout accessible au clavier (raccourcis importants)
- Design épuré, pas de surcharge visuelle

## Livrables attendus

1. Structure du projet Symfony (routing, controllers, services)
2. Structure du projet Vue.js (composants, stores, services API)
3. Configuration Docker (optionnel pour après le MVP)
4. Documentation basique d'installation et utilisation

## Questions ouvertes

- Stockage de la connexion : LocalStorage côté front ou session côté Symfony ?
- Limitation du nombre de résultats : hard limit à 1000 lignes ou paramétrable ?
- CodeMirror 6 vs Monaco Editor : lequel préfères-tu ? (les deux supportent vim)


