<?php

return [
    'file_upload' => [
        'placeholder' => 'Aucun fichier envoyé',
        'actions' => ['download' => ['label' => 'Télécharger'], 'open' => ['label' => 'Ouvrir']],
    ],
    'select' => [
        'actions' => ['clear' => ['label' => 'Effacer'], 'remove_option' => ['label' => 'Retirer']],
        'error_message' => 'Chargement impossible.',
        'required_description' => 'Obligatoire',
        'search_label' => 'Rechercher',
    ],
    'checkbox_list' => ['required_description' => 'Obligatoire'],
    'toggle_buttons' => ['required_description' => 'Obligatoire'],
    // Screen reader announcements when items are moved (missing from the package's French file).
    'builder' => ['reordering' => ['item' => 'Bloc', 'position' => ':label, position :position sur :count', 'moved' => ':label déplacé en position :position sur :count']],
    'repeater' => ['reordering' => ['item' => 'Élément', 'position' => ':label, position :position sur :count', 'moved' => ':label déplacé en position :position sur :count']],
    'key_value' => ['reordering' => ['row' => 'Ligne', 'position' => ':label, position :position sur :count', 'moved' => ':label déplacée en position :position sur :count']],
];
