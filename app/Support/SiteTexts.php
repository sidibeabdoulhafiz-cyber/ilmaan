<?php

namespace App\Support;

/**
 * Short public texts written in the page templates, made editable per entity (setting "texts").
 * Each entry: section => [key => [admin label, default text]]. An empty field falls back to the default.
 */
final class SiteTexts
{
    /** @var array<string, array{label: string, texts: array<string, array{0: string, 1: string}>}> */
    public const SECTIONS = [
        'brief' => ['label' => 'Page « Démarrer mon brief »', 'texts' => [
            'eyebrow' => ['Petit titre', 'Brief'],
            'title' => ['Titre', 'Parlez-nous de votre projet'],
            'lead' => ['Introduction', 'Une question à la fois, environ 10 minutes. Vos réponses sont enregistrées au fur et à mesure : vous pouvez reprendre plus tard.'],
            'sign_in_note' => ['Note de connexion', 'Vous serez invité à vous connecter ou à créer votre compte avant de commencer.'],
            'choose' => ['Titre de la liste', 'Choisissez votre besoin'],
            'chosen_pack' => ['Pack choisi (avant le nom)', 'Pack choisi :'],
        ]],
        'portfolio' => ['label' => 'Portfolio', 'texts' => [
            'all_types' => ['Filtre : tous les types', 'Tous les types'],
            'all_sectors' => ['Filtre : tous les secteurs', 'Tous les secteurs'],
            'no_match' => ['Aucun résultat pour un filtre', 'Aucune réalisation pour ce filtre.'],
            'see_all' => ['Lien : toutes les réalisations', 'Voir toutes les réalisations'],
            'start_brief' => ['Bouton : démarrer un brief', 'Démarrer mon brief'],
            'mission' => ['Titre : mission', 'Mission'],
            'deliverables' => ['Titre : livrables', 'Livrables'],
            'before' => ['Étiquette : avant', 'Avant'],
            'after' => ['Étiquette : après', 'Après'],
            'compare' => ['Curseur avant / après (lecteurs d’écran)', 'Comparer avant et après'],
            'related' => ['Titre : autres réalisations', 'Autres réalisations'],
            'home_link' => ['Lien de la section d’accueil', 'Tout le portfolio'],
        ]],
        'faq' => ['label' => 'Questions fréquentes', 'texts' => [
            'found' => ['Résultat de la recherche (:count = nombre)', ':count réponse(s) trouvée(s).'],
            'no_answer' => ['Aucune réponse trouvée', 'Nous n’avons pas encore cette réponse.'],
            'ask_us' => ['Lien vers le contact', 'Posez-nous la question'],
        ]],
        'testimonials' => ['label' => 'Témoignages', 'texts' => [
            'label' => ['Petit titre de la section', 'Témoignages'],
            'title' => ['Titre de la section', 'Ils en parlent mieux que nous'],
            'rating' => ['Note (lue par les lecteurs d’écran, avant le chiffre)', 'Note :'],
        ]],
        'blog' => ['label' => 'Conseils (blog)', 'texts' => [
            'label' => ['Petit titre de la section', 'Conseils'],
            'title' => ['Titre de la section et de la page', 'Nos conseils'],
            'lead' => ['Introduction de la page', ''],
            'all' => ['Lien vers tous les articles', 'Tous les conseils'],
            'read' => ['Lien d’un article', 'Lire l’article'],
            'minutes' => ['Temps de lecture (après le nombre)', 'min de lecture'],
            'related' => ['Titre : articles liés', 'À lire aussi'],
            'empty' => ['Aucun article publié', 'Nos premiers conseils arrivent bientôt.'],
            'cta' => ['Bouton en fin d’article', 'Parler de votre projet'],
        ]],
        'courses' => ['label' => 'Formations', 'texts' => [
            'label' => ['Petit titre de la section', 'Formations'],
            'title' => ['Titre de la section', 'Nos formations'],
            'ai_badge' => ['Badge des formations sur l’IA', 'IA'],
            'sessions_label' => ['Petit titre des sessions', 'Agenda'],
            'sessions_title' => ['Titre des sessions', 'Prochaines sessions'],
            'empty' => ['Aucune formation publiée', 'Les prochaines formations seront annoncées ici.'],
            'no_session' => ['Aucune session programmée', 'Les prochaines dates seront annoncées ici.'],
            'enroll' => ['Bouton d’inscription', 'Je m’inscris'],
            'on_request' => ['Prix non affiché', 'Tarif sur demande'],
            'per_seat' => ['Après le prix', 'par participant'],
            'full' => ['Session complète', 'Complet'],
            'seats_left' => ['Places restantes (avant le nombre)', 'Places restantes :'],
            'outcomes' => ['Titre : objectifs', 'Ce que vous saurez faire'],
            'audience' => ['Titre : public', 'Pour qui'],
            'duration' => ['Titre : durée', 'Durée'],
            'contact' => ['Lien quand le prix est sur demande', 'Nous contacter'],
        ]],
        'spaces' => ['label' => 'Espaces et réservations', 'texts' => [
            'label' => ['Petit titre de la section', 'Réserver'],
            'title' => ['Titre de la section', 'Nos espaces'],
            'capacity' => ['Capacité (avant le nombre)', 'Jusqu’à'],
            'people' => ['Capacité (après le nombre)', 'personnes'],
            'on_request' => ['Prix non affiché', 'Tarif sur devis'],
            'book' => ['Bouton de réservation', 'Demander une réservation'],
            'photos' => ['Titre (lu par les lecteurs d’écran) : photos', 'Photos'],
            'calendar' => ['Titre : calendrier', 'Disponibilités'],
            'calendar_lead' => ['Texte sous le titre du calendrier', 'Les dates ci-dessous sont déjà prises. Toutes les autres sont libres.'],
            'calendar_empty' => ['Aucune date prise', 'Aucune date prise dans les trois prochains mois.'],
            'how' => ['Titre : comment réserver', 'Comment réserver'],
            'steps' => ['Étapes (une par ligne)', 'Choisissez vos dates et envoyez votre demande.
Recevez votre devis dans votre espace.
Payez l’acompte : la réservation est confirmée.'],
            'deposit' => ['Acompte (avant le pourcentage)', 'Acompte à la confirmation :'],
        ]],
        'products' => ['label' => 'Produits numériques', 'texts' => [
            'label' => ['Petit titre de la section', 'Ressources'],
            'title' => ['Titre de la section', 'Produits numériques'],
            'buy' => ['Bouton d’achat', 'Obtenir'],
            'free' => ['Prix nul', 'Gratuit'],
            'on_request' => ['Prix non affiché', 'Sur demande'],
            'contents' => ['Titre : contenu', 'Ce que vous recevez'],
            'delivery' => ['Note sous le bouton', 'Accès immédiat dans votre espace après le paiement.'],
        ]],
        'contact' => ['label' => 'Bandeau contact', 'texts' => [
            'title' => ['Titre', 'Parlons de votre projet.'],
            'brief_label' => ['Bouton brief', 'Démarrer mon brief'],
        ]],
        'form' => ['label' => 'Formulaires', 'texts' => [
            'required' => ['Mention des champs obligatoires', 'Champ obligatoire'],
            'back' => ['Lien de retour', 'Retour au site'],
            'errors' => ['Message d’erreur', 'Merci de corriger les champs signalés.'],
        ]],
        'legal' => ['label' => 'Pages légales', 'texts' => [
            'nav_title' => ['Titre du menu latéral', 'Informations légales'],
            'pending_title' => ['Texte en attente : titre', 'Ce texte est en cours de rédaction.'],
            'pending_text' => ['Texte en attente : explication', 'Il sera publié ici après relecture.'],
            'pending_contact' => ['Texte en attente : contact', 'Pour toute question, écrivez-nous :'],
            'updated' => ['Date de mise à jour (avant la date)', 'Dernière mise à jour le'],
            'addition' => ['Titre des dispositions de l’entité (avant le nom)', 'Dispositions propres à'],
        ]],
        'guide' => ['label' => 'Guide d’utilisation', 'texts' => [
            'title' => ['Titre', 'Guide d’utilisation'],
            'description' => ['Description (moteurs de recherche)', 'Comment créer votre compte, demander une création, payer, suivre vos projets et vos formations sur les sites ILMAAN.'],
            'download' => ['Bouton de téléchargement', 'Télécharger le guide (PDF)'],
            'contents' => ['Titre du sommaire', 'Sommaire'],
            'footer_link' => ['Lien du pied de page', 'Guide d’utilisation'],
        ]],
    ];

    public static function default(string $key): string
    {
        [$section, $name] = array_pad(explode('.', $key, 2), 2, '');

        return self::SECTIONS[$section]['texts'][$name][1] ?? '';
    }
}
