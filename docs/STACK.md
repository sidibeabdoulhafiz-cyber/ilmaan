# Stack technique (vérifiée le 05/12/2026 sur packagist.org, npmjs.com et php.net)

| Brique | Dernière stable | Retenue | Remarque |
|---|---|---|---|
| PHP | 8.6.0 (19/11/2026) | **8.4** | Laravel 13 : ^8.3 ; Pest 5 : ^8.4. Voir D002, Q20 |
| Laravel (framework) | 13.45.0 | ^13.45 | squelette laravel/laravel 13.11 |
| Filament | 5.12.4 | ^5.12 | un seul panneau `/admin`, MFA TOTP obligatoire |
| Livewire | 4.4.11 | ^4.4 (via Filament) | |
| Tailwind CSS | 4.3.5 | ^4.3 | plugin `@tailwindcss/vite` |
| Vite | 8.4.1 | ^8 | laravel-vite-plugin 3.2 |
| Alpine.js | 3.17.6 | via Livewire | |
| Tesseract.js | 7.0.0 | phase 1 | chargé à la demande |
| spatie/laravel-permission | 8.5.2 | ^8.5 | rôles en base + périmètre par entité |
| laravel/fortify | 1.44.0 | ^1.44 | authentification clients (headless) |
| pragmarx/google2fa-qrcode, bacon/bacon-qr-code | — | ^3 | requis par la MFA de Filament |
| Pest | 5.3.7 | ^5.3 | |
| Larastan | 3.16.0 | ^3.16, niveau 6 | |
| Pint | 1.32.3 | ^1.27 | PSR-12 / preset Laravel |
| minishlink/web-push | 11.0.1 | ^11.0 | push web autonome avec clés VAPID (CDC 13.2), bibliothèque libre, D041 |
| Laravel Boost | 2.11.1 | ^2.11 (dev) | guidelines, skills, serveur MCP |

Les versions exactes installées sont figées par `composer.lock` et `package-lock.json`. Skills : `.claude/skills/SKILLS.lock.md`.
Base de données : MySQL/MariaDB (recette, prod, local WAMP) ; SQLite en mémoire pour les tests.
