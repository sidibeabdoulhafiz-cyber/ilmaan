<?php

// Email wording. Every line can be reworded in the admin (« Textes de l’interface »).
return [
    'greeting' => 'Bonjour,',
    'open_project' => 'Ouvrir le projet',

    'created_subject' => 'Nouveau projet :number : :title',
    'created_line' => ':client — :title.',
    'created_assign' => 'Assignez le projet pour lancer le travail.',

    'review_subject' => 'Votre avis est attendu : :stage (:number)',
    'review_line' => 'L’étape « :stage » de votre projet « :title » est prête.',
    'review_help' => 'Ouvrez le lien pour valider ou demander une modification. Aucune connexion n’est nécessaire.',
    'review_action' => 'Voir et donner mon avis',

    'reminder_subject' => 'Rappel : votre avis est attendu (:number)',
    'reminder_line' => 'L’étape « :stage » de votre projet « :title » attend toujours votre réponse.',

    'decision_subject' => 'Projet :number : :decision',
    'decision_line' => ':author : :decision — étape « :stage » (:channel).',
    'decision_over' => 'Attention : les révisions incluses dans le pack sont dépassées (:used / :included).',

    'comment_subject' => 'Nouveau message sur votre projet :number',
    'comment_action' => 'Répondre',
    'comment_team_subject' => 'Message du client — :number',

    'delivered_subject' => 'Votre projet :number est livré',
    'delivered_line' => 'Les fichiers finaux de votre projet « :title » sont prêts.',
    'delivered_locked' => 'Ils seront téléchargeables dès le règlement du solde.',
    'delivered_action' => 'Voir mon projet',
    'delivery_reminder_subject' => 'Projet :number : téléchargez vos fichiers',
    'delivery_reminder_line' => 'Les fichiers finaux de « :title » seront retirés de notre serveur le :date. Pensez à les télécharger d’ici là.',

    'brief_subject' => 'Nouveau brief : :template',
    'brief_line' => ':client a envoyé un brief « :template ».',
    'brief_action' => 'Ouvrir le brief',

    'form_subject' => 'Nouvelle demande : :form',
    'form_sla' => 'Délai de réponse visé : :hours h.',
    'form_action' => 'Ouvrir dans l’admin',

    'quote_subject' => 'Votre devis :number — :entity',
    'quote_line' => 'Votre devis :number est prêt : :amount, frais inclus.',
    'quote_valid_until' => 'Il est valable jusqu’au :date. Vous pouvez l’accepter en ligne et régler l’acompte.',
    'quote_action' => 'Voir le devis',
    'code_subject' => ':code est votre code ILMAAN',
    'code_line' => 'Voici votre code pour confirmer votre adresse email :',
    'code_validity' => 'Il est valable :minutes minutes.',
    'code_ignore' => 'Si vous n’avez pas créé de compte, ignorez simplement ce message.',
    'enrollment_subject' => 'Inscription confirmée — :course',
    'enrollment_line' => 'Votre place pour « :course » est confirmée : :when.',
    'enrollment_where' => 'Le lien de connexion et les supports sont dans votre espace, rubrique Formations.',
    'enrollment_action' => 'Voir ma formation',
    'evaluation_subject' => 'Votre avis sur « :course »',
    'evaluation_line' => 'Merci d’avoir suivi cette formation. Deux minutes pour nous dire ce que vous en avez pensé ?',
    'evaluation_action' => 'Donner mon avis',
    'certificate_subject' => 'Votre certificat — :course',
    'certificate_line' => 'Votre certificat :number est prêt. Vous pouvez le télécharger depuis votre espace.',
    'certificate_action' => 'Télécharger mon certificat',
    'product_subject' => 'Votre produit est disponible — :product',
    'product_line' => '« :product » est disponible dans votre espace, rubrique Produits.',
    'product_code' => 'Votre code d’accès : :code',
    'product_action' => 'Accéder à mon produit',
    'reward_subject' => 'Vous avez gagné :amount de crédit',
    'reward_line' => 'Merci d’avoir fait connaître ILMAAN : :amount de crédit ont été ajoutés à votre portefeuille.',
    'reward_expires' => 'Ce crédit est valable jusqu’au :date.',
    'reward_action' => 'Voir mon crédit',
    'payment_subject' => 'Paiement reçu — facture :number',
    'payment_line' => 'Nous avons bien reçu votre paiement de :amount pour la facture :number.',
    'payment_action' => 'Voir la facture et le reçu',
    'payment_salutation' => 'Merci de votre confiance.',
];
