<?php

$pack = (string) env('LAB_DEFECT_PACK', 'reference');
$pack = preg_match('/^[a-z0-9_-]+$/', $pack) ? $pack : 'reference';
$privatePack = base_path("instructor-private/defect-packs/{$pack}.php");

return [
    'pack' => $pack,
    'defects' => $pack !== 'reference' && is_file($privatePack)
        ? require $privatePack
        : [],
];
