<?php
return [
    'title' => 'Chroma Chute',
    'prefix' => 'cc', // Anfang der Funktionsnamen in validate.php
    'order' => 2,
    'genre' => 'Puzzle',
    'tagline' => 'Kristalle fangen, Linien verschmelzen.',
    'description' => 'Kristalle gleiten auf fünf Bahnen herab. Fang sie, lass sie in den Reaktor fallen und verschmelze drei gleiche zu einer Linie. Rutscht danach die nächste zusammen, läuft die Kettenreaktion.',
    'facts' => ['20 Stufen in fünf Sektoren', 'Tastatur, Maus, Touch und Controller', 'Deutsch, Englisch, Französisch'],
    'level_word' => 'Stufe',
    'max_hours' => 6,
    // Erst einschalten, wenn das Spiel selbst speichern und laden kann: Davon hängt ab, ob das Portal damit wirbt
    'saves' => false,
    // Was ein Speicherpunkt neben Stufe und Punkten enthalten darf: Feld => [kleinster, größter Wert]
    'save_state' => ['lives' => [1, 5]],
    // Exklusive Level: Kennung => Titel, Daten in exclusive/<Kennung>.json
    'exclusive' => [],
];
