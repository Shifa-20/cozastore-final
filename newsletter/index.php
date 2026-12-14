
<?php
?>
<!DOCTYPE html>
<html>
<head>
    <title>Newsletter Subscription</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        <h2>Subscribe to Our Newsletter</h2>
        <p>Get the latest updates directly in your inbox.</p>

        <form action="subscribe.php" method="POST">
            <input type="text" name="name" placeholder="Enter your name" required>

            <input type="email" name="email" placeholder="Enter your email" required>

            <button type="submit">Subscribe</button>
        </form>
    </div>

</body>
</html>

