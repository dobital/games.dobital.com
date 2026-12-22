<?php
// Tiny game for the tests only: three levels, 100 points per hit
return [
    'title' => 'Testspiel',
    'release' => 'public',
    'prefix' => 'ts',
    'genre' => 'Test',
    'tagline' => 'Nur für Tests.',
    'description' => 'Nur für Tests.',
    'facts' => [],
    'saves' => true,
    'level_choice' => true,
    'save_state' => ['lives' => [1, 5], 'loadout' => ['laser' => [0, 2]]],
    'exclusive' => ['bonus' => 'Bonuslevel'],
];
