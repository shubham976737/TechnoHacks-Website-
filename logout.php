<?php
require_once __DIR__ . '/config/app.php';
logout_user(true);
set_flash('info', 'You have been logged out securely.');
redirect('login.php');
