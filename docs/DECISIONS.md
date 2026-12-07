# Journal des décisions

Format : date, décision, raison, référence au cahier des charges (CDC v1.2). Les décisions marquées « à valider » attendent l'accord du propriétaire.

## D001 — 05/12/2026 — Le cahier des charges est rangé dans `docs/cahier-des-charges-v1.2.docx`
Le fichier livré s'appelait « Cahier des charges - Plateforme ILMAAN v1.2.docx » ; il a été renommé (contenu inchangé) pour correspondre au chemin demandé. Il fait foi (CDC 0).

## D002 — PHP 8.4 comme version cible
Laravel 13 accepte PHP 8.3, mais Pest 5 (dernière version stable) exige PHP 8.4. PHP 8.6.0 est sortie le 19/11/2026, trop récente pour l'hébergeur et les paquets. Cible : **8.4** en local, en CI et en recette. Si LWS ne propose que 8.3, on redescend à Pest 4 (question Q20). CDC 7.

## D003 — Rôles et permissions : écran sur mesure plutôt que Filament Shield
Filament Shield 4.3 est compatible Filament v5 mais génère des permissions par ressource sans notion de périmètre par entité. Le CDC 3.1 exige un périmètre par entité (`role_entities`). Choix : spatie/laravel-permission + une ressource Filament « Rôles » sur mesure (matrice action × ressource, entités autorisées), plus légère et sans dépendance supplémentaire.

## D004 — Deux gardes d'authentification sur une seule table `users`
- `web` : clients (espace client, Livewire).
- `staff` : équipe, utilisé par le panneau Filament (`/admin`) avec double authentification TOTP obligatoire.
Un même compte peut cumuler les rôles (CDC 3), mais une session client n'ouvre jamais le back-office : il faut passer par la connexion de l'équipe et son second facteur. Seuls les comptes ayant un rôle d'équipe accèdent au panneau (`canAccessPanel`).

## D005 — Authentification client avec Laravel Fortify (sans interface fournie)
Fortify apporte connexion, inscription, réinitialisation de mot de passe et limitation de débit côté serveur ; les écrans sont écrits en Blade, mobile d'abord, en français. Connexion par email ou téléphone (+225). Lien magique et code par email : phase 1 (dépend de l'envoi d'emails, Q23).

## D006 — Entités en base, adresses en chemins
Table `entities` (nom, slug, statut actif / bientôt / masqué, ordre, `is_portal`) et `entity_domains` (vide en phase 0). Routes `/` (portail) et `/{slug}` (entités) résolues depuis la base ; un domaine par entité pourra être activé plus tard via `entity_domains` sans réécrire le code. CDC 2.1.

## D007 — En-tête, héros, pied de page et thème dans `app_settings` groupés par entité
Clés `header.*`, `hero.*`, `footer.*`, `theme.*` avec `entity_id`. Les valeurs de thème sont injectées comme variables CSS (design tokens) sur `<html>`, sans recompiler le CSS. CDC 2.1, 6, 17.

## D008 — Textes d'interface techniques dans les fichiers de langue
Les contenus visibles (titres, textes, liens, contacts, couleurs, annonces) viennent de la base (CDC 0, « zéro texte en dur »). Les libellés génériques des formulaires d'authentification et les messages d'erreur (ex. « Mot de passe ») sont dans `lang/fr/*.php` : ce ne sont pas des contenus éditoriaux. Le passage en `content_blocks` éditables se fera en phase 1 si l'administrateur le souhaite.

## D009 — Polices système en phase 0
Aucune police externe n'est chargée (performance, confidentialité, Q25). Les piles de polices sont des tokens modifiables.

## D010 — Une fonctionnalité = une branche
Branches `feat/*` / `chore/*` fusionnées dans `main` en `--no-ff` après passage de Pest, Pint et Larastan. Aucun dépôt distant (Q22) : les fusions sont locales.

## D011 — Skills installés (minimum section 19)
Copiés à partir des dépôts sources à un commit figé (voir `docs/STACK.md`), après lecture : Laravel Boost (guidelines et skills générés), `planning-filament` et `reviewing-filament-plans` (edmer664/fila-boost, Markdown seul), `frontend-design`, `web-design-guidelines`, une sélection de `superpowers` (TDD, débogage, vérification, plans, revue, fin de branche) et `owasp-audit` (briiirussell/cybersecurity-skills) comme outil de sécurité. Écartés : rizaleow/filament-boost (un seul skill Filament demandé), ai-olympus (installation `--force` et plusieurs centaines de scripts), les skills superpowers qui lancent un serveur local ou publient des tickets.
Le skill SasPay est placé dans `.claude/skills/saspay-integration/` et son extrait dans `AGENTS.md`. **L'adaptateur de paiement n'est pas codé avant la phase 1.**

## D012 — Base de données
MySQL / MariaDB en recette et production (CDC 7). En local : MySQL (WAMP). Tests : SQLite en mémoire pour la vitesse ; les migrations restent compatibles MySQL.

## D013 — Nom arabe retiré de l'affichage (demande du propriétaire, 05/12/2026)
Le CDC 1.1 prévoyait d'afficher « علمان » dans le héros du portail. Le propriétaire a demandé de l'enlever : il n'est plus saisi dans les seeders. Le gabarit garde la prise en charge (`hero.arabic_name`, `lang="ar"`, `dir="rtl"`) au cas où il serait réactivé depuis l'admin.

## D014 — Fond de héros « aurora » (choix du propriétaire)
Reproduction en CSS pur du visuel fourni (dégradé bleu flou, grille fine, deux cercles) : aucune image, donc aucun effet sur LCP et CLS. Style réglable par entité (`hero.background = aurora`), activé sur le portail et Creative.

## D015 — Formulaires : conversion en devis à la demande (05/12/2026)
CDC 8.1 prévoit, pour une demande de devis Creative, la création d'un client et d'un brouillon de devis. Elle se fait en un clic depuis la demande (« Créer un devis ») plutôt qu'automatiquement : on évite de créer des comptes pour du spam ou des doublons. Le client est retrouvé par son email, ou créé sans mot de passe connu (il le définit via « mot de passe oublié »). Les autres suites automatiques (inscription, réservation, partenariat, ticket) viendront avec leurs modules. Les fichiers joints restent sur le disque privé et ne sont servis qu'à l'équipe autorisée.

## D016 — Brief : compte client requis, assistance IA et OCR différées (05/12/2026)
Le CDC 20 laisse ouverte la question « compte obligatoire ou non avant de remplir un brief ». Choix provisoire : **compte requis** (Q31). La reprise se fait depuis l'espace client, le brouillon est enregistré à chaque réponse sur le serveur et copié dans le navigateur ; au retour du réseau, la copie locale est renvoyée. La relecture avant envoi signale les questions laissées vides (détection d'oublis sans IA). L'assistance IA attend le choix du fournisseur et du budget (CDC 20, Q32). L'OCR dans le navigateur demande une nouvelle dépendance JavaScript : à valider avant ajout (Q33). La création automatique du projet est branchée avec le module de suivi de projet.

## D017 — Système de design « premium » (05/12/2026)
Poppins seule, hébergée sur le site (5 graisses 400–800, sous-ensemble latin, préchargement du 400, police de secours aux métriques ajustées : pas de CLS, aucune requête vers un tiers). Jetons dans `resources/css/app.css` : encre `#0d1526`, surface chaude `#f6f4ef`, filets `#dcd8cf`, couleurs fonctionnelles avec fonds doux, rayon 0,5 rem, ombres quasi absentes (structure par filets et contrastes). Boutons rectangulaires (plus de pilules), action principale en encre, orange réservé à l'accent. L'aurora (D014) est limitée aux héros et au panneau de connexion. Listes numérotées et colonnes de comparaison à la place des piles de cartes. Animations courtes, coupées par `prefers-reduced-motion`. Mobile pensé à part : menu plein écran, barre de navigation basse dans l'espace client, barre d'action collante dans le brief. Retour immédiat à l'envoi d'un formulaire (`data-busy`) sans dépendance JavaScript. Aucun chiffre ni témoignage fictif : les statistiques du héros ne s'affichent que si elles sont renseignées ; « Le plus choisi » devient « Recommandé ».

## D018 — Suivi de projet Creative (05/12/2026)
Un projet s'ouvre automatiquement à l'envoi d'un brief (CDC 8.2), ou à la main depuis l'admin. Il porte les six colonnes du Kanban de la section 9.2 ; valider le brief dans l'admin ferme la première. Mode de suivi et révisions incluses viennent du pack, modifiables par projet. Rôles ajoutés : **Chef designer** (assigne, enregistre les réponses WhatsApp ou email, livre) et **Designer**, qui n'a pas la permission `projects.view` et n'atteint donc que les projets qui lui sont assignés ; « assigné à » accepte aussi un nom libre. Le lien de validation est une URL signée à durée limitée, sans table dédiée : il ne sert plus dès qu'une réponse est enregistrée. Une demande de modification ou un refus consomme une révision ; l'historique (`project_decisions`) garde date, auteur, canal et auteur de la saisie, sans modification possible. Aperçus convertis en WebP 1 600 px, moins de 300 Ko, sur disque privé, purgés 30 jours après la livraison. Fichiers finaux téléchargeables par le client seulement quand toutes les factures du devis sont réglées. Relance du client après 3 jours. Les tables `revisions` et `deliverables` du CDC 17 sont couvertes par l'historique des décisions et les champs de livraison du projet ; les pièces jointes de la messagerie viendront avec la gestion des médias. Données de démonstration locales : `php artisan db:seed --class=DemoProjectSeeder`.

## D019 — Portfolio Creative, vues et favoris (05/12/2026)
Études de cas gérées dans l'admin (CDC 10) : brouillon, publiée ou archivée. La publication est refusée sans consentement du client, sans image, sans texte alternatif pour chaque image ou sans couverture. Albums en mosaïque, en avant/après (curseur) ou en mockups. Les images déposées sont converties en WebP 480, 1 200 et 2 000 px, sans agrandissement ; les données EXIF sont retirées et une vignette floue sert d'espace réservé. Elles sont servies depuis `public/media/portfolio`, hors Git. Les vues sont comptées par un signal envoyé depuis la page, une fois par session toutes les 30 minutes, et les robots sont ignorés. Les visiteurs sont comptés une fois par session et par jour. Il n'y a pas de cookie dédié, et les statistiques sont agrégées par jour, sans adresse IP. Les statistiques sur 7 et 30 jours, les visiteurs et les cœurs apparaissent dans la liste admin, qui s'exporte en CSV. Un cœur demande un compte client ; les favoris se retrouvent dans l'espace client (`/espace/favoris`). La pastille « Vu » est stockée dans le navigateur seulement (Q38). Le menu principal passe en version complète à partir de 1 280 px pour ne jamais tenir sur deux lignes. Données de démonstration locales : `php artisan db:seed --class=DemoPortfolioSeeder`.

## D020 — Pages légales, référencement, plan du site et redirections (05/12/2026)
**Pages légales.** Les six pages du CDC 6.1 ont une adresse fixe : `/confidentialite`, `/donnees-personnelles`, `/conditions-utilisation`, `/mentions-legales`, `/cookies` et `/conditions-de-vente`. Chacune existe aussi dans le site de chaque entité (`/creative/mentions-legales`) : le texte du groupe y est suivi des dispositions propres à l'entité, s'il y en a. Sans ajout de l'entité, l'adresse de référence (canonical) reste celle du groupe. Les textes sont saisis en Markdown, sans HTML brut. Chaque modification crée une nouvelle version. Une version publiée, ou dont la date de publication programmée est passée, ne se modifie plus, même par l'administrateur. On peut repartir d'une version existante pour en écrire une nouvelle. Les pages affichent la date de dernière mise à jour et le numéro de version. Tant qu'aucun texte n'est publié, la page dit honnêtement « en cours de rédaction » et n'est pas indexée (Q09). Les liens sont fixes dans le pied de page, à l'inscription et au paiement. À l'inscription, la date d'acceptation est complétée par les numéros de version acceptés (`users.legal_acceptances`). Seul un compte qui a accès à toutes les entités peut modifier les textes du groupe ; un responsable d'entité ne modifie que les ajouts de son entité.
**Référencement.** Chaque page publique porte un titre, une description, une adresse canonique, les balises Open Graph et Twitter, et un `robots` si nécessaire. Les packs et les réalisations ont un titre et une description modifiables ; s'ils sont vides, ils sont générés. L'image de partage vient du réglage `seo.share_image` (Q40). Les données structurées décrivent le groupe ILMAAN (Organization, avec ses entités en subOrganization, et WebSite), chaque entité (Organization, avec ILMAAN en parentOrganization et les liens de réseaux sociaux renseignés), et un fil d'Ariane (BreadcrumbList). Un LocalBusiness n'est ajouté que si une adresse est saisie (`contacts.address`, Q41).
**Plan du site.** `/sitemap.xml` est un index qui renvoie à un plan par entité (`/sitemaps/{entité}.xml`). Les plans sont calculés à chaque demande, donc toujours à jour, et ne listent que les pages publiques et publiées. Le CDC prévoyait une bibliothèque dédiée et une tâche planifiée : ce n'est pas nécessaire à cette taille, et aucune dépendance n'est ajoutée. `robots.txt` est généré : en production il exclut les espaces privés, partout ailleurs il interdit tout et chaque réponse porte `X-Robots-Tag: noindex`.
**Redirections.** Les redirections se gèrent dans l'admin (définitive 301 ou temporaire 302, avec le nombre d'utilisations). Elles ne s'appliquent qu'aux adresses qui ne répondent plus. Changer l'adresse d'un pack ou d'une réalisation crée la redirection 301 automatiquement.

## D021 — Catégories de packs (05/12/2026)
Les packs appartiennent à une catégorie, gérée dans l'admin : branding, infographie spécial tournoi, etc. Le propriétaire a demandé que des packs de domaines différents ne soient jamais mélangés. Sur le site, chaque catégorie forme son propre groupe, avec des raccourcis quand il y en a plusieurs, et le fil d'Ariane du pack nomme sa catégorie. Chaque catégorie indique les questionnaires de brief qui lui correspondent : après le choix d'un pack, seuls ces questionnaires sont proposés, et la question « Quel pack ? » du brief ne liste que les packs de la même famille. Un champ « Volume » (par exemple « 15 créations maximum ») complète la fiche pack. Les quatre packs tournoi reprennent l'affiche du propriétaire. Un questionnaire « Tournoi » recueille ce dont les visuels ont besoin : nom, discipline, dates, lieu, équipes, logo et sponsors.

## D022 — Contenus du site modifiables dans l'admin (05/12/2026)
Chaque entité a une page « Contenus du site », depuis la liste des entités. Les réglages se modifient avec de vrais champs au lieu du JSON, répartis en onglets :
- Identité : nom affiché et logo téléversé.
- En-tête : menu, bouton et bandeau d'annonce programmable.
- Accueil : héros et liste d'attente.
- Sections : entités, services, packs, portfolio et bloc IA.
- Pied de page : texte et colonnes de liens.
- Contacts et réseaux : email, WhatsApp, téléphones, adresse, horaires, carte et réseaux sociaux.
- Référencement : titre, description et image de partage.
- Couleurs.
- Textes : les petits textes publics qui étaient écrits dans les gabarits (`SiteTexts`). Un champ vide reprend le texte par défaut.

Sur le portail, un onglet « Commun au groupe » couvre la signature, les libellés, l'espace client, l'acompte, la validité des devis et les délais projets. Il n'apparaît qu'aux comptes qui ont accès à toutes les entités.

Les liens n'acceptent qu'un chemin du site, une ancre, https, mailto ou tel. Les couleurs n'acceptent que le format hexadécimal. Les images sont en PNG, JPEG ou WebP, sans SVG, et stockées dans `public/media/site`, hors Git. Les clés que le formulaire ne montre pas sont conservées.

Les données de départ (seeders) ne remplacent plus jamais une valeur modifiée dans l'admin : `firstOrCreate` au lieu de `updateOrCreate`. L'ancien éditeur JSON reste disponible sous « Réglages avancés », réservé à l'administrateur.

Restent dans le code : les textes de l'espace client et des pages de connexion (fichiers de langue), les emails et les messages d'erreur.

## D023 — Textes de l'interface modifiables (connexion, espace client, emails, erreurs) (05/12/2026)

Les textes de la connexion, de l'espace client, du lien de validation, des emails et des pages d'erreur sont dans les fichiers de langue `lang/fr` (`auth_ui`, `auth`, `passwords`, `client`, `emails`, `errors`). La page admin « Groupe › Textes de l'interface » permet de les reformuler. Elle est réservée aux comptes qui ont `settings.update` et accès à toutes les entités.

Les reformulations sont stockées dans le réglage global `ui_texts` et appliquées par-dessus les fichiers de langue. Un champ vide rend le texte d'origine. Les mots en `:mot` (nom, numéro, montant…) sont remplis automatiquement : l'admin refuse un texte qui en perd ou en invente un. Les messages de validation des formulaires restent hors de cette page.

ILMAAN n'a pas de logo : la pastille « ilm » est retirée. Un logo image peut toujours être ajouté par entité dans « Contenus du site ».

## D024 — Couleurs du groupe (05/12/2026)

Le propriétaire a fourni les couleurs d'ILMAAN et de ses entités : bleu, vert et orange, avec du blanc et du gris. L'image fournie n'est pas un logo et n'est pas utilisée comme tel. Les codes sont relevés sur l'image : bleu `#1d5eb8`, vert `#3fa535`, orange `#f39200` (codes officiels : Q17).

Combinaisons (couleur principale / couleur d'accent) : ILMAAN bleu / orange, Creative orange / vert, Academy vert / orange, Sawa orange / vert (choix du propriétaire), Soft bleu / vert. Sur fond clair, l'accent est assombri pour rester lisible (orange `#a35a00`, vert `#2b7a24`). Sur l'orange et le vert, le texte des boutons est foncé. Le fond secondaire passe du beige à un gris clair (`#f4f5f7`).

Le bandeau fin aux trois couleurs essayé en haut des pages a été retiré à la demande du propriétaire. L'en-tête de chaque entité reçoit le fond « aurora » dans sa couleur principale. Une palette déjà modifiée dans l'admin n'est pas touchée par la migration.

## D025 — Briefs courts (05/12/2026)

À la demande du propriétaire, chaque questionnaire ne garde que l'essentiel. Questionnaires de marque (logo, charte, identité) : nom, activité et clientèle, questions propres au besoin, style, couleurs, pack, délai, puis une question libre « Autre chose à nous dire ? » (références, liens, contraintes). Tournoi : nom, discipline, dates et lieu, logo du tournoi, sponsors, pack, délai, question libre.

Quand le client vient d'un pack, le pack et le budget ne sont pas redemandés. Un questionnaire avec lequel un brief a déjà été envoyé n'est pas modifié par la migration : les réponses envoyées restent lisibles.

Le brief logo depuis un pack compte 8 à 9 questions, et le brief tournoi depuis un pack 7 à 8 (au lieu d'environ 20).

## D026 — Pack choisi : brief direct, réponse de l'admin, brouillons supprimables (05/12/2026)

Quand un visiteur choisit un pack, il arrive directement sur le questionnaire du pack, sans écran de choix. Chaque pack peut désigner son questionnaire dans l'admin (« Questionnaire du brief »). Sans questionnaire désigné, on prend celui de sa catégorie s'il n'y en a qu'un ; sinon, l'écran de choix reste. Valeurs de départ, lues dans la promesse des packs : Starter → Logo ; Essentiel, Premium et Signature → Identité complète ; packs tournoi → Tournoi.

Chaque brief envoyé est notifié à l'équipe de l'entité et, toujours, aux administrateurs. Depuis la fiche du brief, l'admin peut « Répondre au client » : le message rejoint la discussion du projet et le client le reçoit par email.

Le client peut supprimer ses brouillons (réponses et fichiers compris). Un brief envoyé ne se supprime pas : il a ouvert un devis et un projet.

Le pied de page affiche un bouton WhatsApp dès qu'un numéro est saisi dans l'admin (Contacts). Le numéro reste à confirmer (Q19).

## D027 — Backoffice allégé (06/12/2026)

À la demande du propriétaire, le backoffice ne garde que l'utile :

- Menu : le travail du jour d'abord (Demandes, Projets, Facturation), puis les réglages repliés (Contenus, Creative, Groupe, Accès). Les frais Mobile Money passent dans Facturation.
- La page « Réglages avancés » (liste de clés techniques) est supprimée : tout se modifie depuis Entités → contenu, et les textes depuis « Textes de l'interface ».
- Le brief se valide une seule fois, depuis la fiche du brief ou depuis le projet (« Valider le brief ») : les deux restent synchronisés. Cette étape ne s'envoie jamais au client.
- Un projet créé sans brief démarre directement à « Recherche ».
- Les textes manquants de l'admin sont traduits (plus de clés techniques à l'écran).
- Onglets renommés en clair : « Messages reçus » (demandes des formulaires), « Tableau des projets », « Pages déplacées (SEO) » avec une phrase d'explication. Les titres prennent une seule majuscule (« Pages légales »).

## D028 — Image de partage générée (06/12/2026)

Le référencement est la priorité du propriétaire. Tant qu'aucune image de partage n'est déposée pour une entité, le site en dessine une : 1200 × 630 px, couleurs de l'entité, son nom, son accroche (titre du héros) et l'adresse de sa page. Elle sert aux réseaux sociaux et aux messageries (grande image au lieu d'une vignette). Elle change d'elle-même quand le nom, les couleurs ou l'accroche changent dans l'admin. Une image déposée dans « Contenus du site → Référencement » la remplace.

Police Poppins (fichiers TTF du dépôt officiel Google Fonts, licence SIL OFL 1.1, dans `resources/fonts/poppins/` avec sa licence), téléchargée avec l'accord du propriétaire le 06/12/2026.

## D029 — Contacts au même endroit (06/12/2026)

Tous les contacts de l'application se modifient dans un seul écran, « Contenus › Contacts » : ceux du groupe ILMAAN, puis ceux de chaque entité. Un champ laissé vide sur une entité reprend celui du groupe. L'onglet de chaque entité ne garde que les réseaux sociaux. Seul un compte qui voit toutes les entités modifie les contacts du groupe ; un responsable d'entité ne voit que la sienne.

## D030 — Bandeau clients et partenaires (CDC 6.5, 06/12/2026)

Écran « Contenus › Clients et partenaires » : nom, logo, type (client, partenaire, partenaire institutionnel), entités où il s'affiche, lien ou réalisation du portfolio, ordre. Un logo ne se publie qu'une fois l'accord d'affichage de la marque coché ; la règle est vérifiée côté serveur. Le logo déposé (PNG, WebP ou JPEG) est converti en WebP léger (160 px de haut au plus) ; le SVG est refusé pour la sécurité.

Sur le site : à partir de six logos, le bandeau défile en boucle. Il s'arrête au survol, au clavier et avec un bouton « Mettre en pause ». Il reste immobile si le visiteur a demandé moins d'animations. Sous six logos, c'est une rangée fixe. Réglages par entité (onglet Sections) : afficher ou non, emplacement (sous la bannière ou avant le contact), un bandeau par type, logos en gris, titres. Activé pour Creative et Academy, et affiché aussi sur le portfolio. Rien ne s'affiche tant qu'aucun logo n'est publié.

## D031 — Codes promo simples (CDC 11.1, 06/12/2026)

Écran « Facturation › Codes promo ». Un code donne un pourcentage, un montant fixe ou une prestation offerte (ligne à 0 FCFA sur le devis). Portée : une entité (ou toutes, pour un compte qui les voit toutes) et, si besoin, certains packs. Conditions : montant minimum, première commande. Limites : utilisations au total, par client, dates de début et de fin, actif ou non. Les droits sont ceux des devis.

Le client saisit le code sur son devis avant de l'accepter, ou suit un lien du site se terminant par `?promo=CODE` : le code est gardé pendant la visite et ajouté au premier devis auquel il s'applique. Le total est recalculé sur le serveur (lignes moins la remise) ; l'acompte part de ce total. Toutes les conditions sont vérifiées à nouveau à l'acceptation : un code devenu invalide est retiré et le client voit le nouveau total. L'utilisation est enregistrée à l'acceptation (remise accordée visible dans la liste des codes).

Reportés en phase 2, avec le parrainage et les partenaires (section 11.2–11.3) : le public « partenaires » et le cumul de plusieurs avantages (un seul code par devis en phase 1). La bannière liée à un code arrive avec les annonces.

## D032 — Annonces et bannières (CDC 6, 06/12/2026)

Écran « Contenus › Annonces ». Quatre emplacements : barre tout en haut, fenêtre (popup), bannière d'offre sous le menu, bandeau fixe en bas sur mobile. Champs : titre, texte, image, bouton, code promo lié (ajouté au lien en `?promo=CODE`), compte à rebours jusqu'à la date de fin, couleurs de la palette (principale, accent, sombre, clair). Quatre modèles prêts (offre éclair, nouveauté, parrainage, événement) remplissent le formulaire, tout reste modifiable.

Planification : début, fin, priorité (une seule annonce par emplacement : la plus prioritaire), fréquence (à chaque page, une fois par visite, une fois par jour, une seule fois) ; la fermeture est mémorisée dans le navigateur, et une annonce modifiée réapparaît. Ciblage : site (ou tous), pages (avec `*`), visiteurs ou clients connectés, mobile ou ordinateur. Publication réservée au droit « publier » des réglages.

Aperçu mobile et ordinateur côte à côte avant publication (lien signé valable 30 minutes ; seul ce lien peut être affiché dans un cadre). L'ancienne barre d'annonce de chaque entité est devenue une annonce « barre tout en haut » ; le champ a quitté l'onglet En-tête.

Non couvert ici : le ciblage par rôle (les clients n'ont pas de rôle en phase 1) et l'historique des versions des annonces.

## D033 — Confirmation de l'email par code (07/12/2026)

CDC 4 et 13 : à l'inscription, le client reçoit par email un code à 6 chiffres, valable 10 minutes, avec 5 essais. L'espace client s'ouvre une fois le code saisi, puis le client revient là où il allait (brief, devis). Le code est stocké sous forme d'empreinte, jamais en clair ; il part tout de suite, sans file d'attente.

Le CDC ne fixe pas la limite d'envois : 5 codes par heure et par compte, proposition réglable avec la durée et les essais dans Entités → ILMAAN → Contenus du site → Commun au groupe → Code de confirmation par email. Les comptes déjà créés sont considérés comme confirmés ; un client créé depuis un formulaire confirme son adresse en choisissant son mot de passe par le lien reçu. L'équipe n'est pas concernée (double authentification déjà obligatoire).

## D034 — Formations Academy (CDC 9.3, 07/12/2026)

Catalogue de formations, sessions datées (fuseau horaire, en ligne ou sur place, places, formateur, prix propre facultatif), inscriptions individuelles ou par organisation (plusieurs places, une seule facture). La place est réservée dès l'inscription et confirmée par le paiement vérifié, comme pour les devis ; une session gratuite est confirmée tout de suite. Le lien de visioconférence et les supports ne sont visibles que des participants confirmés.

La présence est notée sur l'inscription (pas de table séparée, une session = une présence). À la fin de la session, elle passe « terminée » et la fiche de satisfaction part automatiquement ; la synthèse (note moyenne, part de recommandations) s'affiche au-dessus de la liste des participants. Les certificats PDF, avec QR code vers une page publique de vérification, sont délivrés en un clic aux participants confirmés et présents.

Rôle « Formateur » ajouté : il ne voit que ses sessions, marque les présences et dépose les supports, sans modifier la session. Produits numériques, inscriptions saisies par l'équipe et remboursements d'une place : branches suivantes.

## D035 — Produits numériques (CDC 9.3, 07/12/2026)

Un produit numérique (par exemple Job Starter : guide PDF et boîte à outils) a un fichier privé, un lien d'accès, ou les deux, et un mode d'emploi. L'achat crée une facture ; la licence, avec son code d'accès (ILM-XXXX-XXXX), n'est activée que par le paiement vérifié. Un produit à 0 FCFA s'obtient avec un compte ; sans prix, il n'est pas vendu en ligne.

Le fichier se télécharge par un lien signé valable 10 minutes, avec une limite de téléchargements par client réglable. L'équipe crée des codes d'accès (partenaires, concours, vente sur place) : chaque code donne le produit une seule fois à la personne qui le saisit dans son espace. Une licence se révoque, elle ne se supprime pas. Les produits se gèrent dans Academy → Produits numériques et se placent sur la page de n'importe quelle entité.

## D036 — Parrainage et crédit ILMAAN (CDC 11.2, 07/12/2026)

Chaque client reçoit un code (prénom + 3 caractères, par exemple AMINA7K3) et un lien `/parrainage/CODE`, visibles dans Espace client → Parrainage et crédit, avec un bouton de copie et un message WhatsApp prérempli. Le lien compte une visite par visiteur, garde le code pendant la visite et ouvre l'inscription, où le champ « Code de parrainage » est prérempli et modifiable. Un code inconnu est refusé à l'inscription.

La récompense naît au premier paiement complet du filleul (événement de facture payée) : chaque règle active qui s'applique (entité, montant minimum, palier « au Ne filleul ayant payé ») crée une récompense « en attente ». Elle devient du crédit après le délai de sécurité (7 jours, CDC 4), par une tâche horaire, si le paiement tient toujours ; sinon elle est annulée. Statuts : en attente, acquise, utilisée, expirée (et annulée par l'équipe). Le bénéficiaire reçoit un email quand le crédit arrive.

Deux calculs, tous deux versés en crédit : montant fixe, ou pourcentage du paiement avec plafond. La « réduction » et la « prestation offerte » du CDC passent par ce crédit ou par un code promo ; un avantage directement déduit du premier devis du filleul viendra avec l'utilisation du crédit en paiement. Aucune règle n'est créée par défaut (Q47).

Crédit : registre en ajout seul (`credit_ledger`), chaque ligne porte le solde après mouvement ; une ligne ne se modifie ni ne se supprime, une correction est une nouvelle ligne ; le solde ne descend jamais sous zéro. Le crédit non utilisé expire à la fin de sa validité. Son utilisation sur une facture est décrite en D037.

Anti-fraude : un même numéro de téléphone est déjà impossible (un numéro = un compte) ; une inscription depuis le navigateur du parrain (témoin posé sur sa page de parrainage) est refusée et gardée au journal (Parrainage → Filleuls). Restent à valider par l'équipe (Parrainage → Récompenses, compteur dans le menu) : un montant au-dessus du seuil, le plafond quotidien atteint, une même adresse de connexion qu'un autre filleul du même parrain. Droit « Parrainage et crédit » réservé à l'administrateur par défaut.

Partenaires : D038. Fidélité : D039.

## D037 — Crédit en paiement partiel (CDC 11.2, 07/12/2026)

Sur une facture à payer, le client qui a du crédit voit « Utiliser mon crédit » : un bouton déduit tout ce qu'il peut, jusqu'au reste à payer. Le paiement en ligne ne porte ensuite que sur le reste ; si le crédit couvre tout, la facture est réglée tout de suite et la livraison suit comme après un paiement (formation, produit, projet). Les récompenses sont consommées en commençant par celles qui expirent le plus tôt ; une récompense vidée passe « utilisée ».

Le crédit est refusé tant qu'une page de paiement déjà ouverte pour l'ancien montant n'a pas expiré, pour qu'un client ne paie jamais deux fois. Pas de retour en arrière par le client : si l'équipe annule la facture, le crédit utilisé revient dans le portefeuille (nouvelle ligne « Crédit rendu », sans date d'expiration). Le reçu et la liste des factures de l'admin indiquent la part payée en crédit.

## D038 — Partenaires (CDC 11.3, 07/12/2026)

Un client demande à devenir partenaire depuis Espace client → Parrainage → « Devenir partenaire » (structure, type : agence, influenceur, école, entreprise, autre ; site ; message). Un formulaire de type « Partenariat » envoyé par un compte connecté fait de même. Le profil est « en attente » ; l'administrateur reçoit un email et voit un compteur dans Parrainage → Partenaires. Il valide (rôle « Partenaire », code dédié facultatif, par exemple HORIZON, email au partenaire), suspend (l'espace se ferme, le compte client, le crédit et les filleuls restent) ou ajoute lui-même un partenaire à partir d'un compte existant. Un profil n'est jamais supprimé.

Paliers (Parrainage → Paliers partenaires) : nom, seuil de parrainages validés (filleul ayant réglé sa première facture), avantages affichés. Aucun palier n'est créé par défaut : Bronze, Argent et Or sont des exemples du CDC (Q48).

Avantages : une règle de récompense peut viser les parrains « clients » (hors partenaires), « partenaires », et un palier précis ; chaque palier peut ainsi avoir sa commission. Un code promo peut être réservé aux clients ou aux partenaires, à partir d'un palier (remise sur leurs propres prestations selon leur performance). Le cas « prestation offerte au Ne parrainage » se règle avec un code promo « prestation offerte » réservé au palier correspondant.

Tableau de bord partenaire (Espace client → Espace partenaire, carte sur l'accueil) : palier, barre de progression vers le suivant, clics, inscrits, conversions, gains, lien et code avec copie et partage WhatsApp, supports à partager (visuels déposés dans Parrainage → Supports à partager, avec un texte proposé auquel le lien du partenaire est ajouté), liste des paliers.

## D039 — Fidélité (CDC 11.4, 07/12/2026)

Deux mécanismes, chacun activé séparément dans Entités → ILMAAN → Contenus du site → Fidélité, tous deux éteints tant que ILMAAN n'a pas fixé les valeurs (Q49) :

- Crédit après chaque paiement : un pourcentage de la part payée en ligne (jamais sur la part déjà réglée en crédit) revient en crédit dès le paiement vérifié, avec une durée de validité facultative. Il se dépense et expire comme le crédit de parrainage.
- Offre d'anniversaire : le client indique, s'il le veut, sa date de naissance (Espace client → Parrainage et crédit ; le champ n'apparaît que si l'offre est active). Le jour venu (tâche quotidienne à 8 h ; un 29 février est fêté le 28 hors année bissextile), il reçoit par email un code promo personnel (pourcentage, valable N jours, 30 par défaut), utilisable par lui seul et une seule fois, une fois par an.

Les « relances » et les « offres ciblées par branche » du CDC 11.4 passent par les annonces (ciblage par site, page, visiteur ou client, D032), les codes promo par entité (D031) et les automatisations d'emailing (CDC 13), qui suivent. Un code promo peut désormais être réservé à un client.


## D040 — Emailing : campagnes et automatisations (CDC 13, 13.1, 07/12/2026)

- Consentement explicite : case non cochée à l'inscription, modifiable dans Espace client → Préférences (avec les centres d'intérêt). Chaque changement est inscrit dans un registre qu'on ne modifie jamais (`consents` : date, source, adresse IP). Seuls les clients consentants, à l'adresse vérifiée et hors équipe reçoivent une campagne.
- Admin → Communication : modèles de message (4 brouillons à relire, Q50) et campagnes. Une campagne a un objet et un texte personnalisables ({{prenom}}, {{nom}}), un bouton facultatif, un public (tous, clients ayant payé, prospects, partenaires) et des branches d'intérêt (payé dans la branche ou intérêt coché). Le nombre de destinataires s'affiche pendant la saisie. Aperçu à 375 px, envoi d'essai à soi-même, programmation, annulation.
- Automatisation récurrente : « répéter tous les N jours », nombre maximal d'envois, et arrêt pour les contacts qui ont agi (clic ou paiement depuis le premier envoi).
- Plan d'envoi : quota quotidien (300) moins une réserve pour les emails transactionnels (50) ; le surplus part les jours suivants. Plafond de 2 campagnes par contact sur 7 jours. Rien ne part entre 21 h et 8 h. Tout se règle dans Entités → ILMAAN → Contenus du site → Emailing. La tâche `emailing:send` tourne toutes les 5 minutes.
- Suivi : ouverture (image invisible), clics (liens signés, aucune redirection vers une adresse non signée), désinscription en un clic depuis chaque email (lien et en-tête de désinscription), confirmée sur une page.
- L'envoi réel dépend du domaine d'envoi (Q23) ; en attendant, les emails vont au journal.

## D041 — Notifications push et application installable (CDC 7, 13, 13.2, 07/12/2026)

- Le site s'installe sur l'écran d'accueil : manifeste, icônes dessinées aux couleurs du portail (lettre et barre d'accent, tant qu'aucune icône n'est fournie), page « Pas de connexion » quand une page ne charge pas. Les pages viennent toujours du réseau ; seule la page hors ligne est gardée.
- Push web standard signé avec les clés VAPID de l'application, via une bibliothèque libre (`minishlink/web-push`, ajoutée pour cela), derrière une interface : sans clés, les notifications vont au journal. Aucun service de push payant.
- L'abonnement est proposé après une action utile (brief envoyé, paiement confirmé, inscription à une formation), jamais à l'arrivée ; « Plus tard » le masque 30 jours. Sur iPhone hors écran d'accueil, la carte explique d'abord comment ajouter le site à l'écran d'accueil.
- Sujets : Creative, Academy, Sawa, Offres, Mes projets (tous cochés par défaut), modifiables dans Espace client → Mes préférences, qui permet aussi d'arrêter sur l'appareil en un geste. Tout décocher arrête les notifications sur tous les appareils. Chaque accord ou retrait est inscrit au registre des consentements (canal push).
- « Mes projets » : les nouvelles d'un projet (livraison, message, étape à valider) arrivent aussi en notification au client qui a choisi ce sujet ; l'email reste envoyé.
- Admin → Communication → Notifications : titre, texte court, page ouverte au toucher, sujet, branche prioritaire, date ; essai sur ses propres appareils ; compteurs reçues, échecs, appareils retirés. Envoi par la file d'attente, par lots de 100 (`push:send` chaque minute) ; les appareils qui n'acceptent plus les notifications sont supprimés.
- Affinité par branche : pages vues (clients connectés, hors équipe) et paiements sont comptés par entité et par jour (`user_activity`). Une notification liée à une branche part d'abord vers les plus actifs sur cette branche sur 90 jours (un paiement compte comme 5 pages vues).

## D042 — Blog « Conseils » par branche (CDC 5, 07/12/2026)

- Chaque entité a sa page /<entité>/conseils (12 articles par page, du plus récent au plus ancien) et ses articles /<entité>/conseils/<adresse>. Les trois derniers apparaissent sur la page d'accueil de l'entité.
- Article : titre, adresse, chapô, texte mis en forme (intertitres, listes, citations, liens ; tout code HTML est retiré), image de couverture convertie en plusieurs tailles légères (description obligatoire), date de publication (une date future programme l'article), titre et description pour les moteurs de recherche.
- Articles liés : jusqu'à 3 choisis dans l'admin, complétés par les derniers de l'entité.
- Référencement : données BlogPosting, partage en format article, plan du site (la page Conseils, chaque article, et désormais les formations, qui y manquaient).
- Admin → Contenus → Conseils (blog), droit « Conseils (blog) » : chaque responsable d'entité écrit et publie pour son entité, le responsable communication pour toutes ; l'éditeur écrit sans publier. Le responsable communication reçoit aussi les droits d'emailing et de notifications que le CDC 13.1 lui donne.

## D043 — SMS en option (CDC 13, phase 3, 07/12/2026)

- Éteint par défaut. Entités → ILMAAN → Contenus du site → SMS (option) : interrupteur, nom de l'expéditeur (11 lettres ou chiffres), bouton « Envoyer un SMS d'essai ».
- Le client accepte les SMS dans Mes préférences (la case n'apparaît que si l'option est active et qu'il a donné son numéro) ; chaque réponse est inscrite au registre des consentements (canal sms).
- Usage : les nouvelles de ses projets (livraison, message, étape à valider) arrivent aussi par SMS, en plus de l'email. Les codes de confirmation restent envoyés par email.
- Aucun fournisseur n'est choisi (Q11) : l'envoi passe par une interface et, en attendant, va au journal (numéro masqué). Ajouter l'adaptateur du fournisseur retenu suffira.

## D044 — Paiement par transfert Mobile Money, solution de secours (CDC 12, 07/12/2026)

- Éteint tant que ILMAAN n'a pas donné ses numéros (Q52) : Entités → ILMAAN → Contenus du site → Paiement par transfert (interrupteur, jusqu'à 4 numéros Wave, Orange Money, MTN MoMo ou Moov Money, consignes).
- Sur une facture à payer, le client ouvre « Payer par transfert Mobile Money », envoie le montant dû à l'un des numéros, puis indique le service, la référence du transfert et la capture du reçu (image, 5 Mo au plus, gardée privée).
- Les personnes qui gèrent les paiements reçoivent un email ; Facturation → Transferts à vérifier montre la capture, le montant attendu et la référence. « Accepter » (après vérification sur le compte) enregistre un paiement « Transfert vérifié » : la facture passe en payée et tout suit comme pour un paiement en ligne (reçu, email, crédit, parrainage). « Refuser » demande une raison, envoyée au client, qui peut renvoyer un justificatif.
- Une référence ne sert qu'une fois par service ; un seul justificatif en attente par facture.
- Pas de lecture automatique de la capture (OCR) : le client tape la référence (Q33, proposition maintenue : bibliothèque lourde pour un gain faible).

## D045 — Questions fréquentes et assistant de recherche (CDC 5, 7, 14, 07/12/2026)

- Chaque entité (le portail aussi) a sa liste de questions et réponses, écrite dans Contenus du site → Sections → Questions fréquentes (40 au plus). Le bloc s'affiche avant le contact seulement s'il y a des questions complètes.
- Les moteurs de recherche les lisent (données FAQPage, uniquement avec les vraies questions et réponses).
- « Assistant FAQ » sans IA en attendant Q32 : un champ « Posez votre question » affiche les réponses qui partagent le plus de mots avec la question (accents et majuscules ignorés) et, sinon, propose d'écrire à l'équipe. Une IA pourra reformuler plus tard, à partir des mêmes réponses.


## D046 — Tableau de bord par branche et analyse des retours sans IA (CDC 9.1, 14, 18, 07/12/2026)

- Le tableau de bord de l'admin a deux filtres : la branche (seulement celles du compte, « Toutes mes branches » s'il y en a plusieurs) et la période (7, 30 ou 90 jours, 12 mois). Une branche hors du périmètre du compte est ignorée, même forcée dans l'adresse.
- Bloc « Activité », affiché selon les droits de chacun : demandes en cours (formulaires nouveaux ou en cours et briefs à valider), projets en cours, montant encaissé sur la période (paiements réussis, comparé à la période précédente), montant restant à encaisser (factures impayées, crédit déduit) et transferts à vérifier.
- Bloc « Satisfaction des participants », réservé aux comptes qui voient les formations : note moyenne avec répartition par étoile, part qui recommande, taux de réponse des présents, nombre de notes basses (1 ou 2). La liste des commentaires de la période se filtre sur les notes de 1 à 3.
- Synthèse rédigée des commentaires par IA : en attente du fournisseur (Q32).

## D047 — Tests A/B des bannières (CDC 6, 18 phase 4, 07/12/2026)

- Dans Contenus → Annonces, « Tester une variante » crée une copie non publiée de l'annonce. On change son contenu (titre, texte, image, bouton, code promo, couleurs), puis on la publie. L'emplacement, les dates, le ciblage et la fréquence restent ceux de l'annonce testée.
- Chaque visiteur reçoit une version tirée au hasard et la garde pendant toute sa visite. Il n'y a pas de cookie dédié : le choix est gardé dans la session.
- Les vues (annonce vraiment affichée) et les clics sur son bouton sont envoyés par la page. Ils sont comptés une fois par visite et par demi-heure, sans les robots, et agrégés par jour (`announcement_stats`), sans donnée personnelle. La liste des annonces montre les vues, les clics et le taux sur 30 jours.
- « Résultats du test » compare les versions. Une version n'est déclarée gagnante qu'avec au moins 100 vues par version et un écart net (test de deux proportions à 95 %) ; sinon le message dit d'attendre.
- « Garder cette version » recopie le contenu gagnant dans l'annonce testée et dépublie les variantes. Leurs chiffres restent consultables.

## D048 — Sawa : espaces, photos et réservations avec acompte (CDC 9.4, 07/12/2026)

Le propriétaire a demandé de construire Sawa sans attendre le concept détaillé (Q12). Le module est donc générique : il sert à toute entité et ne contient aucun espace ni aucun prix inventé.

- **Admin, menu Sawa → Espaces et services :**
  - Type d'espace (terrain, chambre, espace événementiel, service), accroche, description et capacité.
  - Mode de réservation (à l'heure, à la journée, à la nuit, par événement), prix (vide : « Tarif sur devis ») et acompte en %. L'acompte vaut 50 % par défaut, comme sur les devis.
  - Photo de couverture, galerie (plusieurs photos ajoutées d'un coup, ordre par glisser-déposer, description obligatoire pour qu'elles s'affichent) et dates fermées.
  - Le responsable Sawa reçoit les droits « Espaces et réservations » et peut écrire les devis.
- **Les photos d'abord**, à la demande du propriétaire (« pour Sawa c'est l'image qui parle ») :
  - La page d'un espace s'ouvre sur sa photo de couverture en grand, avec un voile sombre pour la lisibilité.
  - La galerie est en mosaïque. La visionneuse plein écran du portfolio (balayage, partage de la photo) est désormais commune.
  - Les données Place sont lues par les moteurs de recherche, avec les photos.
- **Calendrier :** les dates fermées et les réservations confirmées des trois prochains mois sont affichées comme prises, sans motif ni client. Une demande sur des dates prises est refusée.
- **Parcours :**
  1. Le client connecté demande des dates, avec une estimation du prix. L'équipe de l'entité reçoit un e-mail.
  2. « Préparer le devis » ouvre un devis prérempli : espace × nombre d'heures, de jours ou de nuits, avec l'acompte de l'espace. L'équipe le complète et l'envoie.
  3. Le client accepte et paie l'acompte. Le paiement vérifié confirme la réservation, bloque les dates et prévient le client.
  4. L'équipe peut aussi confirmer sans acompte (réglé hors du site), refuser avec un motif ou annuler. Le client peut retirer une demande ouverte.
- **Ouverture au public :** les espaces ne sont visibles et réservables que lorsque l'entité Sawa est « Active ». Elle reste « Bientôt » tant que le propriétaire ne l'ouvre pas, et son titre de référencement contient encore « Bientôt ».


## D049 — Places pour les images qui vendent (07/12/2026)

Le propriétaire veut des emplacements d'images partout où une photo rend l'offre plus désirable ou l'entité plus crédible. Toutes ces images sont facultatives : sans image, la page garde son aspect actuel.

- **Formations, packs et produits numériques :** une section « Image de couverture » dans leur fiche d'admin.
  - L'image est convertie en plusieurs tailles légères, comme pour les articles et les espaces Sawa. Sa description est obligatoire.
  - Elle s'affiche en haut de la carte, dans les listes de l'accueil de l'entité.
  - Sur la page de l'offre, elle s'affiche en grand derrière le titre, sous un voile sombre.
  - Elle sert aussi d'image de partage (WhatsApp, réseaux sociaux) et d'image dans les données lues par les moteurs de recherche.
- **Grand titre de chaque entité :** dans Contenus du site → Accueil, une photo de fond pour ordinateur et une autre pour téléphone, réglables séparément (CDC 6 : « version mobile réglable séparément »).
  - Sans photo téléphone, la photo ordinateur est recadrée.
  - Une description est obligatoire dès qu'une photo est posée.
  - La photo est réduite à 2 400 px au plus avant l'envoi. JPEG ou WebP, 2 Mo au plus.
- **Portail :** la photo du grand titre d'une entité illustre aussi sa ligne dans « Nos entités ».
- **Déjà en place :**
  - les bannières et fenêtres d'annonce, avec leur image ;
  - les articles « Conseils » ;
  - le portfolio ;
  - les espaces Sawa et leur galerie ;
  - le logo et l'image de partage de chaque entité.

## D050 — Badge d'actualité dans l'en-tête (CDC 2.1, 07/12/2026)

Le CDC demande un badge d'actualité réglable et planifiable dans l'en-tête, par exemple « Session Academy ouverte » sur le site Creative. C'est un nouvel emplacement d'annonce, « Badge d'actualité dans l'en-tête », dans Contenus → Annonces. Il hérite donc de tout ce que font déjà les annonces :

- le choix du site, qui peut être celui d'une autre entité que le lien ;
- les dates de début et de fin, la priorité, le public, l'écran et les pages ;
- l'aperçu avant publication ;
- le comptage des vues et des clics, et les tests A/B.

Particularités du badge :
- Le titre fait 32 caractères au plus. Sur un petit téléphone, 22 restent entiers ; au-delà, le texte est coupé par « … ».
- Le badge mène au lien du bouton. Le texte facultatif s'affiche au survol.
- Il ne se ferme pas, ce qui rend la fréquence sans effet, et il n'a pas de compte à rebours.
- Un point pulsé, à la couleur choisie, attire l'œil. Il reste immobile si le visiteur a demandé moins d'animations.

## D051 — Vidéo légère dans le grand titre (CDC 2.1, 07/12/2026)

Le CDC prévoit pour le grand titre de chaque entité un « visuel ou vidéo légère ». Dans Contenus du site → Accueil, une vidéo de fond facultative s'ajoute à la photo.

- **Format :** MP4 ou WebM, 4 Mo au plus. Le conseil donné est une boucle sans son de 10 à 20 secondes.
- **Photo obligatoire :** une vidéo exige une photo ordinateur, qui sert de première image et de solution de repli.
- **Chargement :** la vidéo n'est chargée que sur un écran large (1 024 px et plus). Elle ne l'est pas si le visiteur a demandé moins d'animations ou active le mode économie de données. Les téléphones gardent la photo : la page reste rapide et le forfait du visiteur est épargné.
- **Affichage :** la vidéo apparaît quand elle joue, sous le même voile sombre que la photo. Sans son ni commande, elle est masquée aux lecteurs d'écran.

## D052 — Thème par entité : icône d'onglet, logo pour fond sombre, coins et boutons (CDC 2.1, 07/12/2026)

Le CDC donne à chaque entité un thème complet : palette, logo clair et sombre, favicon, police d'accent et style des boutons. Ces réglages s'ajoutent dans Contenus du site :

- **Identité → Icône de l'onglet (favicon) :** PNG carré, recadré en 512 × 512 avant l'envoi. Sans icône, celle du groupe reste affichée.
- **Identité → Logo pour fond sombre :** version claire du logo, affichée dans le pied de page sombre. Sans ce logo, le nom s'affiche en texte.
- **Couleurs → Coins des cartes et des images :** presque droits, arrondis ou très arrondis. Les grands blocs suivent, avec des coins une fois et demie plus grands.
- **Couleurs → Style des boutons :** carrés, arrondis ou en pilule. Par défaut, les boutons suivent les cartes.

Deux points restent en suspens :
- **La police d'accent** n'est pas proposée : il faut un fichier de police servi par le site et le choix du propriétaire (Q53).
- **Le mode sombre** est traité à part (D053).

## D053 — Mode sombre en option, par entité (CDC 2.1 et 4, 07/12/2026)

Le CDC prévoit un « mode sombre en option » qui « suit la même règle » que le thème. Dans Contenus du site → Couleurs, le réglage « Mode sombre » vaut « Désactivé » par défaut. Réglé sur « Suivre le réglage du téléphone ou de l'ordinateur du visiteur », il s'applique dès que l'appareil du visiteur est en mode sombre.

- **Ce qui change :** les fonds, les textes, les filets et les couleurs d'état passent en version foncée. Les couleurs principale et d'accent de l'entité restent. L'accent des textes reprend l'accent vif, lisible sur fond foncé.
- **Logo :** si un logo pour fond sombre est déposé, il remplace le logo de l'en-tête en mode sombre.
- **Zones déjà foncées :** les grands titres et le pied de page gardent leur fond nuit. Le pack mis en avant reçoit un contour pour rester visible.
- **Périmètre :** seul le site public est concerné. L'espace client, la connexion et l'admin restent clairs.
- **Vérification :** contrôlé à 375 px en mode sombre émulé sur l'accueil Creative, les packs, le brief et le pied de page.

## D054 — Témoignages clients sur l'accueil des entités (CDC 2.1, 07/12/2026)

Le CDC place des témoignages sur l'accueil de Creative et d'Academy (section « Preuves »). Jusqu'ici, seules les réalisations du portfolio en portaient un.

- **Admin, Contenus → Témoignages :** chaque fiche comporte :
  - l'entité où le témoignage s'affiche ;
  - les mots du client, 600 caractères au plus ;
  - son nom, sa fonction et sa structure ;
  - une photo facultative, recadrée en carré ;
  - une note facultative, à ne saisir que si le client l'a donnée lui-même ;
  - l'ordre d'affichage.
- **Accord obligatoire :** on ne peut publier qu'après avoir coché l'accord écrit du client pour son nom, ses mots et sa photo, comme pour les logos et le portfolio. Les droits sont ceux du portfolio, limités aux entités de chacun.
- **Affichage :**
  - jusqu'à six témoignages, sous le bandeau clients et partenaires ;
  - sans photo, les initiales du client s'affichent ;
  - sur téléphone, les cartes défilent au doigt ; sur ordinateur, elles forment une grille.
- **Textes réglables :** le petit titre et le titre se modifient dans Contenus du site → Textes → Témoignages.
- **Aucun témoignage n'est inventé :** la section reste invisible tant qu'aucun témoignage n'est publié.
- **Pas de note moyenne pour les moteurs de recherche :** Google ignore les avis qu'une entreprise publie sur elle-même, et un balisage de ce type ferait courir un risque de pénalité.

## D055 — Badge « IA » sur les formations concernées (CDC 6.4, 07/12/2026)

Le CDC 6.4 prévoit qu'un badge « IA » discret accompagne les formations concernées. Le bloc « ILMAAN et l'IA » existait déjà sur chaque accueil.

- **Admin :** la fiche d'une formation a une case « Formation sur l'intelligence artificielle ».
- **Site :** une fois la case cochée, un petit badge à la couleur d'accent s'affiche en haut à droite de la carte de la formation et au-dessus de son titre, sur sa page.
- **Texte :** le mot du badge se change dans Contenus du site → Textes → Formations.

## D056 — Constructeur de pages par blocs (CDC 6, 07/12/2026)

Le CDC demande un constructeur de pages par blocs, avec aperçu, publication programmée et versions. L'écran est dans Contenus → Pages.

- **Une page :**
  - un site (une entité, hors portail), un titre et une adresse `/{entité}/{adresse}` ;
  - les adresses déjà prises par le site sont refusées : portfolio, brief, conseils, pages légales, etc. ;
  - les blocs, glissés dans l'ordre voulu et duplicables ;
  - un référencement propre, et la page figure dans le plan du site une fois en ligne.
- **Les dix blocs du CDC :**
  - **Grand titre :** avec photo facultative et bouton.
  - **Texte et image :** image à gauche ou à droite.
  - **Grille de services.**
  - **Packs et tarifs :** tous les packs de l'entité, ou une catégorie.
  - **Portfolio :** 3, 6 ou 9 réalisations.
  - **Témoignages.**
  - **Questions fréquentes :** avec leur recherche.
  - **Appel à l'action :** sombre, accent ou clair.
  - **Formulaire :** un formulaire de l'entité, intégré dans la page ; la page est enregistrée comme provenance de la demande.
  - **Compteurs :** à remplir uniquement avec des chiffres vrais.
  Les packs, réalisations, témoignages et questions sont ceux déjà gérés ailleurs : rien n'est saisi deux fois.
- **Aperçu :** le bouton « Aperçu » ouvre la page telle qu'elle sera publiée, même en brouillon, par un lien valable 30 minutes. L'aperçu est marqué « Aperçu » et n'est pas indexé.
- **Publication :**
  - réservée à ceux qui ont le droit de publier ;
  - une date de mise en ligne peut être programmée : la page apparaît à cette heure-là ;
  - une entité « Bientôt » n'affiche que sa page d'attente : ses pages restent visibles en aperçu seulement.
- **Versions :**
  - chaque enregistrement qui change le titre ou les blocs garde une version, avec sa date et son auteur ; les 30 dernières sont conservées ;
  - « Versions » rétablit l'une d'elles, ce qui crée une nouvelle version : rien n'est perdu.
- **Droits :** ceux de « Réglages et contenus ». Comme pour les annonces, pouvoir modifier les contenus suffit pour ajouter ou retirer une page de ses entités.
- **Sécurité :** seuls les dix types de blocs sont acceptés. Les textes sont affichés tels quels, sans HTML, et les liens suivent les mêmes règles que les menus.

## D057 — Mode maintenance et pages fermées, par entité (CDC 6, 07/12/2026)

Le CDC prévoit un « mode maintenance avec message personnalisé » et la « fermeture de pages ». Les réglages sont dans Contenus du site → Maintenance, pour chaque entité.

- **Site en maintenance :** les visiteurs voient une page aux couleurs de l'entité, avec le titre et le message choisis et des boutons pour écrire à l'équipe (WhatsApp et e-mail, si ces contacts sont renseignés).
- **Pages fermées :** une liste d'adresses, par exemple `/creative/brief`. Une * ferme toute une famille : `/creative/packs/*`. Le reste du site reste ouvert.
- **Pour les moteurs de recherche :** la page répond « indisponible temporairement » (code 503), avec un délai de retour d'une heure, et n'est pas indexée. Le référencement n'est pas pénalisé.
- **Ce qui reste ouvert :**
  - l'équipe connectée à l'admin voit le site normalement, pour vérifier son travail ;
  - l'espace client, la connexion, l'admin et les autres entités restent accessibles ;
  - la maintenance du portail ne ferme que l'accueil du groupe.

## D058 — Journal des modifications de l'équipe (CDC 6)

- **Quoi :** chaque création, modification ou suppression faite par un membre de l'équipe connecté est enregistrée : qui, quand, quel élément, et les valeurs avant et après. Cela couvre les contenus, les offres, les pages, les codes promo, les devis, les factures, les espaces, les utilisateurs et les rôles.
- **Ce qui n'est pas enregistré :**
  - les actions des clients et des visiteurs ;
  - les tâches automatiques ;
  - les changements de date seuls.
- **Secrets :** les mots de passe, codes et clés ne sont jamais écrits ; le journal indique seulement « •••• ».
- **Où :** dans l'admin, groupe « Accès », écran « Journal des modifications ». Il est réservé à ceux qui gèrent l'équipe. On peut le filtrer par membre, par type et par action. Il ne peut être ni modifié ni supprimé.
- **Durée :** un an, puis effacement automatique chaque nuit.

## D059 — Visibilité des liens de menu par rôle, et icônes de la barre basse (CDC 6 « Navigation »)

- **Branche :** chaque entité a déjà ses propres menus.
- **Rôle :** chaque lien du menu d'en-tête et du pied de page a un réglage « Visible par » :
  - tout le monde ;
  - les visiteurs non connectés ;
  - les clients connectés ;
  - les partenaires actifs ;
  - personne : le lien reste enregistré dans l'admin mais n'est affiché nulle part, pour le remettre plus tard sans le recréer.
- **Espace client :** chaque lien a une icône à choisir (sinon, une icône automatique) et peut être réservé aux partenaires actifs ou aux clients non partenaires. Par exemple, « Mes gains » pour les uns et « Devenir partenaire » pour les autres.
- **Par défaut :** un lien sans réglage est visible par tous, comme avant.

## D060 — Page « Mon profil » dans l'espace client (CDC 4 et 15)

- **Ce que le client peut faire :**
  - modifier son nom et son téléphone ;
  - changer son mot de passe, en donnant l'actuel ; ses autres appareils sont alors déconnectés ;
  - télécharger une copie de ses données ;
  - demander la suppression de ses données.
- **Adresse e-mail :** elle sert à se connecter, donc elle ne se change pas ici. Le client écrit à l'équipe ; ainsi, une personne qui volerait une session ne peut pas prendre le compte.
- **Suppression :** la demande exige le mot de passe et prévient les administrateurs par e-mail. Les factures sont conservées pour la comptabilité (Q54).
- **Menu :** le lien « Profil » remplace « Formations » dans la barre du bas des nouvelles installations, comme le prévoit le CDC (Accueil, Projets, Paiements, Messages, Profil). Sur une installation existante, l'ajouter dans Entités → Portail → Espace client.

## D061 — Notifications : seuls les serveurs de notification des navigateurs sont appelés (sécurité)

- **Le risque :** un abonnement arrive du navigateur avec une adresse. Jusqu'ici, n'importe quelle adresse en https était acceptée, donc le serveur pouvait être amené à appeler une adresse choisie par un tiers (faille dite SSRF).
- **La correction :** seuls les services de notification des navigateurs sont acceptés, à l'enregistrement de l'abonnement comme à l'envoi :
  - Chrome, Edge et Android ;
  - Firefox ;
  - Safari ;
  - Windows.

## D062 — Projets de pages légales rédigés pour ILMAAN, avec aperçu avant publication

- **Les textes :** à la demande du propriétaire, les six pages légales ont un premier projet rédigé pour ILMAAN :
  - politique de confidentialité ;
  - utilisation des données ;
  - conditions d'utilisation ;
  - mentions légales ;
  - politique de cookies ;
  - conditions de vente.
- **Fidèles au code :** ils décrivent ce que la plateforme fait vraiment (cookies réellement posés, durées de conservation réglées, paiement Mobile Money, parrainage, notifications) et ne nomment aucun prestataire (CDC 6.2).
- **À compléter :** les informations inconnues sont signalées « [À COMPLÉTER] » (société, RCCM, adresse, droits cédés, annulations, durées légales). Les références de lois sont à confirmer par un juriste (Q09).
- **Jamais publiés automatiquement :** ce sont des brouillons, chargés par `php artisan db:seed --class=LegalDraftSeeder` sur les pages qui n'ont encore aucune version. Une page qui a déjà une version n'est pas modifiée.
- **Aperçu :** le bouton « Aperçu » d'une version ouvre la page telle qu'elle sera publiée. Le lien est signé, valable 30 minutes et non référencé.

## D063 — Guides d'utilisation, lisibles sur la plateforme et téléchargeables en PDF

- **Guide client :** page publique `/guide-utilisation` (lien en pied de page et dans « Mon profil »), sommaire cliquable, bouton « Télécharger en PDF ».
- **Guide de l'équipe :** page « Guide d'utilisation » du back-office (menu Accès), ouverte à tout membre de l'équipe, avec son PDF réservé aux comptes de l'équipe.
- **Source unique :** `resources/guides/client.md` et `resources/guides/admin.md` ; la page et le PDF sont produits à partir du même texte, mis à jour avec le code. Aucun prestataire n'est nommé (CDC 6.2).

## D064 — Formulaires du back-office guidés : exemples, contrôle immédiat, explications

- **Exemples :** chaque champ de texte affiche un exemple en gris (adresse e-mail, téléphone, lien, adresse de page, montant, durée…). Un exemple écrit sur le champ lui-même reste prioritaire.
- **Contrôle immédiat :** dès qu'on quitte un champ rempli, son format est vérifié et l'erreur s'affiche sous le champ, sans attendre l'enregistrement. Les champs vides ne sont signalés qu'à l'enregistrement.
- **Règles par nom de champ (côté serveur) :** e-mail, téléphone (`+225 07 00 00 00 00`), lien (page du site `/…` ou adresse `https://…`), ancienne adresse (`/…`), pourcentage (0 à 100), montants, durées et ordres positifs.
- **Explications :** les champs complexes (frais de paiement, devis, formulaires et leurs conditions, modèles de brief, rôles, utilisateurs, descriptions d'images, ordre d'affichage) ont une phrase d'aide ; le référencement affiche un compteur de caractères.
- **Code :** `App\Filament\Components\SmartFields`, appliqué à tous les formulaires du back-office.
