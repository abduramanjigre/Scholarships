<?php
require_once __DIR__ . '/../includes/app.php';
$name = $email = $subject = $message = '';
$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $email = trim($_POST['email'] ?? ''); $subject = trim($_POST['subject'] ?? ''); $message = trim($_POST['message'] ?? '');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Invalid form request. Please try again.';
    if ($name === '' || mb_strlen($name) > 150) $errors[] = 'Enter a name up to 150 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) $errors[] = 'Enter a valid email address.';
    if ($subject === '' || mb_strlen($subject) > 255) $errors[] = 'Enter a subject up to 255 characters.';
    if ($message === '' || mb_strlen($message) > 5000) $errors[] = 'Enter a message up to 5,000 characters.';
    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO contact_messages (user_id, name, email, subject, message, created_at, status) VALUES (:user_id, :name, :email, :subject, :message, NOW(), :status)');
        $stmt->execute([':user_id' => current_user_id(), ':name' => $name, ':email' => $email, ':subject' => $subject, ':message' => $message, ':status' => 'new']);
        $success = true; $name = $email = $subject = $message = ''; $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}
$pageTitle = 'Contact';
require __DIR__ . '/../includes/header.php'; require __DIR__ . '/../includes/nav.php'; require __DIR__ . '/../includes/dev_banner.php';
?>
<header class="page-hero"><div class="container"><h1 class="fw-bold mb-2">Contact Us</h1><p class="lead mb-0">Send a question, correction, or comment about Pathways to Scholarships.</p></div></header>
<main id="main-content" class="container py-5" style="max-width: 780px;">
    <div class="content-card">
        <?php if ($success): ?><div class="alert alert-success" role="status">Your message was submitted successfully.</div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" maxlength="150" autocomplete="name" required value="<?= e($name) ?>"></div>
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" maxlength="255" autocomplete="email" required value="<?= e($email) ?>"></div>
            <div class="mb-3"><label class="form-label" for="subject">Subject</label><input class="form-control" id="subject" name="subject" maxlength="255" required value="<?= e($subject) ?>"></div>
            <div class="mb-3"><label class="form-label" for="message">Message</label><textarea class="form-control" id="message" name="message" rows="6" maxlength="5000" required><?= e($message) ?></textarea></div>
            <button class="btn btn-primary" type="submit">Send Message</button>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
