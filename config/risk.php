<?php
declare(strict_types=1);

/**
 * Risk model constants for the Phase 2 manual assessment engine.
 * Weights and classification bands live in exactly one place.
 */
return [
    'weights' => [
        'weather'   => 0.30,
        'health'    => 0.25,
        'political' => 0.25,
        'disaster'  => 0.20,
    ],
    'levels' => [
        ['key' => 'low',      'label' => 'Low',      'min' => 0,  'max' => 25],
        ['key' => 'moderate', 'label' => 'Moderate', 'min' => 26, 'max' => 50],
        ['key' => 'high',     'label' => 'High',     'min' => 51, 'max' => 75],
        ['key' => 'critical', 'label' => 'Critical', 'min' => 76, 'max' => 100],
    ],
];