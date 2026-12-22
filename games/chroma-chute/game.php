<?php
// Texts given as ['de' => …, 'en' => …, 'fr' => …] appear in the visitor's language
return [
    'title' => 'Chroma Chute',
    'prefix' => 'cc', // prefix of the function names in validate.php
    'lang_key' => 'chromachute.lang', // where the game stores its language; the portal sets it when the language is switched
    'order' => 2,
    // Who sees the game when the portal first finds it: 'admin' (only admins, the default), 'test' (also test
    // players) or 'public' (everyone). After that the admin area decides (Verwaltung → Spiele).
    'release' => 'public',
    'genre' => ['de' => 'Puzzle', 'en' => 'Puzzle', 'fr' => 'Réflexion'],
    'tagline' => [
        'de' => 'Kristalle fangen, Linien verschmelzen.',
        'en' => 'Catch crystals, fuse lines.',
        'fr' => 'Attrape les cristaux, fusionne les lignes.',
    ],
    'description' => [
        'de' => 'Kristalle gleiten auf fünf Bahnen herab. Fang sie, lass sie in den Reaktor fallen und verschmelze drei gleiche zu einer Linie. Rutscht danach die nächste zusammen, läuft die Kettenreaktion.',
        'en' => 'Crystals glide down five lanes. Catch them, drop them into the reactor and fuse three of a kind into a line. If the next one slides together afterwards, the chain reaction is on.',
        'fr' => 'Des cristaux glissent sur cinq voies. Attrape-les, lâche-les dans le réacteur et fusionne trois identiques en une ligne. Si la suivante se forme à son tour, la réaction en chaîne est lancée.',
    ],
    'facts' => [
        'de' => ['20 Stufen in fünf Sektoren', 'Tastatur, Maus, Touch und Controller', 'Deutsch, Englisch, Französisch'],
        'en' => ['20 stages in five sectors', 'Keyboard, mouse, touch and controller', 'German, English, French'],
        'fr' => ['20 niveaux dans cinq secteurs', 'Clavier, souris, écran tactile et manette', 'Allemand, anglais, français'],
    ],
    'level_word' => ['de' => 'Stufe', 'en' => 'Stage', 'fr' => 'Niveau'],
    'max_hours' => 6,
    // Only enable once the game itself can save and load: this decides whether the portal advertises it
    'saves' => false,
    // Only enable once the game offers the level choice to logged-in players: this decides whether the portal advertises it
    'level_choice' => true,
    // What a save point may contain besides stage and points: field => [min, max]
    'save_state' => ['lives' => [1, 5]],
    // Exclusive levels: id => title (one text or per language), data in exclusive/<id>.json
    'exclusive' => [],
];
