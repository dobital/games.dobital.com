<?php
// Texte mit ['de' => …, 'en' => …, 'fr' => …] erscheinen in der Sprache des Besuchers
return [
    'title' => 'Chroma Chute',
    'prefix' => 'cc', // Anfang der Funktionsnamen in validate.php
    'lang_key' => 'chromachute.lang', // dort merkt sich das Spiel seine Sprache; das Portal setzt sie beim Sprachwechsel
    'order' => 2,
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
    // Erst einschalten, wenn das Spiel selbst speichern und laden kann: Davon hängt ab, ob das Portal damit wirbt
    'saves' => false,
    // Was ein Speicherpunkt neben Stufe und Punkten enthalten darf: Feld => [kleinster, größter Wert]
    'save_state' => ['lives' => [1, 5]],
    // Exklusive Level: Kennung => Titel (Text oder je Sprache), Daten in exclusive/<Kennung>.json
    'exclusive' => [],
];
