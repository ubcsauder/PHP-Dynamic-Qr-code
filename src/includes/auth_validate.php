<?php

//If User is logged in the session['user_logged_in'] will be set to true

//if user is Not Logged in, redirect to login.php page.
if (!isAuthenticated()) {
	header('Location:login.php');
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validCsrfToken($_POST['csrf_token'] ?? null)) {
	http_response_code(403);
	exit('Invalid CSRF token. Reload the page and try again.');
}