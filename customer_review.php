<?php
require 'includes/start.php';

$user = new Customer($pdo);
requireLogin($user);

$store = $user->openStore($_GET['store'] ?? '');
$item = $store?->getItem($pdo, $_GET['item'] ?? ''); // ?-> gives null instead of an error if there is no store
if (!$item) { redirect('customer_stores.php'); }

$link = 'customer_review.php?' . http_build_query(
    ['store' => $store->getStoreId(), 'item' => $item->getElectronic()->getElectronicId()]);

$error = '';
$review = $user->getReview($item);
$rating = $review?->getRating() ?? 0;
$comment = $review?->getComment() ?? '';

if (isset($_POST['delete'])) {
    if ($review) { $user->deleteReview($review); }
    $_SESSION['message'] = 'Your review was deleted.';
    redirect($link);
}

if (isset($_POST['save'])) {
    $rating = (int) ($_POST['rating'] ?? 0);
    $comment = trim(str_replace("\r\n", "\n", $_POST['comment'] ?? '')); // count each new line as one character

    if ($rating < 1 || $rating > 5) {
        $error = 'Choose a rating from 1 to 5 stars.';
    } elseif (mb_strlen($comment) > 500) {
        $error = 'The review can be up to 500 characters.';
    } else {
        $user->writeReview($item, $rating, $comment);
        $_SESSION['message'] = 'Your review was saved.';
        redirect($link);
    }
}

// The message is shown once, then removed from the session.
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

// The customer's own review is in the form, so the list only has the other ones.
$otherReviews = [];
foreach ($item->getReviews($pdo) as $other) {
    if ($other->getCustomerId() !== $user->getUserId()) { $otherReviews[] = $other; }
}

$title = $item->getElectronic()->getName();
$page = 'customer_stores.php';
require 'includes/customer_header.php';
?>
<main class="content">
    <div class="title-row">
        <h1><?= e($item->getElectronic()->getName()) ?></h1>
        <span>Store: <a href="customer_store.php?id=<?= urlencode($store->getStoreId()) ?>"><?= e($store->getName()) ?></a></span>
    </div>
    <p class="item-details"><?= e($item->getElectronic()->getDetails()) ?></p>

    <?php if ($message !== ''): ?>
        <p class="success" role="status"><?= e($message) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form class="card review-form" method="post">
        <fieldset class="stars">
            <legend>Your rating</legend>
            <?php for ($star = 1; $star <= 5; $star++): ?>
                <!-- Each star is a radio button. The CSS hides the button and colours the stars. -->
                <label>
                    <input type="radio" name="rating" value="<?= $star ?>" required
                           <?= $star === $rating ? 'checked' : '' ?> aria-label="<?= $star ?> out of 5">★
                </label>
            <?php endfor; ?>
        </fieldset>

        <label for="comment">Your review (optional)</label>
        <textarea id="comment" name="comment" rows="3" maxlength="500"><?= e($comment) ?></textarea>

        <div class="review-buttons">
            <?php if ($review): ?>
                <!-- formnovalidate lets the review be deleted even if the form is not filled in -->
                <button class="btn btn-danger" name="delete" formnovalidate
                        onclick="return confirm('Delete your review?')">Delete</button>
            <?php endif; ?>
            <button class="btn btn-main" name="save">Save Review</button>
        </div>
    </form>

    <h2 class="reviews-title">Customer reviews</h2>
    <?php if (!$otherReviews): ?>
        <p>There are no reviews from other customers yet.</p>
    <?php endif; ?>
    <?php foreach ($otherReviews as $other): ?>
        <div class="card review">
            <p>
                <strong><?= e($other->getShortName()) ?></strong>
                <span class="rating" role="img" aria-label="<?= $other->getRating() ?> out of 5"><?= $other->getStars() ?></span>
            </p>
            <?php if ($other->getComment() !== ''): ?>
                <p class="comment"><?= e($other->getComment()) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</main>
<?php require 'includes/footer.php'; ?>
