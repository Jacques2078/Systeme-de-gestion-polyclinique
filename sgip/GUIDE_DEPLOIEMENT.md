# 📋 GUIDE DE DÉPLOIEMENT SGIP — XAMPP

## Structure finale du projet

```
C:/xampp/htdocs/sgip/
│
├── login.html                        ← Page de connexion (point d'entrée)
│
├── frontend/
│   ├── css/
│   │   └── style.css                ← Feuille de styles globale
│   ├── js/
│   │   └── api.js                   ← Client JS : fetch, toast, modal, session
│   └── pages/
│       ├── dashboard.html           ← Tableau de bord + graphiques
│       ├── patients.html            ← CRUD patients
│       ├── consultations.html       ← CRUD consultations
│       ├── examens.html             ← CRUD examens complémentaires
│       ├── soins.html               ← CRUD soins infirmiers
│       ├── employes.html            ← CRUD employés / médecins
│       ├── services.html            ← CRUD services hospitaliers
│       ├── factures.html            ← CRUD facturation
│       └── equipements.html         ← CRUD équipements
│
└── backend/
    ├── config/
    │   ├── db.php                   ← Connexion PDO MySQL
    │   └── helpers.php              ← CORS, JSON, validation
    └── api/
        ├── auth.php                 ← POST login
        ├── dashboard.php            ← GET statistiques
        ├── patients.php             ← CRUD patients
        ├── consultations.php        ← CRUD consultations
        ├── examens.php              ← CRUD examens
        ├── soins.php                ← CRUD soins
        ├── employes.php             ← CRUD employés
        ├── services.php             ← CRUD services
        ├── factures.php             ← CRUD factures
        └── equipements.php          ← CRUD équipements
```

---

## ÉTAPE 1 — Prérequis XAMPP

1. Ouvrir **XAMPP Control Panel**
2. Démarrer **Apache** → bouton [Start]
3. Démarrer **MySQL**  → bouton [Start]
4. Vérifier que les deux ont le statut vert

---

## ÉTAPE 2 — Copier le projet dans htdocs

1. Ouvrir l'explorateur Windows
2. Aller dans `C:\xampp\htdocs\`
3. Créer le dossier `sgip`
4. Copier **tout le contenu** du zip à l'intérieur :
   - `login.html` à la racine de `sgip/`
   - Dossier `frontend/` complet
   - Dossier `backend/` complet

Résultat : `C:\xampp\htdocs\sgip\login.html` doit exister.

---

## ÉTAPE 3 — Créer la base de données

### Option A — Via phpMyAdmin (recommandé)

1. Ouvrir : http://localhost/phpmyadmin
2. Cliquer **"Nouvelle base de données"** → nommer : `Hopital` → Créer
3. Cliquer sur la base `Hopital` → onglet **SQL**
4. Coller vos requêtes CREATE TABLE → **Exécuter**

### Option B — Via ligne de commande

```bash
cd C:\xampp\mysql\bin
mysql -u root -p
# mot de passe vide par défaut : appuyer Entrée
CREATE DATABASE Hopital;
USE Hopital;
# Coller les requêtes SQL ici
```

---

## ÉTAPE 4 — Vérifier la config DB

Ouvrir `backend/config/db.php` et vérifier :

```php
define('DB_HOST', 'localhost');   // ← ne pas changer
define('DB_NAME', 'Hopital');     // ← nom exact de votre BDD
define('DB_USER', 'root');        // ← utilisateur XAMPP par défaut
define('DB_PASS', '');            // ← mot de passe (vide par défaut)
```

> ⚠️ Si vous avez défini un mot de passe MySQL dans XAMPP,
> remplacez `''` par votre mot de passe.

---

## ÉTAPE 5 — Créer le premier utilisateur (compte admin)

Dans phpMyAdmin, sur la base `Hopital`, onglet **SQL** :

```sql
-- 1. Créer un employé admin
INSERT INTO Employe (nom, prenom, poste, date_embauche)
VALUES ('Admin', 'Système', 'Administrateur', CURDATE());

-- 2. Créer son compte utilisateur (mot de passe : admin123)
INSERT INTO UtilisateurBase (login, mot_de_passe, profil_acces, id_employe)
VALUES ('admin', 'admin123', 'administration', 1);
```

> En production, remplacez le mot de passe en clair par un hash PHP :
> `password_hash('votre_mdp', PASSWORD_DEFAULT)`

---

## ÉTAPE 6 — Accéder à l'application

Ouvrir le navigateur et aller à :

```
http://localhost/sgip/login.html
```

- **Login** : `admin`
- **Mot de passe** : `admin123`

---

## ÉTAPE 7 — Tester les APIs (facultatif)

Tester dans le navigateur ou avec un outil comme Postman :

```
GET  http://localhost/sgip/backend/api/patients.php
GET  http://localhost/sgip/backend/api/services.php
GET  http://localhost/sgip/backend/api/dashboard.php
POST http://localhost/sgip/backend/api/auth.php
     Body: {"login":"admin","mot_de_passe":"admin123"}
```

---

## Résolution des problèmes courants

| Problème | Cause | Solution |
|----------|-------|----------|
| Page blanche | Apache non démarré | Démarrer Apache dans XAMPP |
| `Connexion DB échouée` | MySQL arrêté ou mauvais mot de passe | Démarrer MySQL, vérifier db.php |
| `404 Not Found` | Mauvais chemin htdocs | Vérifier `C:/xampp/htdocs/sgip/login.html` |
| `CORS error` | Appel depuis file:// | Toujours utiliser `http://localhost/…` |
| Login refusé | Utilisateur non créé | Exécuter l'INSERT de l'étape 5 |
| Page sans style | Chemin CSS incorrect | Ouvrir via `http://localhost` et non en double-cliquant |

---

## Architecture de communication

```
Navigateur (HTML/JS)
        │
        │  fetch("http://localhost/sgip/backend/api/patients.php")
        ▼
    Apache (XAMPP)
        │
        │  Exécute le fichier PHP
        ▼
    PHP (backend/api/*.php)
        │
        │  PDO → MySQL query
        ▼
    MySQL (XAMPP)
        │
        │  Base de données "Hopital"
        ▼
    JSON  ← réponse remonte vers le navigateur
```

---

## Sécurisation pour mise en production

Si vous souhaitez déployer hors XAMPP :

1. **Hacher les mots de passe** avec `password_hash()` en PHP
2. **Implémenter JWT** ou sessions PHP pour l'authentification
3. **Restreindre CORS** : remplacer `*` par votre domaine réel
4. **Activer HTTPS** via Let's Encrypt
5. **Valider les entrées** côté serveur pour chaque champ
6. **Restreindre phpMyAdmin** en production

---

*SGIP v1.0 — Système de Gestion Intelligente de Polyclinique*
*Développé avec PHP 8 / MySQL / HTML5 / CSS3 / JavaScript Vanilla*
