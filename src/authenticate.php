<?php


require_once 'config/config.php';
session_start(['cookie_samesite' => 'Lax', 'cookie_httponly' => true, 'use_strict_mode' => true]);

if ($_SERVER['REQUEST_METHOD'] === 'POST')
{
	if (!validCsrfToken($_POST['csrf_token'] ?? null)) {
		http_response_code(403);
		exit('Invalid CSRF token. Reload the login page and try again.');
	}
	$username = filter_input(INPUT_POST, 'username');
	$password = filter_input(INPUT_POST, 'password');
	$remember = filter_input(INPUT_POST, 'remember');

	// Get DB instance.
	$db = getDbInstance();

	$db->where('username', $username);
	$row = $db->getOne('users');

	if ($db->count >= 1)
    {
		$db_password = $row['password'];
		$user_id = $row['id'];

		if (is_string($password) && password_verify($password, $db_password))
        {
			if (!session_regenerate_id(true)) {
				http_response_code(500);
				exit('Unable to start an authenticated session.');
			}
			unset($_SESSION['csrf_token']);
			$_SESSION['user_logged_in'] = TRUE;
			$_SESSION['type'] = $row['type'];
            $_SESSION['user_id'] = $row['id'];

			if ($remember)
            {
				$series_id = randomString(16);
				$remember_token = getSecureRandomToken(20);
				$encryted_remember_token = password_hash($remember_token,PASSWORD_DEFAULT);

				$expiry_time = date('Y-m-d H:i:s', strtotime(' + 30 days'));
				$expires = strtotime($expiry_time);

				setcookie('series_id', $series_id, $expires, '/');
				setcookie('remember_token', $remember_token, $expires, '/');

				$db = getDbInstance();
				$db->where ('id',$user_id);

				$update_remember = array(
					'series_id'=> $series_id,
					'remember_token' => $encryted_remember_token,
					'expires' =>$expiry_time
				);
				$db->update('users', $update_remember);
			}
			// Authentication successfull redirect user
			header('Location: index.php');
		}
        else
        {
			$_SESSION['login_failure'] = 'Invalid username or password';
			header('Location: login.php');
		}
		exit;
	}
    else
    {
		$_SESSION['login_failure'] = 'Invalid username or password';
		header('Location: login.php');
		exit;
	}
}
else
{
	die('Method Not allowed');
}
