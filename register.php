<?php
$pageTitle = 'Create an Account · Grand Palais';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';

$db = getDB();
$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name'  => trim($_POST['last_name'] ?? ''),
        'email'      => trim($_POST['email'] ?? ''),
        'phone'      => trim($_POST['phone'] ?? ''),
        'id_number'  => trim($_POST['id_number'] ?? ''),
        'password'   => $_POST['password'] ?? '',
        'confirm'    => $_POST['confirm'] ?? '',
    ];

    // Validation
    if (empty($formData['first_name'])) $errors[] = 'First name is required.';
    if (empty($formData['last_name']))  $errors[] = 'Last name is required.';
    if (empty($formData['email']))      $errors[] = 'Email is required.';
    elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
    if (empty($formData['password']))   $errors[] = 'Password is required.';
    elseif (strlen($formData['password']) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($formData['password'] !== $formData['confirm']) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Check if email already used in users table
            $checkUser = $db->prepare("SELECT id FROM users WHERE email = ?");
            $checkUser->execute([$formData['email']]);
            if ($checkUser->fetch()) {
                throw new Exception('Email already registered. Please log in.');
            }

            // Create or fetch guest record
            $guestStmt = $db->prepare("SELECT id FROM guests WHERE email = ?");
            $guestStmt->execute([$formData['email']]);
            $guest = $guestStmt->fetch();

            if ($guest) {
                $guestId = $guest['id'];
                // Update existing guest info
                $updGuest = $db->prepare("UPDATE guests SET first_name=?, last_name=?, phone=?, id_number=? WHERE id=?");
                $updGuest->execute([$formData['first_name'], $formData['last_name'], $formData['phone'], $formData['id_number'], $guestId]);
            } else {
                $insGuest = $db->prepare("INSERT INTO guests (first_name, last_name, email, phone, id_number) VALUES (?,?,?,?,?)");
                $insGuest->execute([$formData['first_name'], $formData['last_name'], $formData['email'], $formData['phone'], $formData['id_number']]);
                $guestId = $db->lastInsertId();
            }

            // Create user account
            $hash = password_hash($formData['password'], PASSWORD_DEFAULT);
            $insUser = $db->prepare("INSERT INTO users (email, password_hash, role, guest_id) VALUES (?, ?, 'guest', ?)");
            $insUser->execute([$formData['email'], $hash, $guestId]);

            $db->commit();

            setFlash('success', 'Registration successful! Please log in.');
            header('Location: /hotel/login.php');
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

require_once __DIR__ . '/header.php';
?>

<div class="container-narrow">
    <div class="card">
        <h1 class="card-title" style="text-align:center;">Create Account</h1>
        <?php if ($errors): ?>
        <div class="flash flash-error"><?= implode('<br>', array_map('htmlspecialchars', $errors)) ?></div>
        <?php endif; ?>

        <form method="POST" action="/hotel/register.php">
            <div class="form-row">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required value="<?= htmlspecialchars($formData['first_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text" name="last_name" required value="<?= htmlspecialchars($formData['last_name'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group" style="margin-top:1rem;">
                <label>Email Address *</label>
                <input type="email" name="email" required value="<?= htmlspecialchars($formData['email'] ?? '') ?>">
            </div>
            <div class="form-row" style="margin-top:1rem;">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($formData['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>ID / Passport</label>
                    <input type="text" name="id_number" value="<?= htmlspecialchars($formData['id_number'] ?? '') ?>">
                </div>
            </div>
            <div class="form-row" style="margin-top:1rem;">
                <div class="form-group">
                    <label>Password * (min 6 characters)</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm" required>
                </div>
            </div>
            <button type="submit" class="btn btn-gold btn-full" style="margin-top:1.5rem;">Register</button>
            <p style="text-align:center; margin-top:1rem;">
                Already have an account? <a href="/hotel/login.php">Log in</a>
            </p>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>