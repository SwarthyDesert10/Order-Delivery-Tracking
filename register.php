<?php
require 'includes/start.php';

$errors = [];
$name = $phone = $email = $address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = str_replace(' ', '', $_POST['phone'] ?? ''); // saved without spaces
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';

    // The longest lengths are the sizes of the columns in the Customer table.
    if ($name === '' || mb_strlen($name) > 32) {
        $errors[] = 'Enter your name (up to 32 characters).';
    }
    if (!preg_match('/^07[789][0-9]{7}$/D', $phone)) {
        $errors[] = 'Enter a Jordanian mobile number, such as 079 123 4567.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 64) {
        $errors[] = 'Enter a valid email (up to 64 characters).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'The password must be at least 8 characters.';
    }
    if ($address === '' || mb_strlen($address) > 256) {
        $errors[] = 'Enter your delivery address (up to 256 characters).';
    }

    if (!$errors) {
        $customer = new Customer($pdo);

        if ($customer->register($name, $phone, $email, $password, $address)) {
            $customer->logIn($email, $password);
            redirect($customer->getHomePage());
        }
        $errors[] = 'This email or phone number already has an account.';
    }
}

$title = 'Create Account';
require 'includes/header.php';
?>
<main class="center">
    <form class="card register-card" method="post">
        <h1>Create Account</h1>

        <?php foreach ($errors as $error): ?>
            <p class="error" role="alert"><?= e($error) ?></p>
        <?php endforeach; ?>

        <div class="form-row">
            <div>
                <label for="name">Full name</label>
                <input id="name" name="name" value="<?= e($name) ?>"
                       placeholder="Your name" maxlength="32" autocomplete="name" required>
            </div>
            <div>
                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" value="<?= e($phone) ?>"
                       placeholder="07X XXX XXXX" autocomplete="tel" required>
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= e($email) ?>"
                       placeholder="you@email.com" maxlength="64" autocomplete="email" required>
            </div>
            <div>
                <label for="password">Password</label>
                <input id="password" name="password" type="password"
                       placeholder="At least 8 characters" minlength="8" autocomplete="new-password" required>
            </div>
        </div>

        <label for="address">Delivery address</label>
        <input id="address" name="address" value="<?= e($address) ?>"
               placeholder="Street, building, city" maxlength="256" autocomplete="street-address" required>

        <button class="btn btn-main" type="submit">Register</button>
        <a class="center-link" href="login.php">Already have an account? Log In</a>
    </form>
</main>
<?php require 'includes/footer.php'; ?>