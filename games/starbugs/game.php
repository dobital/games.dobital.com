<?php
// Texts given as ['de' => …, 'en' => …, 'fr' => …] appear in the visitor's language
return [
    'title' => 'Starbugs',
    'prefix' => 'sb', // prefix of the function names in validate.php
    'lang_key' => 'starbugs.lang', // where the game stores its language; the portal sets it when the language is switched
    'order' => 1,
    // Who sees the game when the portal first finds it: 'admin' (only admins, the default), 'test' (also test
    // players) or 'public' (everyone). After that the admin area decides (Verwaltung → Spiele).
    'release' => 'public',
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
    // Only enable once the game itself can save and load: this decides whether the portal advertises it
    'saves' => false,
    // Only enable once the game offers the level choice to logged-in players: this decides whether the portal advertises it
    'level_choice' => true,
    // What a save point may contain besides level and points: field => [min, max]
    'save_state' => [
        'lives' => [1, 9],
        'energy' => [1, 100],
        'credits' => [0, 100000],
        'loadout' => ['twin' => [0, 2], 'side' => [0, 2], 'rear' => [0, 1], 'laser' => [0, 2], 'homing' => [0, 2], 'drone' => [0, 2], 'speed' => [0, 2]],
    ],
    // Exclusive levels: id => title (one text or per language), data in exclusive/<id>.json
    'exclusive' => [],
];
