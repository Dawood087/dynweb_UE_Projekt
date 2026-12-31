<?php
// Das Kontaktformular wird von Craft verarbeitet.
require_once dirname(__DIR__) . '/modules/ContactController.php';

return [
    'controllerMap' => [
        'kontakt' => \modules\ContactController::class,
    ],
];
