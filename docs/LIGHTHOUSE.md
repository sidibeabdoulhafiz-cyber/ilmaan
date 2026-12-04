# Lighthouse mobile (360 px) — phase 0, 05/12/2026, serveur local

| Page | Performance | Accessibilité | Bonnes pratiques | SEO | LCP | CLS | TBT | Poids total |
|---|---|---|---|---|---|---|---|---|
| / | 72 | 100 | 100 | 100 | 1.3 s | 0 | 1,610 ms | 50 KiB |
| /academy | 100 | 100 | 100 | 100 | 1.2 s | 0 | 0 ms | 48 KiB |
| /creative | 100 | 100 | 100 | 100 | 1.2 s | 0 | 0 ms | 50 KiB |
| /sawa | 100 | 100 | 100 | 100 | 1.2 s | 0 | 0 ms | 48 KiB |

Rapports complets : `docs/lighthouse/*.report.html`.

\* Le premier passage sur `/` a mesuré un temps de blocage élevé alors que la page ne charge aucun JavaScript (0,02 Ko) : bruit de la machine locale (serveur de développement monothread, navigateur ouvert en parallèle). Deux nouvelles mesures isolées donnent 100 / 100 / 100 / 100. La mesure de référence sera celle de la CI sur la recette.
