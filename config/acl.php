<?php

return [
    [
        'key' => 'automatio',
        'name' => 'automatio::app.acl.ask',
        'route' => 'admin.automatio.ask',
        'sort' => 8,
    ], [
        'key' => 'settings.other_settings.automatio',
        'name' => 'automatio::app.acl.settings',
        'route' => ['admin.settings.automatio.index', 'admin.settings.automatio.store', 'admin.settings.automatio.destroy'],
        'sort' => 2,
    ],
];
