<?php
require __DIR__ . '/config.php';
require __DIR__ . '/layout.php';
require_once __DIR__ . '/handle.php';
start_session();

if (!empty($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $username = make_handle((string) ($_POST['username'] ?? ''));   // "margot Robbie" becomes "margotRobbie"
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['confirm'] ?? '');

        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = 'Username must be 3-30 letters, numbers or underscores.';
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if (strlen($password) > 72) {
            $errors[] = 'Password must be 72 characters or fewer.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (!$errors) {
            try {
                $pdo = db();

                // Every username belongs to one account only (capital letters don't count: Sam and sam are the same name).
                // The same email address can be used for more than one account.
                $taken = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
                $taken->execute([$username]);
                if ($taken->fetchColumn()) {
                    $errors[] = 'The handle @' . $username . ' is already taken. Please choose another.';
                    throw new RuntimeException('taken');
                }

                $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
                $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);

                session_regenerate_id(true);
                $_SESSION['user_id']  = (int) $pdo->lastInsertId();
                $_SESSION['username'] = $username;
                header('Location: index.html');
                exit;
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    $errors[] = 'That username is already taken. Please choose another.';
                } else {
                    error_log($ex->getMessage());
                    $errors[] = 'Something went wrong. Please try again.';
                }
            }
            // PDOException is itself a kind of RuntimeException, so this catch has to come second.
            catch (RuntimeException $ex) {
                // Already explained above (username or email taken).
            }
        }
    }
}

page_head('Sign up');
?>
<?php if ($errors): ?>
<ul class="errors">
<?php foreach ($errors as $err): ?>
    <li><?= e($err) ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>

<form class="auth" method="post" action="signup.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

    <label for="username">Username</label>
    <input id="username" name="username" type="text" value="<?= e($username) ?>" required maxlength="60" autocomplete="username" data-handle="handle-preview">
    <div id="handle-preview" role="status" style="margin-top: 6px; min-height: 1.3em; opacity: 0.85; font-size: 0.9em;"></div>

    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="254" autocomplete="email">

    <label for="password">Password</label>
    <input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password">

    <label for="confirm">Confirm password</label>
    <input id="confirm" name="confirm" type="password" required minlength="8" maxlength="72" autocomplete="new-password">

    <button type="submit">Sign up</button>
</form>

<p style="text-align: center;">Already have an account? <a href="login.php">Log in</a></p>
<script src="handle.js"></script>
<?php page_foot();
