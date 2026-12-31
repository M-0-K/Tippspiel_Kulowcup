<?php

require_once __DIR__ . '/../default/layout.php';

zeigeSeite('Spielübersicht', __DIR__ . '/spieluebersicht_content.php', [
    '../../script/kulowcup.js',
    './spieluebersicht.js',
], ['turnierId' => gewaehltesTurnier()]);
