
<?php

require '../_base.php';

require_login();

if (!is_member()) {
    http_response_code(403);
    exit('Access denied.');
}

// Order history cannot be reset by members.
temp(
    'info',
    'Order history cannot be reset.'
);

redirect('history.php');

