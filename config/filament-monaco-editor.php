<?php

// config for TimoDeWinter/FilamentMonacoEditor
return [
    'table' => 'editor_codes',

    /*
     * Where Blade stored in the database (editor codes, custom templates) is
     * written before it is rendered. Null uses a "blade-templates" directory
     * inside the compiled view directory, which keeps it out of git and lets
     * `php artisan view:clear` clear it along with the compiled views.
     */
    'blade_templates_path' => null,
];
