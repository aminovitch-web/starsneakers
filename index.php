<?php

$routeParameters = $_GET;
$routeParameters['page'] ??= 'home';
header('Location: public/index.php?' . http_build_query($routeParameters), true, 302);
exit;
