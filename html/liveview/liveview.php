<?php

require_once __DIR__ . '/../default/layout.php';

zeigeSeite('Liveansicht', __DIR__ . '/liveview_content.php', [
    '../../script/kulowcup.js',
    './liveview.js',
]);
