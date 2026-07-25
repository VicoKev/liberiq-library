<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="300" alt="Laravel Logo"></a></p>

# Liberiq Library

Application de gestion de bibliothèque (catalogue, circulation, réservations, adhésions, pénalités, KYC, reporting) construite sur Laravel 13, Livewire 3 et Tailwind CSS v4.

## Stack technique

- PHP 8.5, Laravel 13
- Livewire 3 (interfaces réactives sans API séparée)
- Tailwind CSS v4 (config CSS-first)
- Pest 4 pour les tests, Larastan (PHPStan niveau 5) pour l'analyse statique, Pint pour le style
- spatie/laravel-permission (rôles/permissions), spatie/laravel-medialibrary (couvertures de livres), spatie/laravel-activitylog (audit)

## Démarrage local (sans Docker)

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
pnpm install
composer run dev
```

`composer run dev` lance en parallèle le serveur Artisan, le worker de queue, `pail` (logs) et Vite (assets).

## Démarrage avec Docker

Un environnement complet (app PHP-FPM, nginx, MySQL, worker de queue) est fourni via Docker Compose.

```bash
cp .env.example .env
docker compose build
docker compose up -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed --force
```

L'application est ensuite accessible sur `http://localhost:8080` (port configurable via `APP_PORT`).

- `app` : PHP-FPM 8.5, sans dépendances de développement, assets front déjà construits (`vendor/bin/pint`, `phpstan`, `pest` ne sont donc pas disponibles dans cette image — utilisez l'environnement natif pour le développement quotidien).
- `nginx` : sert `public/` et proxy les requêtes PHP vers `app`.
- `db` : MySQL 8.4, données persistées dans un volume nommé.
- `queue` : même image que `app`, exécute `php artisan queue:work`.

Le `Dockerfile` (cible `app`) peut aussi être construit seul pour un déploiement derrière un ingress/nginx géré ailleurs :

```bash
docker build --target app -t liberiq-library:latest .
```

## Qualité et tests

```bash
vendor/bin/pint --dirty --format agent   # style de code
vendor/bin/phpstan analyse --no-progress # analyse statique
php artisan test --compact               # suite de tests Pest
```

Ces mêmes étapes (plus `composer audit` et une validation de build Docker) peuvent être automatisées via une CI (GitHub Actions ou autre) au besoin.

## Sécurité

- En-têtes de sécurité (CSP, X-Frame-Options, HSTS en HTTPS, etc.) appliqués globalement via `App\Http\Middleware\SecurityHeaders`.
- Connexion, inscription, vérification OTP et renvoi de code sont limités en fréquence (`RateLimiter`).
- Checklist de mise en production : voir les commentaires en tête de `.env.example` (`APP_DEBUG=false`, `LOG_LEVEL=error`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`).

## License

Projet propriétaire construit sur le framework [Laravel](https://laravel.com), open-source sous licence [MIT](https://opensource.org/licenses/MIT).
