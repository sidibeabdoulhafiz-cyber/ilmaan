# Déploiement LWS (recette puis production)

**Statut : préparé, non exécuté.** L'offre LWS n'est pas connue (Q02, Q20, Q21). La recette ne sera mise en ligne qu'après les vérifications ci-dessous (CDC 16).

## 1. Vérifications à faire chez LWS (CDC 16)
| Point | Attendu | Résultat |
|---|---|---|
| Version PHP | 8.4 (8.3 minimum, voir D002) | à vérifier |
| Extensions | intl, mbstring, gd ou imagick, zip, fileinfo, bcmath, pdo_mysql, curl, openssl | à vérifier |
| SSH + Composer | oui (sinon SFTP + vendor/ envoyé par la CI) | à vérifier |
| Cron à la minute | `* * * * * php /chemin/current/artisan schedule:run` | à vérifier |
| Limites | mémoire ≥ 256 Mo, durée d'exécution, processus, disque | à vérifier |
| SSL gratuit | oui | à vérifier |
| Racine web sur `public/` | sinon : contenu de `public/` dans le dossier web, application hors racine | à vérifier |
| Node.js | non requis : `public/build` est compilé par la CI | — |
| MySQL / MariaDB | version, taille max | à vérifier |
| Sauvegardes | fréquence, rétention | à vérifier |

## 2. Configuration mutualisé (`.env` de recette, jamais dans Git)
```
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://recette.<domaine>        # TODO(owner) Q13, Q21
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log                          # Brevo en phase 1 (Q23)
VAPID_PUBLIC_KEY=                        # php artisan push:keys, une seule fois (D041)
VAPID_PRIVATE_KEY=
VAPID_SUBJECT=mailto:<adresse de contact> # TODO(owner) Q51
```
Le planificateur lance `queue:work --stop-when-empty --max-time=50 --tries=3` chaque minute : c'est lui qui envoie les emails. Sans la tâche cron, aucun email ne part.

## 3. Arborescence sur le serveur
```
~/ilmaan/
  releases/<horodatage>/   # une version par déploiement (3 conservées)
  shared/.env              # secrets, créé à la main
  shared/storage/          # fichiers persistants
  current -> releases/...  # lien symbolique
~/www (racine web) -> ~/ilmaan/current/public
```
Si le lien symbolique de la racine web ou `storage:link` est bloqué : copier `public/` dans la racine web et adapter `index.php` (chemins vers `~/ilmaan/current`) ; servir les fichiers publics par une route.

## 4. Automatisation
- `.github/workflows/ci.yml`, job `deploy-staging` : actif quand la variable de dépôt `STAGING_ENABLED=true` et les secrets `STAGING_SSH_HOST`, `STAGING_SSH_USER`, `STAGING_SSH_KEY`, `STAGING_SSH_PATH` sont définis.
- Script : `deploy/deploy.sh` (rsync, migrations `--force`, `optimize`, bascule atomique).
- Protection par mot de passe de la recette : `.htaccess` + `.htpasswd` dans la racine web (identifiants à fournir, Q21).

## 5. Premier déploiement (à la main, une fois)
1. Créer la base MySQL et `shared/.env` (générer `APP_KEY` en local : `php artisan key:generate --show`).
2. Lancer le job CI ou `deploy/deploy.sh`.
3. `php artisan db:seed --force` (entités, réglages, rôles ; les comptes de démo ne sont pas créés en production).
   Puis `php artisan db:seed --class=LegalDraftSeeder --force` : projets de pages légales, en brouillon (D062).
4. Créer le compte administrateur réel (Q10) et activer sa double authentification.
5. Générer les clés des notifications (`php artisan push:keys`) et les copier dans `shared/.env`. Ne plus jamais les changer : de nouvelles clés coupent tous les abonnements existants.
