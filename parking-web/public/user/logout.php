<?php
require_once __DIR__ . '/../../app/user_auth.php';

user_logout();

header('Location: ../index.php');
exit;
