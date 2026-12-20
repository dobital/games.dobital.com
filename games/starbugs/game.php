<?php
// Texte mit ['de' => …, 'en' => …, 'fr' => …] erscheinen in der Sprache des Besuchers
return [
    'title' => 'Starbugs',
    'prefix' => 'sb', // Anfang der Funktionsnamen in validate.php
    'lang_key' => 'starbugs.lang', // dort merkt sich das Spiel seine Sprache; das Portal setzt sie beim Sprachwechsel
    'order' => 1,
    'genre' => 'Shooter',
    'tagline' => [
        'de' => 'Kammerjäger im Weltall.',
        'en' => 'Pest control in outer space.',
        'fr' => 'Dératiseur de l’espace.',
    ],
    'description' => [
        'de' => 'Mücken, Maden, Kakerlaken: Das All hat Ungeziefer. Sammle Credits, rüste dein Schiff in Ricks Werkstatt auf und räum fünf Level leer, vom Schwarm bis zum Insektenhotel. Am Ende jedes Levels wartet etwas Großes.',
        'en' => 'Mosquitoes, maggots, cockroaches: space has a bug problem. Collect credits, upgrade your ship in Rick’s Garage and clear out five levels, from the swarm to the bug hotel. Something big waits at the end of every level.',
        'fr' => 'Moustiques, asticots, cafards : l’espace grouille de bestioles. Ramasse des crédits, améliore ton vaisseau à l’atelier de Rick et nettoie cinq niveaux, de l’essaim jusqu’à l’hôtel à insectes. Au bout de chaque niveau, quelque chose de gros t’attend.',
    ],
    'facts' => [
        'de' => ['Fünf Level mit Endgegnern', 'Tastatur, Maus, Touch und Controller', 'Deutsch, Englisch, Französisch'],
        'en' => ['Five levels with boss fights', 'Keyboard, mouse, touch and controller', 'German, English, French'],
        'fr' => ['Cinq niveaux avec boss de fin', 'Clavier, souris, écran tactile et manette', 'Allemand, anglais, français'],
    ],
    'level_word' => ['de' => 'Level', 'en' => 'Level', 'fr' => 'Niveau'],
    'max_hours' => 4,
    // Erst einschalten, wenn das Spiel selbst speichern und laden kann: Davon hängt ab, ob das Portal damit wirbt
    'saves' => false,
    // Was ein Speicherpunkt neben Level und Punkten enthalten darf: Feld => [kleinster, größter Wert]
    'save_state' => [
        'lives' => [1, 9],
        'energy' => [1, 100],
        'credits' => [0, 100000],
        'loadout' => ['twin' => [0, 2], 'side' => [0, 2], 'rear' => [0, 1], 'laser' => [0, 2], 'homing' => [0, 2], 'drone' => [0, 2], 'speed' => [0, 2]],
    ],
    // Exklusive Level: Kennung => Titel (Text oder je Sprache), Daten in exclusive/<Kennung>.json
    'exclusive' => [],
];
