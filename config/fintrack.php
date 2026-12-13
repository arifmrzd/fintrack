<?php

return [
    // Set FINTRACK_REGISTRATION=false on a personal server so nobody else can sign up.
    'registration' => (bool) env('FINTRACK_REGISTRATION', true),
];
