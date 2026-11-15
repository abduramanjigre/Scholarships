<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

$errors = [];
$success = false;

$firstName = '';
$lastName = '';
$email = '';
$role = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $firstName = is_string($_POST['first_name'] ?? null)
    ? trim($_POST['first_name'])
    : '';
    $lastName = is_string($_POST['last_name'] ?? null)
    ? trim($_POST['last_name'])
    : '';
  
    $email = is_string($_POST['email'] ?? null)
    ? trim($_POST['email'])
    : '';
  
    $role = is_string($_POST['role'] ?? null)
    ? $_POST['role']
    : '';

    $password = is_string($_POST['password'] ?? null)
    ? $_POST['password']
    : '';

    $confirmation = is_string($_POST['confirm_password'] ?? null)
    ? $_POST['confirm_password']
    : '';

    $token = is_string($_POST['csrf_token'] ?? null)
    ? $_POST['csrf_token']
    : null;

  if (!verify_csrf($token)) {
    $errors[] = 'Your form expired. Please refresh the page and try again.';
  }

  if ($firstName === '' || strlen($firstName) > 100) {
    $errors[] = 'Enter a first name of 100 characters or fewer.';

  }
  if ($lastName === '' || strlen($lastName) > 100) {
    $errors[] = 'Enter a last name of 100 characters or fewer.';
    
  }
  if (
    strlen($email) > 255
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
  ){
    $errors[] = 'Enter a valid email address.';
  }
  if (!in_array($role, ['Student', 'Parent'], true)) {
    $errors[] = 'Choose Student or Parent.';
  }
  if (strlen($password) < 12 || strlen($password) > 72) {
    $errors[] = 'Your password must be 12 to 72 bytes long.';
  }
  if ($password !== $confirmation) {
    $errors[] = 'The passwords do not match.';
  }
  if (!$errors){
    try {
      //look up the selected role by name
      $roleStatement = $pdo->prepare(
        'SELECT role_id FROM roles WHERE role_name = ?'
      );
      $roleStatement->execute([$role]);
      $roleId = $roleStatement->fetchColumn();

      if (!$roleId) {
        throw new Exception('Registration role is unavailable');
        
      }
      //The database also has a unique constraint on email.
      $emailStatement = $pdo->prepare(
        'SELECT user_id FROM users WHERE email = ?'
      );
      $emailStatement->execute([$email]);

      if ($emailStatement->fetchColumn()) {
        $errors[] = 'An account with this email already exists.';
      }else{
        $hash = password_hash($password, PASSWORD_DEFAULT);

        if ($hash === false){
          throw new RuntimeException('Could not create password hash.');
        }
        $insert = $pdo->prepare(
          "INSERT INTO users
            (role_id, first_name, last_name, email, password_hash, status)
            VALUES (?, ?, ?, ?, ?, 'Active')"

        );

        $insert->execute([
          (int) $roleId,
          $firstName,
          $lastName,
          $email,
          $hash,

        

        ]);
        $success = true;
      }
    }catch (PDOException $error) {
      error_log('Registration database error:' .$error->getMessage());
      
      if ($error->getCode() === '23000') {
        $errors[] = 'The account could not be created. The email may be already be registered.';
      }else{
        $errors[] = 'Registration is unavailable. Please try again later.';

      }
    }catch (Throwable $error) {
      error_log('Registration error: ' . $error->getMessage());
      $errors[] = 'Registration is unavailable. Please try again later.';
    }
  }

}

$pageTitle = 'Register';

require __DIR__ .'/../includes/header.php';
require __DIR__ .'/../includes/nav.php';
require __DIR__ .'/../includes/dev_banner.php';
?>

<main class="container py-5">
  <h1>Create an account</h1>
  <p>Student and parents can register here.</p>

  <?php if ($success): ?>
    <div class="alert alert-sucess" role="alert">
      Your account was created successfully.
  </div>
  <?php else: ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger" role="alert">
        <p>Please correct the following:</p>
        <ul class="mb-0">
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
            <?php endforeach; ?>
          </ul>
          </div>
          <?php endif; ?>

          <form method="post" class="col-lg-7">
            <?= csrf_field() ?>

            <div class="mb-3">
              <label class="form-label" for="first_name">First name</label>
              <input class="form-control" id="first_name" name="first_name"
                      value="<?= e($firstName) ?>" maxlength="100" required>
          </div>
          <div class="mb-3">
              <label class="form-label" for="last_name">Last name</label>
              <input class="form-control" id="last_name" name="last_name"
                      value="<?= e($lastName) ?>" maxlength="100" required>
          </div>
          <div class="mb-3">
              <label class="form-label" for="email">Email</label>
              <input class="form-control" id="email" name="email"
                      type="email" value="<?= e($email) ?>"
                      maxlength="255" required>
          </div>
          <div class="mb-3">
                <label class="form-label" for="role">Account type</label>
                <select class="form-select" id="role" name="role" required>
                    <option value="">Choose an account type</option>
                    <option value="Student" <?= $role === 'Student' ? 'selected' : '' ?>>
                        Student
                    </option>
                    <option value="Parent" <?= $role === 'Parent' ? 'selected' : '' ?>>
                        Parent
                    </option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password"
                       type="password" minlength="12" maxlength="72"
                       autocomplete="new-password" required>
                <div class="form-text">Use at least 12 characters.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="confirm_password">
                    Confirm password
                </label>
                <input class="form-control" id="confirm_password"
                       name="confirm_password" type="password"
                       minlength="12" maxlength="72"
                       autocomplete="new-password" required>
            </div>

            <button class="btn btn-primary" type="submit">Create account</button>
        </form>
        <script>
    const password = document.getElementById('password');
    const confirmation = document.getElementById('confirm_password');

    function checkPasswords() {
        if (confirmation.value !== '' && password.value !== confirmation.value) {
            confirmation.setCustomValidity('The passwords do not match.');
        } else {
            confirmation.setCustomValidity('');
        }
    }

    password.addEventListener('input', checkPasswords);
    confirmation.addEventListener('input', checkPasswords);
</script>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>


