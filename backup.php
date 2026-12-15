<?php
require_once __DIR__ . '/auth.php';
header("Location: settings.php?tab=backup", true, 301);
exit;
