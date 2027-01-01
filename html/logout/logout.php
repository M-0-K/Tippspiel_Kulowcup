<?php

require_once __DIR__ . '/../../script/bootstrap.php';

$_SESSION = [];
session_destroy();
weiterleiten('../login/login.php');
