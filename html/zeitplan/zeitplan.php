<?php

require_once __DIR__ . '/../default/layout.php';

zeigeSeite('Zeitplan', __DIR__ . '/zeitplan_content.php', [
    '../../script/kulowcup.js',
    './zeitplan.js',
]);
