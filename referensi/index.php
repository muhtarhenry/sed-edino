<?php
require __DIR__ . '/lib.php';
header('Location: ' . (current_user() ? 'susun.php' : 'login.php'));
