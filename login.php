<?php
$pageTitle = 'Log In · Grand Palais';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';

$db = getDB();
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $db->prepare("SELECT id, email, password_hash, role, guest_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Login successful
            $_SESSION['user'] = [
                'id'       => $user['id'],
                'email'    => $user['email'],
                'role'     => $user['role'],
                'guest_id' => $user['guest_id']
            ];
            session_regenerate_id(true);

            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: /hotel/admin/index.php');
            } else {
                header('Location: /hotel/index.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="container-narrow">
    <div class="card">
        <h1 class="card-title" style="text-align:center;">Log In</h1>
        <?php if ($error): ?>
        <div class="flash flash-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/hotel/login.php">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($email) ?>">
            </div>
            <div class="form-group" style="margin-top:1rem;">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-gold btn-full" style="margin-top:1.5rem;">Log In</button>
            <p style="text-align:center; margin-top:1rem;">
                Don't have an account? <a href="/hotel/register.php">Register</a>
            </p>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>