<?php

declare(strict_types=1);

session_start();

unset(
    $_SESSION['cliente_id'],
    $_SESSION['cliente_nome'],
    $_SESSION['cliente_email']
);

session_regenerate_id(true);
header('Location: login.php', true, 303);
exit;
