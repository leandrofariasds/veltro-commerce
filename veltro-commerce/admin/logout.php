<?php

declare(strict_types=1);

session_start();

unset($_SESSION['admin_id'], $_SESSION['admin_nome'], $_SESSION['admin_email']);
session_regenerate_id(true);
header('Location: index.php', true, 303);
exit;
