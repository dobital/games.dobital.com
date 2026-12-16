<?php
return [
    'title' => 'Starbugs',
    'prefix' => 'sb', // Anfang der Funktionsnamen in validate.php
    'order' => 1,
    'genre' => 'Shooter',
    'tagline' => 'Kammerjäger im Weltall.',
    'description' => 'Mücken, Maden, Kakerlaken: Das All hat Ungeziefer. Sammle Credits, rüste dein Schiff in Ricks Werkstatt auf und räum fünf Level leer, vom Schwarm bis zum Insektenhotel. Am Ende jedes Levels wartet etwas Großes.',
    'facts' => ['Fünf Level mit Endgegnern', 'Tastatur, Maus, Touch und Controller', 'Deutsch, Englisch, Französisch'],
    'level_word' => 'Level',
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
    // Exklusive Level: Kennung => Titel, Daten in exclusive/<Kennung>.json
    'exclusive' => [],
];
