<?php

require_once __DIR__ . '/../default/layout.php';

zeigeSeite('Statistiken', __DIR__ . '/statistik_content.php', [
    '../../script/jquery-3.6.0.min.js',
    'https://cdn.jsdelivr.net/npm/chart.js',
    './statistik.js',
]);
