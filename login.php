<?php
require_once 'db.php';
require_once 'auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $errors[] = 'Please enter your username and password.';
    } else {
        $conn = db_connect();
        $stmt = $conn->prepare('SELECT id, password_hash, display_name FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows === 1) {
            $stmt->bind_result($id, $hash, $display_name);
            $stmt->fetch();
            
            if (password_verify($password, $hash)) {
                // login
                session_regenerate_id(true);
                $_SESSION['user_id'] = $id;
                $_SESSION['username'] = $username;
                $_SESSION['display_name'] = $display_name;
                header('Location: dashboard.php');
                exit;
            } else {
                $errors[] = 'Invalid username or password.';
            }
        } else {
            $errors[] = 'Invalid username or password.';
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Login - CCDI Visitor Log</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">

            <div class="bg-white shadow-sm rounded p-4">

                <h3 class="text-center mb-4">User Login</h3>

                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?php foreach($errors as $e) echo htmlspecialchars($e) . '<br>'; ?>
                    </div>
                <?php endif; ?>

                <form method="post">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" required autofocus>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="d-flex justify-content-between">
                        <button type="submit" class="btn btn-primary px-4">Login</button>
                        <button type="reset" class="btn btn-outline-secondary px-4">Reset</button>
                    </div>

                </form>

            </div>

            <p class="text-muted text-center mt-3 small">
                Default admin:
                <strong>admin</strong> /
                <strong>123456</strong>
            </p>

        </div>
    </div>
</div>

</body>
</html>
