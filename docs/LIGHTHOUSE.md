# Lighthouse mobile (360 px) — phase 0, 05/12/2026, serveur local

| Page | Performance | Accessibilité | Bonnes pratiques | SEO | LCP | CLS | TBT | Poids total |
|---|---|---|---|---|---|---|---|---|
| / | 72 | 100 | 100 | 100 | 1.3 s | 0 | 1,610 ms | 50 KiB |
| /academy | 100 | 100 | 100 | 100 | 1.2 s | 0 | 0 ms | 48 KiB |
| /creative | 100 | 100 | 100 | 100 | 1.2 s | 0 | 0 ms | 50 KiB |
| /sawa | 100 | 100 | 100 | 100 | 1.2 s | 0 | 0 ms | 48 KiB |

Rapports complets : `docs/lighthouse/*.report.html`.

\* Le premier passage sur `/` a mesuré un temps de blocage élevé alors que la page ne charge aucun JavaScript (0,02 Ko) : bruit de la machine locale (serveur de développement monothread, navigateur ouvert en parallèle). Deux nouvelles mesures isolées donnent 100 / 100 / 100 / 100. La mesure de référence sera celle de la CI sur la recette.

# Lighthouse mobile — recette phase 1, 07/12/2026, copie locale en mode production

| Page | Performance | Accessibilité | Bonnes pratiques | SEO |
|---|---|---|---|---|
| / | 65–68 | 100 | 100 | 100 |
| /creative | 68–70 | 100 | 100 | 100 |
| /academy | 62–98 | 100 | 100 | 100 |
| /creative/packs/tournoi-royal | 76 | 100 | 100 | 100 |
| /creative/portfolio | 88 | 98 → 100 (ordre des titres corrigé) | 100 | 100 |
| /creative/portfolio/reseaux-demo-d | 83 | 100 | 100 | 100 |
| /creative/formulaires/devis | 76 | 100 | 100 | 100 |
| /sawa | 65 | 100 | 100 | 100 |

La note de performance n'est pas exploitable sur ce poste : indice de puissance mesuré par Lighthouse 295 (référence ≈ 1 000), temps de réponse du serveur entre 0,7 et 6,4 s d'un passage à l'autre alors qu'une requête seule répond en 0,15 s, et la même page varie de 62 à 98. Les métriques lues dans le navigateur restent dans le budget (affichage principal 0,55 à 0,63 s, décalage 0, aucun JavaScript externe). Le serveur de développement ne compresse pas les fichiers (gzip prévu en production, CDC 16). Hors production, le site envoie volontairement `noindex` : le SEO n'atteint 100 qu'en mode production.

Mesure de référence à refaire sur la recette en ligne.
