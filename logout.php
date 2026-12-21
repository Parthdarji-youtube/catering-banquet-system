<?php
require 'includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_regenerate_id(true);
    back('login.php', 'You have been logged out.');
}
redirect('index.php');
