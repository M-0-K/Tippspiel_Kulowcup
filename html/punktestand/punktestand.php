<?php

require_once __DIR__ . '/../default/layout.php';

zeigeSeite('Punktestand', __DIR__ . '/punktestand_content.php', [
    '../../script/kulowcup.js',
    './punktestand.js',
]);
