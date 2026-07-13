<?php
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'coachingcenter');
define('DB_USER', getenv('DB_USER') ?: 'your_db_user');
define('DB_PASS', getenv('DB_PASS') ?: 'your_db_password');
define('SITE_URL', '/tools/coaching-center');
define('SITE_NAME', 'Coaching Center Management');
define('TIMEZONE', 'Asia/Dhaka');

date_default_timezone_set(TIMEZONE);
