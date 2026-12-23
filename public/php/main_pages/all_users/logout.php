<?php
require_once __DIR__ . '/../../../../database/config.php';

session_destroy();

header('Location: login.php');

?>