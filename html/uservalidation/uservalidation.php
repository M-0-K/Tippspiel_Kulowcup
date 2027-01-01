<?php

require_once __DIR__ . '/../default/layout.php';

nurMit(istBarkeeper());

zeigeSeite('Freischaltung', __DIR__ . '/uservalidation_content.php', [
    '../../script/kulowcup.js',
    './uservalidation.js',
]);
