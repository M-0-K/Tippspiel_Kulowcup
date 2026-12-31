<?php

require_once __DIR__ . '/../default/layout.php';

zeigeSeite('Ranking', __DIR__ . '/ranking_content.php', [
    '../../script/kulowcup.js',
    './ranking.js',
]);
