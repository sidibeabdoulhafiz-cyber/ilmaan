# ILMAAN — règles pour les agents

Source de vérité : `docs/cahier-des-charges-v1.2.docx` (CDC v1.2). Décisions : `docs/DECISIONS.md`. Questions : `docs/OPEN_QUESTIONS.md`.

- Ne rien inventer (API de paiement, tarifs, prix des packs, textes légaux, liens sociaux) : écrire `TODO(owner)` et ajouter la question à `docs/OPEN_QUESTIONS.md`.
- Interface en français ; code, commentaires, commits, tables et classes en anglais.
- Aucun texte public ne nomme une technologie ou un prestataire (CDC 6.2).
- Une fonctionnalité = une branche ; Pest, Pint, Larastan (niveau 6) verts avant fusion.
- Chaque modèle a une policy ; toute entrée est validée côté serveur ; aucun secret dans Git.

## Intégration de l'API SasPay

- Utilisez la documentation officielle : /llms.txt de la documentation SasPay.
- Utilisez la spécification OpenAPI : /api-reference/openapi.json.
- Utilisez l'URL de base `https://api.saspay.me/api/v1`.
- Effectuez toutes les requêtes SasPay depuis le backend.
- Stockez la clé API dans un gestionnaire de secrets ou une variable d'environnement.
- Ne placez jamais la clé API dans le frontend, les logs ou le dépôt Git.
- Envoyez la clé avec `Authorization: Bearer sk_test_...` en développement, `sk_live_...` en production.
- Montants : chaînes décimales (`"2500.00"`), jamais de flottants.
- Envoyez un `Idempotency-Key` sur `POST /payments/softpay/`, `POST /payouts/initialize/`, `POST /wallet-transfers/` et `POST /payments/{payment_id}/retry/`.
- Ne livrez un produit ou n'activez un accès que lorsque `GET /payments/{payment_id}/verify/` renvoie `SUCCESS`.
- Si `checkout_url` est non vide après un softpay, redirigez le client vers cette URL.
- Vérifiez la signature des webhooks (`X-Webhook-Signature`, `X-Webhook-Timestamp`) sur le corps brut, et rejetez un horodatage de plus de 300 secondes.
- Pour un retrait, whitelistez l'IP du serveur ; sinon l'appel renvoie `403 ip_not_whitelisted`.
- Gérez les réponses `401`, `403`, `404`, `409`, `422` et `429` selon l'endpoint ; en cas de `429`, espacez les appels.
- N'inventez aucun endpoint, champ, statut ou événement absent de la spécification OpenAPI.

> Phase 0 : l'adaptateur de paiement n'est pas codé. Skill complet : `.claude/skills/saspay-integration/SKILL.md`.
