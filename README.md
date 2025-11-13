# PostgreSQL Database Browser

Gestionnaire de base de données PostgreSQL minimaliste avec une UX moderne, accessible via navigateur web.

## Stack technique

- **Backend** : Symfony 6.4 (PHP 8.1+) avec Doctrine DBAL
- **Frontend** : Vue.js 3 (Composition API + TypeScript)
- **Base de données** : PostgreSQL uniquement

## Fonctionnalités

### ✅ Connexion PostgreSQL
- Formulaire de connexion simple (host, port, database, username, password)
- Test de connexion avant validation
- Stockage de la session côté Symfony
- Affichage clair des erreurs

### ✅ Navigation dans la structure
- Vue arborescente des schemas PostgreSQL
- Liste des tables par schema avec nombre de colonnes
- Affichage détaillé de la structure des tables (colonnes, types, contraintes, indexes)

### ✅ Éditeur SQL
- Éditeur CodeMirror 6 avec coloration syntaxique SQL PostgreSQL
- **Support des vim motions** (activable via checkbox)
- Exécution rapide avec `Ctrl+Enter`
- Historique des requêtes (50 dernières)

### ✅ Affichage des résultats
- Tableau des résultats pour les requêtes SELECT
- Affichage du nombre de lignes et du temps d'exécution
- Messages pour INSERT/UPDATE/DELETE
- Gestion des erreurs avec affichage lisible
- Limite automatique à 1000 lignes pour les SELECT

## Installation

### Prérequis

- PHP 8.1 ou supérieur
- Composer
- Node.js 18+ et npm
- PostgreSQL 12+

### Backend Symfony

```bash
# Installer les dépendances
composer install

# Configurer la variable d'environnement (optionnel, pour votre propre DB)
# Éditer .env et modifier DATABASE_URL si nécessaire

# Démarrer le serveur Symfony
symfony server:start
# Ou avec PHP built-in server
php -S localhost:8000 -t public
```

Le backend sera accessible sur `http://localhost:8000`

### Frontend Vue.js

```bash
# Aller dans le dossier frontend
cd frontend

# Installer les dépendances
npm install

# Lancer le serveur de développement
npm run dev
```

Le frontend sera accessible sur `http://localhost:5173`

## Configuration

### Backend

Les routes API sont configurées automatiquement via les attributs PHP dans les contrôleurs :

- `POST /api/connection/test` - Tester une connexion
- `POST /api/connection/connect` - Établir une connexion
- `POST /api/connection/disconnect` - Se déconnecter
- `GET /api/schemas` - Lister les schemas
- `GET /api/schemas/{schema}/tables` - Lister les tables d'un schema
- `GET /api/tables/{schema}/{table}` - Structure d'une table
- `POST /api/query` - Exécuter une requête SQL

### Frontend

L'URL de l'API est configurable dans `frontend/.env` :

```env
VITE_API_URL=http://localhost:8000/api
```

### CORS

Le backend est configuré pour accepter les requêtes du frontend en développement.
Configuration dans `config/packages/nelmio_cors.yaml`.

## Utilisation

1. **Démarrer le backend** : `symfony server:start` (depuis la racine)
2. **Démarrer le frontend** : `npm run dev` (depuis le dossier frontend)
3. **Ouvrir le navigateur** : `http://localhost:5173`
4. **Se connecter** : Remplir le formulaire de connexion avec vos identifiants PostgreSQL
5. **Explorer** : Naviguer dans les schemas et tables via la sidebar
6. **Requêter** : Écrire et exécuter des requêtes SQL dans l'éditeur

### Raccourcis clavier

- `Ctrl+Enter` (ou `Cmd+Enter` sur Mac) : Exécuter la requête
- Mode Vim : Activer via la checkbox "Mode Vim" dans la toolbar

## Architecture

### Backend

```
src/
├── Controller/Api/
│   ├── ConnectionController.php
│   ├── SchemaController.php
│   └── QueryController.php
└── Service/
    ├── DatabaseConnectionService.php
    ├── DatabaseSchemaService.php
    └── DatabaseQueryService.php
```

### Frontend

```
frontend/src/
├── components/
│   ├── connection/
│   │   └── ConnectionForm.vue
│   ├── schema/
│   │   └── SchemaSidebar.vue
│   ├── editor/
│   │   └── SqlEditor.vue
│   └── results/
│       └── QueryResults.vue
├── stores/
│   ├── connection.ts
│   ├── schema.ts
│   └── query.ts
├── services/
│   └── api.ts
├── types/
│   └── index.ts
└── App.vue
```

## Sécurité

- Validation stricte des inputs côté backend
- Blocage des requêtes SQL multiples (protection contre l'injection)
- CORS configuré pour le développement local
- Pas de stockage du mot de passe côté client (LocalStorage)
- Session côté serveur pour la gestion de connexion

## Limitations actuelles (MVP)

- Une seule connexion PostgreSQL à la fois
- Pas de multi-utilisateur
- Pas d'authentification de l'application (sécurité = PostgreSQL credentials)
- Pas d'export de données (CSV, JSON)
- Pas de visualisation ERD
- Pas de modifications de schéma (DDL)
- Limite de 1000 lignes pour les résultats SELECT

## Développement

### Linter et formatage

**Frontend :**
```bash
cd frontend
npm run lint          # Vérifier le code
npm run format        # Formater le code
```

**Backend :**
```bash
# Symfony suit les standards PSR-12
composer require --dev friendsofphp/php-cs-fixer
vendor/bin/php-cs-fixer fix src
```

### Build production

**Frontend :**
```bash
cd frontend
npm run build
```

Les fichiers de production seront dans `frontend/dist/`

## Prochaines améliorations possibles

- Export des résultats (CSV, JSON, Excel)
- Autocomplétion SQL avancée
- Gestion multi-connexions
- Favoris de requêtes
- Visualisation ERD
- Éditeur de données (UPDATE inline)
- Support d'autres bases de données (MySQL, SQLite)

## Licence

Propriétaire
