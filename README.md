# SportRent – Location de matériel sportif (Symfony 7.4)

Projet du module **Développement des applications sécurisées**, réalisé en solo.
Thème : **Agence de location** (location de matériel sportif).

Les clients consultent les équipements (vélos, kayaks, tentes, raquettes...), les recherchent
selon leurs critères et les **réservent** pour une période. Les administrateurs gèrent tout
depuis un **dashboard** avec des statistiques.

---

## 1. Installation (Windows + XAMPP)

Prérequis : PHP 8.2+, MySQL/MariaDB (XAMPP), Composer.

```bash
# 1. Démarrer MySQL depuis le panneau XAMPP

# 2. Installer les dépendances (si le dossier vendor/ n'existe pas)
composer install

# 3. Créer le fichier .env.local (NON commité) avec :
#    APP_SECRET=une_longue_valeur_aleatoire
#    APP_ENV=prod
#    APP_DEBUG=0

# 4. Base de données (DATABASE_URL est dans .env)
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# 5. Données de démonstration (vide la base puis la remplit)
php bin/console doctrine:fixtures:load --env=dev

# 6. Vider le cache de production
php bin/console cache:clear

# 7. Lancer le serveur
php -S 127.0.0.1:9600 -t public
#   ou : symfony server:start --port=9600
```

Puis ouvrir **http://127.0.0.1:9600**

> Sur ce PC, Windows bloque les ports 8000 et 8080 (plages réservées par Hyper-V),
> c'est pourquoi on utilise le port 9600.

### Comptes de démonstration

| Rôle    | Email               | Mot de passe |
|---------|---------------------|--------------|
| Admin   | admin@sportrent.tn  | Admin1234    |
| Client  | client@sportrent.tn | Client1234   |
| Client  | sara@sportrent.tn   | Client1234   |

---

## 2. Entités (2 minimum demandées en solo, + User)

| Entité        | Champs principaux                                                     | Relations                              |
|---------------|-----------------------------------------------------------------------|----------------------------------------|
| `User`        | email, password (haché), roles, nom, prenom, telephone                | 1 user → N réservations                |
| `Categorie`   | nom                                                                   | 1 catégorie → N équipements            |
| `Equipement`  | nom, description, prixParJour, image, disponible                      | N équipements → 1 catégorie            |
| `Reservation` | dateDebut, dateFin, prixTotal, statut, createdAt                      | N réservations → 1 user, 1 équipement  |

Statuts d'une réservation : `en_attente` → `confirmee` ou `annulee`.

---

## 3. Fonctionnalités demandées

### Côté client (site web – template ThewayShop)
| Demandé dans le sujet                                   | Où                                                   |
|---------------------------------------------------------|------------------------------------------------------|
| S'inscrire                                              | `/inscription` – `RegistrationController`            |
| Se connecter / se déconnecter                           | `/connexion` – `SecurityController` + `security.yaml`|
| Consulter son compte                                    | `/mon-compte` – `CompteController`                   |
| Consulter la liste de ses réservations (et annuler)     | `/mes-reservations` – `CompteController`             |
| Afficher les équipements selon les critères demandés    | `/equipements?q=&categorie=&prixMax=` – `CatalogueController` |
| Réserver (à la place du panier)                         | `/equipements/{id}` – formulaire de dates            |

Le prix total est calculé automatiquement : **nombre de jours × prix par jour**.
Une réservation est refusée si l'équipement est déjà réservé sur la même période.

### Côté administration (`/admin`, réservé au ROLE_ADMIN)
| Demandé dans le sujet                       | Où                                                        |
|---------------------------------------------|-----------------------------------------------------------|
| Gérer les produits/services + **upload**    | `/admin/equipement` (CRUD + image) et `/admin/categorie`  |
| Gérer les réservations                      | `/admin/reservation` (CRUD + boutons Confirmer/Annuler + filtre) |
| Gérer les clients                           | `/admin/user` (liste, détail, modification, suppression)  |
| Afficher des statistiques                   | `/admin` (chiffres clés, réservations par statut, top équipements, équipements par catégorie) |

---

## 4. Sécurité (cours « Sécurité des applications Web »)

| Menace / sujet du cours | Protection mise en place | Fichier(s) |
|---|---|---|
| **Injection SQL** | Doctrine ORM + requêtes DQL avec **paramètres** (`:motCle` + `setParameter()`) = requêtes préparées. Aucune valeur utilisateur n'est collée dans une requête. Les entrées sont typées (`(int)`, `(float)`). | `src/Repository/*.php`, `CatalogueController` |
| **XSS** | 1) Filtrer les entrées : contraintes `Assert` (NotBlank, Length, Email, Regex, Positive...). 2) Échapper les sorties : Twig échappe automatiquement `{{ }}`, on n'utilise jamais `|raw`. | `src/Entity/*.php`, `templates/` |
| **CSRF** | Jeton CSRF (stocké en session) dans **tous** les formulaires : formulaires Symfony, connexion (`enable_csrf`), déconnexion (`logout_path()`), suppressions, annulation, changement de statut. Les actions qui modifient des données sont en **POST** uniquement. | `config/packages/csrf.yaml`, `security.yaml`, `_delete_form.html.twig` |
| **Mots de passe (hachage)** | Hachage `auto` (bcrypt/argon2 avec salt) – jamais en clair. Mot de passe fort exigé (8 caractères, lettre + chiffre). | `security.yaml`, `RegistrationController` |
| **Brute-force** | `login_throttling` : 5 essais max par minute. | `security.yaml` |
| **Accès non autorisé** | `access_control` : `/admin` → ROLE_ADMIN, `/mon-compte` et `/mes-reservations` → ROLE_USER. Un client ne peut annuler **que ses propres** réservations (sinon 403). | `security.yaml`, `CompteController` |
| **Upload de fichier** | Seulement des images (jpeg/png/webp), 2 Mo max ; nom de fichier nettoyé (slugger) + `uniqid()` ; extension devinée depuis le **contenu** (`guessExtension()`). | `EquipementType`, `Admin/EquipementController` |
| **Secrets** | `APP_SECRET` dans `.env.local` (ignoré par git). | `.gitignore` |
| **Mode production** | `APP_ENV=prod`, `APP_DEBUG=0` : pas de barre de debug ni de message technique, pages d'erreur personnalisées (403, 404, 500). | `templates/bundles/TwigBundle/Exception/` |

---

## 5. Intégration de la template (email 1)

- Ressources de la template copiées dans `public/` (`css/`, `js/`, `images/`, `webfonts/`) et appelées avec `{{ asset('...') }}`.
- Découpage en Twig avec héritage : `base.html.twig` + `partials/_header.html.twig` + `partials/_footer.html.twig`, et chaque page fait `{% extends 'base.html.twig' %}`.
- Structure de la template conservée (barre du haut, menu, recherche, slider, grille produits, footer).
- **Erreurs de la template d'origine corrigées** (pour que toutes les ressources se chargent sans erreur) :
  - `js/bootsnav.js.` (point en trop → 404) → `js/bootsnav.js`
  - `css/nice-select.css` importé mais absent → import retiré
  - `custom.js` utilise jQuery UI et NiceScroll qui n'étaient pas chargés → scripts ajoutés
  - police « FontAwesome » v4 dans le footer alors que la template contient Font Awesome 5 → corrigé dans `css/sportrent.css`

### Design (HTML / CSS / JS uniquement)

Le design moderne est une **couche par-dessus la template**, sans toucher à ses fichiers ni à la partie Symfony :

- `public/css/sportrent.css` : couleurs, police Outfit (fichier local `public/fonts/`), cartes, boutons, animations CSS. Chargé après `style.css`, il surcharge la template.
- `public/js/sportrent.js` : JavaScript simple sans librairie (apparition des blocs au défilement, compteurs, barre de progression, estimation du prix sur la page d'un équipement – le vrai prix reste calculé par Symfony).
- Images statiques dans `public/images/sportrent/` (slider, catégories, bandeaux) : elles ne sont **pas** en base de données. Les photos des équipements de démo sont dans `public/images/demo/`.
- Toutes les photos sont libres de droits (licence CC0 / domaine public, trouvées via Openverse et Wikimedia Commons).
- `framework.assets.version` (`config/packages/framework.yaml`) ajoute `?v=2` aux fichiers : le navigateur recharge le nouveau design au lieu de garder l'ancien en cache.

---

## 6. Commandes du cours utilisées

```
composer create-project symfony/skeleton sportrent
composer require webapp
php bin/console doctrine:database:create
php bin/console make:user
php bin/console make:entity
php bin/console make:migration
php bin/console doctrine:migrations:migrate
php bin/console make:crud      (Categorie, Equipement, Reservation, User)
```
