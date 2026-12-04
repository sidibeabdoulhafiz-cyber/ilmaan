# Plateforme ILMAAN

Monolithe modulaire : portail du groupe et sites des entités (`/`, `/creative`, `/academy`, `/sawa`), espace client, back-office équipe (`/admin`).

- Cahier des charges : `docs/cahier-des-charges-v1.2.docx` — fait foi.
- Stack et versions : `docs/STACK.md` · Décisions : `docs/DECISIONS.md` · Questions ouvertes : `docs/OPEN_QUESTIONS.md` · Déploiement : `docs/DEPLOYMENT.md`.

## Démarrer en local
```
composer install && npm ci
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run build && php artisan serve
```
Comptes de démo (local et recette uniquement, mot de passe dans `database/seeders/DemoUserSeeder.php`) : `admin@ilmaan.test`, `creative@ilmaan.test` (équipe, double authentification à configurer à la première connexion sur `/admin`), `client@ilmaan.test` (espace client sur `/connexion`).

## Qualité
```
vendor/bin/pint --test
vendor/bin/phpstan analyse
vendor/bin/pest
composer audit && npm audit --omit=dev
```
