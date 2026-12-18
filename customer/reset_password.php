
<?php

session_start();

require_once '../config/db.php';

// Get token from reset link
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

$message = '';
$message_type = '';
$validToken = false;
$resetRecord = null;

// Validate token format
if (preg_match('/^[a-f0-9]{64}$/', $token)) {

    $tokenHash = hash('sha256', $token);

    // Check token in database
    $stmt = $pdo->prepare(
        "SELECT id, email
         FROM password_resets
         WHERE token_hash = :token_hash
         AND expires_at > NOW()
         AND used_at IS NULL
         LIMIT 1"
    );

    $stmt->execute(['token_hash' => $tokenHash]);

    $resetRecord = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($resetRecord) {
        $validToken = true;
    }
}

// Process new password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$validToken) {

        $message = "This password reset link is invalid or has expired.";
        $message_type = "error";

    } else {

        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {

            $message = "Password must contain at least 8 characters.";
            $message_type = "error";

        } elseif ($password !== $confirmPassword) {

            $message = "Passwords do not match.";
            $message_type = "error";

        } else {

            try {

                // Hash the new password
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Update password only if the token is still unused and valid
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "SELECT id, email
                     FROM password_resets
                     WHERE token_hash = :token_hash
                     AND expires_at > NOW()
                     AND used_at IS NULL
                     LIMIT 1
                     FOR UPDATE"
                );

                $stmt->execute(['token_hash' => $tokenHash]);

                $resetRecord = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$resetRecord) {

                    $pdo->rollBack();

                    $validToken = false;
                    $message = "This password reset link is invalid or has expired.";
                    $message_type = "error";

                } else {

                    // Update customer password
                    $updatePassword = $pdo->prepare(
                        "UPDATE users
                         SET password = :password
                         WHERE email = :email"
                    );

                    $updatePassword->execute([
                        'password' => $hashedPassword,
                        'email' => $resetRecord['email']
                    ]);

                    if ($updatePassword->rowCount() !== 1) {

                        throw new Exception("Customer password could not be updated.");

                    }

                    // Mark token as used
                    $updateToken = $pdo->prepare(
                        "UPDATE password_resets
                         SET used_at = NOW()
                         WHERE id = :id"
                    );

                    $updateToken->execute([
                        'id' => $resetRecord['id']
                    ]);

                    $pdo->commit();

                    $validToken = false;

                    $message = "Your password has been reset successfully. You can now log in with your new password.";
                    $message_type = "success";
                }

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log("Password reset error: " . $e->getMessage());

                $message = "Something went wrong. Please try again.";
                $message_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reset Password - CozaStore</title>

    <link rel="stylesheet" href="../assests/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assests/fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="../assests/css/util.css">
    <link rel="stylesheet" href="../assests/css/main.css">
</head>

<body>

<section class="bg0 p-t-104 p-b-116">
    <div class="container">

        <div class="flex-w flex-tr">

            <div class="size-210 bor10 p-lr-70 p-t-55 p-b-70 respon1 m-lr-auto">

                <h4 class="mtext-105 cl2 txt-center p-b-30">
                    Reset Password
                </h4>

                <?php if ($message !== ''): ?>

                    <div class="alert <?php echo $message_type === 'success' ? 'alert-success' : 'alert-danger'; ?>">

                        <?php
                        echo htmlspecialchars(
                            $message,
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>

                    </div>

                <?php endif; ?>

                <?php if ($validToken): ?>

                    <form method="POST" action="reset_password.php">

                        <input type="hidden"
                               name="token"
                               value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="bor8 m-b-20">

                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="password"
                                   name="password"
                                   placeholder="New Password"
                                   minlength="8"
                                   required>

                        </div>

                        <div class="bor8 m-b-20">

                            <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                                   type="password"
                                   name="confirm_password"
                                   placeholder="Confirm New Password"
                                   minlength="8"
                                   required>

                        </div>

                        <button type="submit"
                                class="flex-c-m stext-101 cl0 size-121 bg3 bor1 hov-btn3 p-lr-15 trans-04 w-100">

                            Reset Password

                        </button>

                    </form>

                <?php elseif ($message_type !== 'success'): ?>

                    <p class="text-center">
                        This reset link is invalid or has expired.
                        Please request a new password reset link.
                    </p>

                    <div class="text-center m-t-20">
                        <a href="forgot_password.php">Request New Reset Link</a>
                    </div>

                <?php endif; ?>

                <?php if ($message_type === 'success'): ?>

                    <div class="text-center m-t-20">
                        <a href="login.php">Go to Login</a>
                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>
</section>

</body>
</html>
