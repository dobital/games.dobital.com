<?php
// Winziges Spiel nur für die Tests: drei Level, 100 Punkte je Treffer
return [
    'title' => 'Testspiel',
    'prefix' => 'ts',
    'genre' => 'Test',
    'tagline' => 'Nur für Tests.',
    'description' => 'Nur für Tests.',
    'facts' => [],
    'saves' => true,
    'save_state' => ['lives' => [1, 5], 'loadout' => ['laser' => [0, 2]]],
    'exclusive' => ['bonus' => 'Bonuslevel'],
];
