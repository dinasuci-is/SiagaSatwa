<?php
require_once '../includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}
csrf_verify();
security_log('logout');
destroy_auth_session();
header('Location: ../index.php');
exit;
