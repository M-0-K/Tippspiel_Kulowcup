<?php

require_once __DIR__ . '/../default/layout.php';

nurMit(istAngemeldet());

zeigeSeite('Tunierbaum', __DIR__ . '/tippen_content.php', [
    '../../script/kulowcup.js',
    './tippen.js',
]);
