<?php

require_once __DIR__ . '/../default/layout.php';

nurMit(istAdmin());

zeigeSeite('Admin', __DIR__ . '/adminuebersicht_content.php', [
    '../../script/kulowcup.js',
    './adminuebersicht.js',
    './turnieruebersicht.js',
], ['turnierId' => gewaehltesTurnier()]);
