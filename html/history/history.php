<?php

require_once __DIR__ . '/../default/layout.php';

zeigeSeite('Geschichte', __DIR__ . '/history-content.php', [
    '../../script/kulowcup.js',
    './history.js',
]);
