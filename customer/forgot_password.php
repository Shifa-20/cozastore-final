<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
session_start();
require_once '../config/db.php';
require_once '../config/email_config.php';
require_once '../PHPMailer/Exception.php';
require_once '../PHPMailer/PHPMailer.php';
require_once '../PHPMailer/SMTP.php';
$message = '';
$message_type = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    //Validate email
    $email = filter_var(
        trim($_POST['email'] ?? ''),
        FILTER_VALIDATE_EMAIL
    );
    if (!$email || strlen($email) > 150){
        $message = "Please enter a valid email address.";
        $message_type = "error";
    }else{
        try{
            //Check whether customer exists
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            //Same message for existing and non-existing accounts
            $message ="If an account exists with this email, a password reset link will be sent.";
            $message_type ="success";
            if ($user){
                //Generate secure reandom token 
                $token = bin2hex(random_bytes(32));

                //Hash token before storing it 
                $tokenHash = hash('sha256', $token);

                //Set expiry to 30 minutes
                $expiresAt = date('Y-m-d h:i:s', time() + 1800);

                //Invalidate pervious unused tokens
                $update = $pdo->prepare(
                    "UPDATE password_resets
                    SET used_at = NOW()
                    WHERE email = :emil AND used_at IS NULL"   
                );
                $update->execute(['email' => $email]);

                //Save new reset token
                $insert = $pdo->prepare(
                    "INSERT INTO password_resets
                    (email, token_hash, expires_at)
                    VALUES (:email, :token_hash, :expires_at)"
                );
                $inser->execute([
                    'email' => $email,
                    'token_hash' => $tokenHash,
                    'expires_at' => $expiresAt 
                ]);
                //Create reset link
                $reserLink = 'https://cozastore.site.je/customer/reset_password.php?token='
                . urlencode($token);
                //Send password reset email
                try{
                    $mail = new PHPMailer(true);
                    $mail->Host = SMTP_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = SMTP_USERNAME;
                    $mail->Password = SMTP_PASSWORD;
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = SMTP_PORT;
                    $mail->setFrom(ADMIN_EMAIL, ADMIN_NAME);
                    $mail->addAddress($email);
                    $mail->isHTML(true);
                    $mail->Subject = 'CozaStore Password Reset';
                    $safeResetLink = htmlspecialchars(
                        $resetlink,
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    $mail->Body = <<<HTML
                    <div style="background:#f4f4f4;padding:30px;font-family:Arial, sans-serif;">
                        <div style="max-width:600px;margin:auto;background:#ffffff;border-radius:8px;overflow:hidden;">
                            <div style="background:#222222;padding:25px;text-align:center;">
                                <h1 style="color:#ffffff;margin:0;letter-spacing:3px;">COZASTORE</h1>
                                <p style="color:#cccccc;margin:8px 0 0;">FASHION • STYLE • COMFORT</p>
                            </div>
                            <div style="padding:35px 30px;">
                                <h2 style="color:#222222;">Reset Your Password</h2>

                                <p style="color:#555555;line-height:1.8;">
                                    We received a request to reset your CozaStore account password.
                                </p>
                                <p style="color:#555555;line-height:1.8;">
                                    Click the button below to create a new password.
                                </p>
                                <div style="text-align:center;margin:30px 0;">
                                    <a href="{$safeResetLink}"
                                    style="background:#222222;color:#ffffff;text-decoration:none;
                                    padding:14px 30px;display:inline-block;border-radius:4px;
                                    font-weight:bold;">
                                    RESET PASSWORD
                                </a>

                            </div>
                            <p style="color:#555555;line-height:1.8;">
                                This link expires in 30 minutes and can only be used once.

                            </p>
                            <p style="color:#555555;line-height:1.8;">
                                If you did not request this. you can ignore this email.

                            </p>
                            <p style="color:#555555;">
                                Regards,<br>
                                <strong>CozaStore Support Team</strong>

                            </p>

                        </div>
                        <div style="background:#222222;padding:20px;text-align:center;">
                            <p style="color:#ffffff;margin:0;">
                                Thank you for choosing CozaStore!

                            </p>

                        </div>

                    </div>

                </div>
                HTML;
                $mail->AltBody = "We received a request to reset your CozaStore password.
                Open this link to rest your password:
                {$resetlink}
                This link expires in 30 minutes and can only be used once.
                If you did not request this, ignore this email,";
                $mail->send();
               } catch (Exception $e){
                error_log(
                    "Password reset email error:" . $e->getMessage()
                );
               }
            }
        } catch (PDOException $e) {
            error_log(
                "Password reset error: " . $e->getMessage()
            );
            $message = "Something went wrong. Please try again later.";
            $message_type = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Forgot Password - CozaStore</title>
        <link rel="stylesheet" href="../vendor/bootstrap/css/bootstrap.min.css">
        <link rel="stylesheet" href="../fonts/font-awesome-4.7.0/css/font-awesome.min.css">
        <link rel="stylesheet" href="../css/util.css">
        <link rel="stylesheet" href="../css/main.css">
    </head>
    <body>
        <section class="bg0 p-t-104 p-b-116">
            <div class="container">
                <div class="flex-w flex-tr">
                    <div class="size-210 bor10 p-lr-70 p-t-55 p-b-70 respon1 m-lr-auto">
                        <h4 class="mtext-105 cl2 txt-center p-b-30">
                            Forgot Password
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
                    <form method="POST" action="forgot_password.php">
                    <div class="bor8 m-b-20">
                        <input class="stext-111 cl2 plh3 size-116 p-lr-20"
                              type="email"
                              name="email"
                              placeholder="Enter your registered email"
                              maxlength="150"
                              required>
        
                    </div>
                    <button type="submit"
                            class="flex-c-m stext-101 c10 size-121 bg3 bor1 hov-btn3 p-lr-15 trans-04 w-100"
                            style="color:#ffffff;">
                            
                        Send Reset Link
                    </button>
                    </form>
                    <div class="text-center m-t-20">
                        <a href="login.php">Back to Login</a>
                    </div>
            </div>
            </div>
                        </div>

        </section>
    </body>
</html>