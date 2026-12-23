<?php
require_once __DIR__ . '/../../../../database/config.php';

$errors = [
    'login' => $_SESSION['login_error'] ?? ''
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
  
  <title>CyberFit - Login Page</title>

  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="icon" type="image/png" href="../../../images/website_photo.png">
  <link rel="stylesheet" href="../../../css/login.css">
  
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

        <div class="form-box <?= isActiveForm('login', $activeForm) ?>" id="login-form">

            <form action="login_register.php" method="post">
  
                <h2>Login</h2>

                <?= showError($errors['login']); ?>
                <?= csrfTokenField() ?>

                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>
                
                <button type="submit" name="login">Login</button>

                <p>Ainda não tem uma conta? <a href="signup.php">Faça o registo aqui!</a></p>

            </form> 
            
        </div>

    </div>

    <footer>
        <p>&copy; 2026 CyberFit. Todos os direitos reservados.</p>
    </footer>

</body>

</html>