# Questions ouvertes (TODO owner)

Toute valeur marquée `TODO(owner)` dans le code renvoie à une question de ce fichier.
Reprise de la section 20 du cahier des charges v1.2, complétée par les points relevés pendant la phase 0.
Statut : **ouvert** tant que le propriétaire n'a pas répondu.

## Reprise de la section 20

| # | Sujet | Question | Bloque | Statut |
|---|---|---|---|---|
| Q01 | Paiement (SasPay) | Réseaux réellement disponibles en Côte d'Ivoire (Wave, Orange Money, MTN, Moov), frais réels d'encaissement et de retrait, mode de frais du compte (`DEDUCTED` souhaité, option `ALLOW_CLIENT_OVERRIDE`), délais de reversement, conditions de remboursement, autorisation d'opérer en CI. | Phase 1 (adaptateur SasPay) | ouvert |
| Q02 | Hébergement LWS | Offre exacte (mutualisé ou VPS) et résultat des vérifications de la section 16 (voir Q20 et `docs/DEPLOYMENT.md`). | Recette phase 0 | ouvert |
| Q03 | Packs Creative | Noms, promesses, délais et logos reçus (voir `docs/CONTENT_SOURCES.md`). Restent : **prix en FCFA** et livrables détaillés de chaque pack. | Phase 1 | en partie résolu |
| Q04 | Parrainage | Récompenses chiffrées, délai de sécurité, paliers de départ. | Phase 2 | ouvert |
| Q05 | Brief | Compte obligatoire ou non avant de remplir un brief. | Phase 1 | ouvert |
| Q06 | IA | Fournisseur d'IA et budget mensuel maximal. | Phase 1 | ouvert |
| Q07 | Langues | Français seul, ou anglais aussi pour la formation internationale. | Phase 1 | ouvert |
| Q08 | Identité visuelle | Charte existante ou à créer avec les packs Creative. Les couleurs et polices actuelles des seeders sont des **valeurs de démonstration**. | Phase 1 | ouvert |
| Q09 | Textes légaux | Conditions générales, politique de confidentialité, mentions légales, cookies, conditions de vente (relecture juriste). | Phase 1 | ouvert |
| Q10 | Administration | Qui administre la plateforme au quotidien (compte administrateur réel à créer). | Mise en production | ouvert |
| Q11 | SMS | Activer l'option plus tard, et avec quel fournisseur (non prioritaire). L'option est prête (D043) : il ne manque que le fournisseur, ses clés et le nom d'expéditeur accepté par les opérateurs. | Phase 3 | ouvert |
| Q12 | Sawa | Concept détaillé avant la phase 3. Construit en module générique à la demande du propriétaire (D048) : espaces, photos, tarifs et règles restent à saisir ; ouvrir l'entité (statut « Active ») et changer son titre « Bientôt ». | Phase 3 | en partie traité |
| Q13 | Adresses | Chemins sur un seul domaine (implémenté par défaut : `/`, `/creative`, `/academy`, `/sawa`) ou sous-domaines / domaines par entité ; **nom de domaine principal**. | Recette | ouvert |
| Q14 | Nom Academy | « ILMAAN Academy » ou « ILMAAN Académie », et l'adresse `/academy` ou `/academie`. Le slug est modifiable en base ; `/academy` est utilisé par défaut. | Phase 1 | ouvert |
| Q15 | Réseaux sociaux | Liens exacts des pages Facebook ILMAAN Creative et ILMAAN Académie, et tout autre compte. Aucun lien n'est saisi dans les seeders. | Phase 1 | ouvert |
| Q16 | Bandeau logos | Clients et partenaires à afficher pour Creative et Academy, avec l'accord de chaque marque. | Phase 1 | ouvert |
| Q17 | Déclinaisons | Couleurs fournies le 05/12/2026 (bleu, vert, orange, D024), codes relevés sur l'image : confirmer les codes officiels (hexadécimal) et les combinaisons par entité. Le groupe n'a pas de logo ; un logo par entité peut être ajouté dans « Contenus du site ». | Phase 1 | ouvert |
| Q18 | Academy | Vitrine dès la phase 1 (proposé) ou avec les modules en phase 2. | Phase 1 | ouvert |

## Points relevés pendant la phase 0

| # | Sujet | Question | Bloque | Statut |
|---|---|---|---|---|
| Q19 | Contacts | Creative : email, deux téléphones et WhatsApp (+225 07 16 64 05 78, confirmé le 06/12/2026) reçus. Restent : adresse, et contacts du groupe, d'Academy et de Sawa. | Phase 1 | en partie résolu |
| Q20 | LWS — capacités | Version PHP sélectionnable : la plateforme vise **PHP 8.4** (les outils de test Pest 5 l'exigent ; Laravel 13 accepte 8.3). LWS propose-t-il 8.4 ? Accès SSH, Composer, cron à la minute, Node.js, pointage du domaine sur `public/`, limites mémoire / processus / disque. | Recette | ouvert |
| Q21 | Recette | Sous-domaine de recette (par ex. `recette.<domaine>`), identifiants de protection par mot de passe, accès SSH ou SFTP à fournir comme secrets du dépôt. | Déploiement automatisé | ouvert |
| Q22 | Dépôt distant | Hébergeur Git (GitHub, GitLab…) et dépôt à utiliser : l'intégration continue est écrite pour GitHub Actions ; aucun dépôt distant n'est configuré. | CI distante | ouvert |
| Q23 | Emails | Domaine d'envoi et accès Brevo (SPF, DKIM) ; en attendant, les emails partent dans le journal (`MAIL_MAILER=log`). | Phase 1 | ouvert |
| Q24 | Signature | La signature institutionnelle de la section 1.1 est reprise telle quelle dans les seeders : à confirmer. | Phase 1 | ouvert |
| Q25 | Polices | Polices définitives (latine et arabe pour « علمان »). Les seeders utilisent des polices système, sans chargement externe. | Phase 1 | ouvert |
| Q26 | Révisions | Le visuel « Packs » indique 2, 3, 3 et 3 révisions (Premium et Signature « à valider ») ; le CDC 6.3 proposait 2, 3 et 5. Quelles valeurs retenir ? | Phase 1 | ouvert |

## Points relevés pendant la phase 1

| # | Sujet | Question | Bloque | Statut |
|---|---|---|---|---|
| Q27 | Paiement — webhooks | La spécification OpenAPI ne décrit pas le contenu de `data` des événements `transaction.*`. Le webhook sert donc seulement de signal : chaque paiement est revérifié par l'API avant d'être marqué payé. Merci de transmettre un exemple réel de `transaction.success` (environnement de test). | Mise en production du paiement | ouvert |
| Q28 | Paiement — remboursements | Aucun point d'accès de remboursement dans la spécification OpenAPI. Les remboursements se font depuis le tableau de bord du prestataire, puis sont notés dans l'admin. À confirmer. | Phase 1 | ouvert |
| Q29 | Facturation | Acompte par défaut : 50 % du devis (réglable par devis et dans les réglages `billing`). Durée de validité d'un devis : 14 jours. Pays de paiement : Côte d'Ivoire (`CI`), devise XOF. Valeurs à confirmer. | Phase 1 | ouvert |
| Q30 | Paiement — accès | Clés de test (`sk_test_…`) et secret de signature du webhook à fournir comme variables d'environnement (`SASPAY_API_KEY`, `SASPAY_WEBHOOK_SECRET`). En attendant, la passerelle de test intégrée (`PAYMENT_GATEWAY=fake`) simule tout le parcours. | Paiement réel | ouvert |
| Q31 | Brief — compte | Compte obligatoire avant le brief (CDC 20) ? Choix provisoire : oui, pour garantir la reprise et la confidentialité. Alternative : brief invité repris par lien envoyé par email. | Phase 1 | ouvert |
| Q32 | Brief — IA | Fournisseur d'IA et budget mensuel maximal (CDC 14 et 20) pour reformuler, suggérer et résumer. En attendant, la synthèse est structurée sans IA. **Décision du propriétaire (07/12/2026) : on se passe d'IA.** La FAQ, l'analyse des retours et le brief fonctionnent sans. | Phase 1 | clos |
| Q33 | Brief — OCR | La lecture de documents dans le navigateur ajoute une bibliothèque JavaScript lourde (plusieurs Mo, chargée seulement à la demande). D'accord pour l'ajouter ? | Phase 1 | ouvert |
| Q34 | Typographie | Le propriétaire a choisi **Poppins** (05/12/2026) : Q25 résolue pour la police latine. Fichiers auto-hébergés, sans appel à un service tiers. | — | résolu |
| Q35 | Projets — lien de validation | Durée de validité du lien sécurisé envoyé au client pour valider une étape (CDC 9.2 : « durée limitée », sans valeur). Valeur provisoire : 14 jours, réglable (`projects.link_validity_days`). | Phase 1 | ouvert |
| Q36 | Projets — fichiers livrés | Délai avant suppression des fichiers finaux déposés sur l'hébergement, et délai du rappel envoyé au client avant suppression (CDC 9.2 : « délai réglable », sans valeur). Tant qu'il n'est pas fixé, rien n'est supprimé automatiquement. | Phase 1 | ouvert |
| Q37 | Projets — révision supplémentaire | Quand les révisions incluses sont dépassées, l'équipe est alertée et le client voit qu'une modification peut être facturée. Faut-il bloquer la demande, ou ajouter automatiquement une ligne au devis (prix de la fiche pack) ? | Phase 1 | ouvert |
| Q38 | Portfolio — « Vu » et cœurs anonymes | Le CDC 10 permet un cœur sans compte et un « Vu » synchronisé sur le compte. Pour l'instant, le cœur demande un compte (contre les abus) et « Vu » reste dans le navigateur (pas de suivi côté serveur sans consentement). Garder ce choix ? | Phase 1 | ouvert |
| Q39 | Portfolio — format des couvertures | Ratio des vignettes de la grille : 4/3 provisoire, réglable (`portfolio.cover_ratio`). À confirmer avec la charte. | Phase 1 | ouvert |
| Q40 | Image de partage | Image affichée quand un lien du site est partagé (réseaux sociaux, WhatsApp), 1200 × 630 px, par entité (`seo.share_image`). À fournir. | Phase 1 | ouvert |
| Q41 | SEO local | Adresse, horaires et lien de carte pour la page contact et les données LocalBusiness (CDC 5, Abidjan) : `contacts.address` (rue, ville), `contacts.opening_hours`, `contacts.map_url`. | Phase 1 | ouvert |
| Q42 | ILMAAN Soft | Entité ajoutée le 05/12/2026 (création de solutions numériques : applications, SaaS, sites web), au statut « bientôt » avec liste d'attente. À fournir : date de lancement, offres, textes, palette et logo, liens sociaux. Dans une base existante, ajouter « Soft » aux sujets du formulaire de contact depuis l'admin. | Phase 1 | ouvert |
| Q43 | Packs par domaine | Catégories en place (05/12/2026) : « Branding et identité visuelle » et « Infographie spécial tournoi » (packs, prix et contenus de l'affiche du propriétaire). À confirmer pour les packs tournoi : délai de livraison et nombre de révisions incluses (2 par défaut, CDC 6.3). Autres catégories (communication événementielle…) : à créer dans l'admin avec leur contenu. Le numéro WhatsApp de l'affiche (+225 07 16 64 05 78) est confirmé pour le site (06/12/2026). | Phase 1 | ouvert |
| Q44 | Portfolio ILMAAN Soft | Plateformes COFFACI et Mondialito Sports ajoutées le 05/12/2026 avec des captures des sites en ligne, publiées sur la page « bientôt » de Soft. À confirmer : accord de publication des deux clients, date de réalisation, témoignage éventuel. | Phase 1 | ouvert |
| Q45 | Academy — catalogue | Formations à publier (CDC 9.3 cite la formation IA et Job Starter) : titres, contenus, durée, prix par participant, dates des premières sessions, formateurs, lien de visioconférence. Rien n'est publié tant que ces informations manquent ; tout se saisit dans Academy → Formations et Academy → Sessions. | Phase 2 | ouvert |
| Q46 | Produits numériques | Job Starter (CDC 9.3) : fichier du guide, lien de la boîte à outils, prix, nombre de téléchargements permis, texte de présentation. Rien n'est publié tant que ces éléments manquent ; tout se saisit dans Academy → Produits numériques. | Phase 2 | ouvert |
| Q47 | Parrainage — valeurs | Le tableau « Cas » du CDC 11 est illustratif ; aucune règle de récompense n'est créée tant que ILMAAN ne fixe pas : montant du crédit au parrain (5 000 FCFA ?), avantage du filleul (10 % sur le premier pack ?), paliers (place offerte au 3e parrainage Academy ?), durée de validité du crédit, plafond de récompenses par personne et par jour, montant au-dessus duquel l'équipe valide à la main. Délai de sécurité : 7 jours (CDC 4). Tout se règle dans Parrainage → Règles de récompense et Entités → ILMAAN → Contenus du site → Parrainage. | Phase 2 | ouvert |
| Q48 | Partenaires — paliers et avantages | Paliers à créer (Bronze, Argent, Or ?) avec leur seuil de parrainages validés, les avantages de chacun (commission en crédit, remise sur leurs prestations, prestation offerte au 5e parrainage ?), et les visuels à partager. Tout se saisit dans Parrainage → Paliers partenaires, Règles de récompense, Codes promo et Supports à partager. | Phase 2 | ouvert |
| Q49 | Fidélité — valeurs | Part de chaque paiement rendue en crédit (et sa durée de validité), remise de l'offre d'anniversaire et sa durée. Les deux mécanismes restent éteints tant qu'ils ne sont pas activés dans Entités → ILMAAN → Contenus du site → Fidélité. | Phase 2 | ouvert |
| Q50 | Emailing — réglages et textes | Réserve transactionnelle (50/jour), plafond de 2 campagnes par semaine et par contact, heures calmes 21 h – 8 h : à confirmer. Relire les 4 modèles (Newsletter, Offre, Demande d'avis, Relance) dans Communication → Modèles. L'envoi réel attend le domaine d'envoi (Q23). | Phase 2 | ouvert |
| Q51 | Notifications push | Adresse de contact à déclarer avec les clés (`VAPID_SUBJECT`, par exemple mailto:contact@…), icône d'application définitive (sinon la lettre aux couleurs du portail), et sujets Soft et Company à ajouter quand ces branches ouvrent. | Phase 2 | ouvert |
| Q52 | Paiement par transfert (secours) | Numéros Mobile Money où recevoir les transferts (service, numéro, titulaire) et consignes à afficher. L'option reste éteinte tant qu'ils ne sont pas saisis (D044). | Phase 2 | ouvert |
| Q53 | Police d'accent par entité | Le CDC prévoit une police d'accent par entité. Quelle police pour Creative, Academy et Sawa (nom exact, fichiers ou licence) ? Sans réponse, toutes gardent Poppins (D052). | Phase 4 | ouvert |
| Q54 | Suppression des données | Un client peut demander la suppression de ses données depuis « Mon profil » ; les administrateurs reçoivent un e-mail et traitent la demande à la main. À fixer : délai de réponse, et durée de conservation des factures et paiements (obligation comptable) avant de rendre anonymes ces données. À faire relire avec les textes légaux (Q09). | Avant mise en ligne | ouvert |
| Q55 | Sauvegardes | Le CDC prévoit une sauvegarde quotidienne chiffrée de la base et des fichiers, copiée hors serveur. Soit l'offre LWS la fournit (à vérifier, Q20), soit il faut ajouter un module de sauvegarde au projet (nouvelle dépendance à approuver) et choisir où copier les sauvegardes (autre hébergement, stockage en ligne). | Avant mise en ligne | ouvert |

## Propositions par défaut (06/12/2026)

À la demande du propriétaire, chaque question reçoit une proposition. Elle s'applique tout de suite quand elle ne dépend que d'un réglage, et se change dans l'admin sans développeur. Les questions qui demandent une information que seul le propriétaire possède (prix, textes légaux, clés, adresses, liens) restent ouvertes : le champ existe déjà dans l'admin, il suffit de le remplir.

| # | Proposition | Où la changer dans l'admin |
|---|---|---|
| Q03 | Prix des packs de marque : à saisir par le propriétaire ; en attendant, « Tarif sur devis ». L'assistant de prix aide à arrondir. | Creative → Packs → chaque pack |
| Q05, Q31 | Compte obligatoire avant le brief (reprise du brouillon, confidentialité). | Choix de fonctionnement (à revoir si les abandons sont nombreux) |
| Q07 | Français seul en phase 1. | — |
| Q09 | Textes légaux : modèles à faire relire par un juriste ; aucun texte inventé. | Contenus → Pages légales |
| Q13 | Un seul domaine avec des chemins (`/creative`, `/academy`…) : toute l'autorité de référencement reste sur un domaine. | Réglage d'hébergement |
| Q14 | « ILMAAN Academy », adresse `/academy`. | Groupe → Entités |
| Q15 | Liens des réseaux à saisir. | Groupe → Entités → Contenus du site → Contacts et réseaux |
| Q16 | Bandeau des clients et partenaires (CDC 6.5) : à construire, logos ajoutés depuis l'admin avec l'accord de chaque marque. | À venir |
| Q17 | Couleurs actuelles (bleu `#1d5eb8`, vert `#3fa535`, orange `#f39200`) gardées. | Groupe → Entités → Contenus du site → Couleurs |
| Q18 | Vitrine Academy dès la phase 1 (déjà en ligne). | — |
| Q24 | Signature du CDC 1.1 gardée. | Groupe → Entités → ILMAAN → Contenus du site → Commun au groupe |
| Q26 | Révisions : 2, 3, 3 et 3 comme sur le visuel du propriétaire. | Creative → Packs → « Révisions incluses » |
| Q29 | Acompte 50 %, devis valable 14 jours. | Entités → ILMAAN → Contenus du site → Commun au groupe → Facturation et projets |
| Q33 | Pas de lecture automatique de documents (OCR) en phase 1 : page plus légère. | — |
| Q35 | Lien de validation valable 14 jours. | Entités → ILMAAN → Contenus du site → Commun au groupe → Facturation et projets |
| Q36 | Fichiers livrés gardés 90 jours, rappel au client 7 jours avant leur retrait (appliqué). Vide = jamais supprimés. | Entités → ILMAAN → Contenus du site → Commun au groupe → Facturation et projets |
| Q37 | Révision au-delà du forfait : l'équipe est alertée, le client est prévenu qu'elle peut être facturée, et l'équipe ajoute la ligne au devis elle-même. Pas de ligne automatique, pour ne pas fausser un devis déjà accepté. | Prix par pack : Creative → Packs |
| Q38 | Cœur avec compte (contre les abus), « Vu » gardé dans le navigateur. | — |
| Q39 | Vignettes du portfolio au format 4/3. | Contenus du site → Sections → Portfolio |
| Q40 | Image de partage générée automatiquement aux couleurs de chaque entité (nom, accroche, adresse), 1200 × 630 px (appliqué le 06/12/2026). Une image déposée dans l'admin la remplace. | Contenus du site → Référencement |
| Q41 | Adresse, jours et heures d'ouverture, lien de carte : à saisir ; ils alimentent les informations lues par Google. | Contenus du site → Contacts et réseaux |
| Q43 | Délai des packs tournoi : à saisir par le propriétaire ; révisions 2 par défaut. | Creative → Packs |
