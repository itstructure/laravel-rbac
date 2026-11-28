<?php

return [
    'layout' => '', // You must set it. Example: 'layout' => 'adminlte::page'
    'userModelClass' => App\Models\User::class, // You can change it
    'adminUserId' => null, // You must set it. This is the initial user id, which must be an administrator, at least at the first stage.
    'routesMainPermission' => Itstructure\LaRbac\Models\Permission::ADMINISTRATE_PERMISSION,  // You can change it
    'routesAuthMiddlewares' => ['auth'],  // You can change it
    'memberNameAttributeKey' => 'name', // You can change it. It can be a user attribute name or a callback, but a callback breaks "php artisan config:cache"
    'rowsPerPage' => 10,
];
