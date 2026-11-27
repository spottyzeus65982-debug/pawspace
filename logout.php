<?php
/** Log out and go back to the login page. */
require_once __DIR__ . '/includes/core/auth.php';
logout_user();
redirect_to('login.php');
