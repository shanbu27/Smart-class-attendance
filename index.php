<?php
require_once __DIR__ . '/includes/auth.php';

$user = currentUser();
if ($user) {
    redirect(roleHome($user['role']));
}
redirect('login.php');
