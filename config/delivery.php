<?php

return [
    'live' => env('CHELL_META_LIVE', false) === true,
    'version' => env('CHELL_GRAPH_VERSION', 'v25.0'),
    'draft_brand' => (int) env('CHELL_DRAFT_BRAND', 0),
    'draft_network' => env('CHELL_DRAFT_NETWORK', 'Instagram'),
];
