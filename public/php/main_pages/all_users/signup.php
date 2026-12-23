<?php
require_once __DIR__ . '/../../../../database/config.php';

$errors = [
    'register' => $_SESSION['register_error'] ?? ''
];

$activeForm = $_SESSION['active_form'] ?? 'login';

unset($_SESSION['login_error'], $_SESSION['register_error'], $_SESSION['active_form']);

function showError($error) {
    return !empty($error) ? "<p class='error-message'>" . htmlspecialchars($error, ENT_QUOTES) . "</p>" : '';
}

function isActiveForm($formName, $activeForm) { // This function is used to set the active form (login or register) based on the user's last action. It returns the string 'active' if the form is active, which can be used in the HTML to show or hide forms.
    return $formName === $activeForm ? 'active' : '';
}

?>

<!DOCTYPE html>
<html lang="pt-PT">

<head>
  
  <title>CyberFit - Signup Page</title>

  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <link rel="stylesheet" href="../../../css/signup.css">
  
  <!-- Oswald -->
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
  <!-- Orbitron -->
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
  <!-- Montserrat -->
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Imperial+Script&family=Montserrat:ital,wght@0,100..900;1,100..900&family=Orbitron:wght@400..900&family=Oswald:wght@200..700&family=Ruda:wght@400..900&display=swap" rel="stylesheet">
  
</head>

<body>

    <div class="container">

        <div class="form-box <?= isActiveForm('register', $activeForm) ?>" id="register-form">

            <form action="login_register.php" method="post">

                <h2>Register</h2>

                <?= showError($errors['register']); ?>
                <?= csrfTokenField() ?>

                <input type="text" name="first_name" placeholder="First Name" required>
                <input type="text" name="last_name" placeholder="Last Name" required>
                <input type="text" name="username" placeholder="Username" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>
  
                <button type="submit" name="register">Register</button>

                <p>Já tem uma conta? <a href="login.php">Faça o login aqui!</a></p>

            </form> 
            
        </div>

    </div>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>