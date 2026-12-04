<?php

require_once './echo.php';

// démarrage de la session
session_start();

sessionExit(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../index.php');
