<?php
require 'includes/start.php';

$user = new Admin($pdo);
requireLogin($user);

$search = trim($_GET['search'] ?? '');
$reviews = $user->viewReviews($search);

$title = 'Reviews';
$page = 'admin_reviews.php';
require 'includes/admin_header.php';
?>
<main class="content">
    <h1><?= $search === '' ? 'Reviews' : 'Results for "' . e($search) . '"' ?></h1>

    <?php if (!$reviews): ?>
        <p>No reviews found.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr><th>Customer</th><th>Store</th><th>Electronic</th><th>Rating</th><th>Text</th></tr>
                <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td><?= e($review->getCustomerName()) ?></td>
                        <td><?= e($review->getStoreName()) ?></td>
                        <td><?= e($review->getElectronicName()) ?></td>
                        <td><?= $review->getRating() ?> / 5</td>
                        <td class="review-text"><?= e($review->getComment()) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'includes/footer.php'; ?>
