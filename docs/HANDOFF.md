# Passation — état du développement ILMAAN (07/12/2026)

Document pour l'agent qui reprend le projet. À lire avec `CLAUDE.md`, `docs/cahier-des-charges-v1.2.docx` (CDC, source de vérité, sections 0 à 20), `docs/DECISIONS.md` (D001 à D059) et `docs/OPEN_QUESTIONS.md` (Q01 à Q53).

## 1. Où en est le projet

| Phase (CDC 18) | État |
|---|---|
| 0. Fondations | Terminée et validée. |
| 1. Noyau, Creative, site | Terminée. Recette mobile de bout en bout faite (brief → devis → code promo → acompte → étapes → livraison → solde → téléchargement). Le propriétaire a validé le passage en phase 2. |
| 2. Academy et fidélité | **En cours.** Fait : formations, sessions, inscriptions, présences, satisfaction, certificats (D034) ; produits numériques et codes d'accès (D035) ; parrainage et crédit (D036), crédit en paiement partiel (D037), partenaires (D038), fidélité (D039), emailing (D040), notifications push et application installable (D041), blog « Conseils » (D042), paiement par transfert (D044). |
| 3. Sawa et extensions | En cours : SMS en option fait (D043), questions fréquentes avec recherche sans IA (D045), analyse des retours sans IA dans le tableau de bord (D046). Réservations Sawa faites en module générique (D048) ; pas d'IA, décision du propriétaire (Q32 close). |
| Transversal (CDC 6) | Fait : emplacements d'images (D049), badge d'en-tête (D050), vidéo de héros (D051), identité par entité (D052), mode sombre (D053), témoignages (D054), badge IA (D055), pages par blocs versionnées (D056), maintenance (D057), journal des modifications (D058), visibilité des menus par rôle (D059). |
| 4. Amélioration continue | En cours : tableau de bord par branche et par période (D046), tests A/B des bannières (D047). Restent les optimisations après mesure en ligne et les nouvelles branches (contenu à fournir). |

### Reste à faire en phase 2, dans l'ordre conseillé

1. **Suite du parrainage** (D036 fait : codes, liens, règles, récompenses après paiement et délai, registre de crédit, anti-fraude ; critère d'acceptation couvert par `tests/Feature/ReferralTest.php`).
   - Crédit en paiement partiel : fait (D037), `App\Actions\Credit\ApplyCredit`.
   - Montant à encaisser : toujours `Invoice::amountDue()` (montant moins `credit_used`), jamais `amount`.
   - Partenaires : fait (D038). Public d'une règle ou d'un code : `App\Support\PartnerAudience`.
   - Fidélité : fait (D039), valeurs Q49.
   - Valeurs des récompenses : Q47 ; paliers partenaires : Q48 (rien n'est créé par défaut).
2. **Emailing** : fait (D040). Critère « une automatisation récurrente testée » couvert par `tests/Feature/EmailingTest.php`. Réglages et textes : Q50 ; envoi réel : Q23.
3. **Push web** : fait (D041). Clés à générer au déploiement (`php artisan push:keys`), questions Q51. L'enregistrement du service worker n'a pas pu être vérifié dans le navigateur intégré (il le refuse) : à tester sur un vrai téléphone en recette.
4. **Blog « Conseils »** : fait (D042). Aucun article n'est créé : à écrire dans Contenus → Conseils (blog).
5. **Preuve de paiement** : le paiement par transfert avec capture et validation est fait (D044, numéros Q52). La lecture automatique (OCR) n'est pas faite : le client tape la référence (Q33).
6. **SMS en option** (phase 3) : fait (D043), fournisseur Q11.

### Bloqué par le propriétaire (ne rien inventer)

- **Q30 :** clés SasPay `sk_test` et secret de webhook. L'adaptateur `app/Services/Payments/SasPayGateway.php` est écrit. En local, `PAYMENT_GATEWAY=fake`.
- **Q23 :** accès Brevo et domaine d'envoi. En local, `MAIL_MAILER=log` : les e‑mails, codes compris, sont dans `storage/logs/laravel.log`.
- **Q32 :** fournisseur d'IA et budget, pour l'assistant de brief.
- **Q45, Q46 :** vraies formations et produit Job Starter.
- **Q09 :** textes légaux.
- Les autres points sont dans `OPEN_QUESTIONS.md`.

### Mesures

- Lighthouse : accessibilité, bonnes pratiques et SEO à 100 en mode production. Voir `docs/LIGHTHOUSE.md`.
- La note de performance n'est pas fiable sur ce PC (indice de puissance 295). Il faut la mesurer sur la recette en ligne.

## 2. Environnement local (Windows, Git Bash)

```sh
export PATH="/c/wamp64/bin/php/php8.4.26:$PATH" XDEBUG_MODE=off   # obligatoire : le PHP 8.4.0 du système échoue au contrôle de Composer
php artisan serve --host=127.0.0.1 --port=8000
vendor/bin/pint --dirty --format agent
npm run build
php vendor/bin/pest --compact tests/Feature/XxxTest.php            # tests ciblés
php -d memory_limit=512M vendor/bin/pest --compact                 # suite complète, 5 à 15 min : la lancer en arrière-plan
php -d memory_limit=1G vendor/bin/phpstan analyse --no-progress    # Larastan niveau 6
```

- **Domaine des liens signés :** `APP_URL` vaut `localhost:8000`. Un lien signé généré en ligne de commande s'ouvre sur `localhost:8000`, pas sur `127.0.0.1`.
- **Comptes de démo :** voir `database/seeders/DemoUserSeeder.php` (admin, creative, chef designer, designer, academy, formateur, client). Ne jamais recopier le mot de passe dans une réponse. Les comptes de l'équipe passent par la double authentification.
- **File d'attente :** `QUEUE_CONNECTION=database`. Le planificateur (`routes/console.php`) lance `queue:work` chaque minute, ainsi que `academy:close-sessions` et `referrals:release` toutes les heures, `loyalty:birthdays` chaque jour à 8 h, `emailing:send` toutes les 5 minutes, `push:send` chaque minute.
- **Données de test locales :**
  - code promo `RECETTE10` ;
  - devis DEV-2026-0002 ;
  - factures FAC-2026-0001 à 0004 ;
  - formation « Recette : IA au quotidien (démo) » ;
  - produit « Recette : guide de démarrage (démo) » ;
  - compte client `recette.code@example.test`.
- **Navigateur intégré :** quand le panneau est masqué, les timings sont faux. Il ne peut pas envoyer de fichiers.

## 3. Règles et conventions (en plus de `CLAUDE.md`)

### Git

- Une fonctionnalité = une branche (`feat/…`, `fix/…`), fusionnée dans `main` avec `--no-ff`.
- Avant chaque fusion, Pest, Pint et Larastan doivent être verts.
- Chaque commit se termine par `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

### Langue et interface

- Interface en français ; code, commentaires et commits en anglais.
- Mobile d'abord : vérifier à 375 px.
- Zones tactiles d'au moins 48 px : classes `.tap`, `min-h-12`, `.btn`.
- Le propriétaire veut de la vitesse, un admin simple sans onglet technique, et le SEO en priorité.

### Permissions

- Matrice dans `app/Support/Permissions.php`, ressources `courses` et `products` comprises.
- Une nouvelle ressource demande deux choses :
  - une migration qui crée les permissions et les donne aux rôles en production ;
  - la mise à jour de `RolesAndPermissionsSeeder`.
- Chaque modèle a une policy.
- La portée par entité passe par `accessibleEntityIds()` et `canAccessEntity()`.
- Rôles à portée restreinte :
  - le designer ne voit que ses projets (`designer_id`) ;
  - le formateur ne voit que ses sessions (`trainer_id`).

### Réglages et textes modifiables

- **Réglages globaux :** `app_settings` avec `entity_id` null et `group = 'global'`. Ils se modifient dans `EntityContentForm` (`GLOBAL_GROUPS`), et les valeurs de départ sont dans `EntitySeeder::global()`.
- **Migrations de données :** une migration qui modifie des réglages doit incrémenter `entity-settings:version` dans le cache.
- **Textes publics modifiables :** `app/Support/SiteTexts.php`, lus avec `$settings->text('section.cle')`.
- **Textes de l'espace client et des e‑mails :** `lang/fr/*.php` (`client`, `academy`, `products`, `emails`, `auth_ui`).

### Vente

Le même schéma sert pour les devis, les formations et les produits.

1. Créer une `Invoice` avec le numéro `DocumentNumber::next('invoices', 'FAC')`, dans une transaction.
2. Lier la facture à son objet par une relation `hasOne` sur `Invoice` (`enrollment`, `license`).
3. Livrer uniquement après le paiement vérifié. `ConfirmPayment` émet `InvoicePaid`, et des écouteurs le traitent dans `app/Listeners` (découverte automatique) : `ConfirmEnrollment`, `ActivatePurchasedLicense`.

### Migrations

- Elles sont datées `2026_12_07_000X00`. La dernière est `001900` (journal des modifications).

### Accès

- L'espace client (`/espace/*`) exige un e‑mail confirmé par code à 6 chiffres (D033).
- Un client créé depuis un formulaire confirme son adresse en définissant son mot de passe.

### Fichiers

- Les fichiers privés sont sur le disque `local`.
- Les téléchargements passent par un contrôleur et une policy, et par un lien signé temporaire quand le CDC 15 l'exige.

## 4. Pièges déjà rencontrés

- **Tests, garde d'authentification :** `actingAs($staff, 'staff')` change la garde par défaut. Pour revenir au client, écrire `actingAs($client, 'web')`.
- **Tests Filament :** un enregistrement hors de la portée de l'utilisateur donne 404, pas 403. Le tester avec `livewire(Page::class, ['record' => $id])->assertNotFound()`.
- **Exceptions dans une transaction :** une `ValidationException` lancée dans `DB::transaction` annule aussi les compteurs (essais, utilisations). Il faut renvoyer un résultat depuis la transaction et lever l'exception après.
- **JavaScript de l'espace client :** Alpine n'y est pas chargé. Utiliser un petit `<script>` en ligne (la CSP le permet).
- **Édition de fichiers par script :** les chaînes Python qui contiennent des namespaces PHP (`\N`, `\U`, `\'`) cassent. Utiliser des chaînes brutes ou l'outil d'édition. `sed` est peu fiable avec les antislashs.
- **Robots hors production :** le site envoie volontairement `noindex` et `Disallow: /` hors production. Le SEO ne vaut 100 qu'en mode production.
- **`artisan make:*` :** la commande peut se bloquer sur ce poste. Écrire le fichier à la main en suivant les fichiers voisins.

## 5. Ce que le propriétaire attend à chaque fin de tâche

Un compte rendu court en français, qui donne :
- ce qui a été livré ;
- ce qui a été vérifié (tests, mobile) ;
- ce qui dépend de lui ;
- la question pour l'étape suivante.
