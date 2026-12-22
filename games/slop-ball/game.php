<?php
// Texts given as ['de' => …, 'en' => …, 'fr' => …] appear in the visitor's language
return [
    'title' => 'Slop-Ball',
    'prefix' => 'sp', // prefix of the function names in validate.php
    'lang_key' => 'slopball.lang', // where the game stores its language; the portal sets it when the language is switched
    'order' => 3,
    // Who sees the game when the portal first finds it: 'admin' (only admins, the default), 'test' (also test
    // players) or 'public' (everyone). After that the admin area decides (Verwaltung → Spiele).
    'release' => 'test',
    'genre' => ['de' => 'Flipper', 'en' => 'Pinball', 'fr' => 'Flipper'],
    'tagline' => [
        'de' => 'Drei Tische. Käfer, Kristalle und ein schwarzes Loch.',
        'en' => 'Three tables. Bugs, crystals and a black hole.',
        'fr' => 'Trois tables. Des insectes, des cristaux et un trou noir.',
    ],
    'description' => [
        'de' => 'Flippern auf drei Tischen: Auf dem Käfer-Tisch jagst du Maden, Mücken und am Ende die Käferkönigin, auf dem Kristall-Tisch bringst du sechs Kristalle zum Leuchten. Im Weltraum hängen die Flipper frei am Rand, und darunter zieht ein schwarzes Loch die Planeten an – schieß sie wieder hoch, bevor es sie verschluckt.',
        'en' => 'Pinball on three tables: on the bug table you hunt maggots, mosquitoes and finally the bug queen, on the crystal table you make six crystals glow. In space the flippers hang freely at the edges, and below them a black hole pulls in the planets – shoot them back up before it swallows them.',
        'fr' => 'Du flipper sur trois tables : sur la table des insectes, tu chasses asticots, moustiques et pour finir la reine, sur la table des cristaux, tu fais briller six cristaux. Dans l’espace, les flippers flottent sur les bords et, en dessous, un trou noir attire les planètes – renvoie-les vers le haut avant qu’il ne les avale.',
    ],
    'facts' => [
        'de' => ['9 Level auf drei Tischen', 'Tastatur, Maus, Touch und Controller', 'Deutsch, Englisch, Französisch'],
        'en' => ['9 levels on three tables', 'Keyboard, mouse, touch and controller', 'German, English, French'],
        'fr' => ['9 niveaux sur trois tables', 'Clavier, souris, écran tactile et manette', 'Allemand, anglais, français'],
    ],
    'level_word' => ['de' => 'Level', 'en' => 'Level', 'fr' => 'Niveau'],
    'max_hours' => 6,
    // Only enable once the game itself can save and load: this decides whether the portal advertises it
    'saves' => false,
    // Only enable once the game offers the level choice to logged-in players: this decides whether the portal advertises it
    'level_choice' => true,
    // What a save point may contain besides level and points: field => [min, max]
    'save_state' => ['balls' => [1, 5]],
    // Exclusive levels: id => title (one text or per language), data in exclusive/<id>.json
    'exclusive' => [],
];
