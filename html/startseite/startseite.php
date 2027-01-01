<?php

require_once __DIR__ . '/../default/layout.php';

if (istAngemeldet()) {
    weiterleiten('../spieluebersicht/spieluebersicht.php');
}

zeigeSeite('Startseite', __DIR__ . '/startseite_content.php');
