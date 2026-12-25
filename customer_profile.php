<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

$errors = [];
$name = $user->getName();
$phone = $user->getPhoneNumber();
$address = $user->getDeliveryAddress();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = str_replace(' ', '', $_POST['phone'] ?? ''); // saved without spaces
    $address = trim($_POST['address'] ?? '');

    $errors = Customer::checkContact($phone, $address);
    if ($name === '' || mb_strlen($name) > 32) { $errors[] = 'Enter your name (up to 32 characters).'; }

    if (!$errors) {
        // The phone goes first, since it is the only one that can be refused. Then nothing is half saved.
        if ($user->updateContact($phone, $address)) {
            $user->updateProfile($name);
            $_SESSION['message'] = 'Your profile was saved.';
            redirect('customer_profile.php');
        }
        $errors[] = 'This phone number is used by another account.';
    }
}

// The message is shown once, then removed from the session.
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$title = 'Profile';
$page = 'customer_profile.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <h1>Profile</h1>

    <?php if ($message !== ''): ?>
        <p class="success" role="status"><?= e($message) ?></p>
    <?php endif; ?>
    <?php foreach ($errors as $error): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endforeach; ?>

    <form class="card register-card" method="post">
        <div class="form-row">
            <div>
                <label for="name">Full name</label>
                <input id="name" name="name" value="<?= e($name) ?>" maxlength="32" autocomplete="name" required>
            </div>
            <div>
                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" value="<?= e($phone) ?>" autocomplete="tel" required>
            </div>
        </div>

        <label for="address">Delivery address</label>
        <input id="address" name="address" value="<?= e($address) ?>" maxlength="256" autocomplete="street-address" required>

        <!-- A disabled input is only shown, and is not sent with the form -->
        <label for="email">Email (cannot be changed)</label>
        <input id="email" type="email" value="<?= e($user->getEmail()) ?>" disabled>

        <button class="btn btn-main" type="submit">Save Changes</button>
    </form>
</main>
<?php require 'includes/footer.php'; ?>
