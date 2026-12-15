<?php
require_once __DIR__ . '/auth.php';
header("Location: settings.php?tab=billing", true, 301);
exit;
