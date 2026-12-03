<?php

// Shorthand put
cache('users.all', 300, ['John', 'Jane']);

// Shorthand get
$users = cache('users.all');

$config = ['app_name' => 'My App'];

// Long form
cache()->put('config.app', $config, 600);
$config = cache()->get('config.app');

// Check / remove
if (cache()->has('users.all')) {
    cache()->forget('users.all');
}

// Clear everything
cache()->flush();