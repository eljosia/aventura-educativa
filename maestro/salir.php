<?php
require __DIR__ . '/../lib.php';
unset($_SESSION['mid']);
redirect('login.php');
