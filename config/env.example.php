<?php
/**
 * CarePulse OS — Environment Configuration Template
 * Copy this file to config/env.php and fill in your environment credentials.
 * Never commit config/env.php to version control.
 */
return [
    'app_env' => 'local', // 'local' or 'production'
    'timezone' => 'Asia/Kolkata',
    'db' => [
        'local' => [
            'host' => 'localhost',
            'user' => 'root',
            'password' => '',
            'name' => 'hospital_db',
            'port' => 3306,
        ],
        'production' => [
            'host' => 'YOUR_DB_HOST',
            'user' => 'YOUR_DB_USER',
            'password' => 'YOUR_DB_PASSWORD',
            'name' => 'YOUR_DB_NAME',
            'port' => 3306,
        ],
    ],
    // Optional default College Mode PIN used ONLY during initial migration seeding when no hash exists
    'default_college_pin' => '9009',
];
