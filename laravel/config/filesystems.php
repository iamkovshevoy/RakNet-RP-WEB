<?php

return [
    'default' => 'local',

    // The sites have no files for download, so the address /storage is off
    'disks' => [
        'local' => ['driver' => 'local', 'root' => storage_path('app/private'), 'serve' => false, 'throw' => true],
    ],
];
