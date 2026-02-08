<?php
// khalti_config.php

define('KHALTI_TEST_MODE', true);

define('KHALTI_BASE_URL', KHALTI_TEST_MODE
    ? 'https://dev.khalti.com/api/v2'
    : 'https://khalti.com/api/v2'
);

// put your secret key here
define('KHALTI_SECRET_KEY', '<YOUR_KHALTI_SECRET_KEY>');

// Your website url
define('KHALTI_WEBSITE_URL', 'http://localhost/futsal-booking/');

// Return URL must be reachable in browser (GET callback)
define('KHALTI_RETURN_URL', 'http://localhost/futsal-booking/khalti_return.php');
