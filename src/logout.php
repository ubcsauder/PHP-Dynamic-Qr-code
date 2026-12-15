<?php
require_once './config/config.php';
session_start();
require_once BASE_PATH . '/includes/auth_validate.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Allow: POST');
	http_response_code(405);
	exit('Use POST to log out.');
}
session_destroy();


if(isset($_COOKIE['series_id']) && isset($_COOKIE['remember_token'])){
	clearAuthCookie();
}
header('Location:index.php');
exit;

 ?>
