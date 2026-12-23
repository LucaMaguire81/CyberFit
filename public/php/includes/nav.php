<?php
/**
 * Responsive navigation bar included on every page.
 *
 * Dynamically computes relative paths based on the current script depth
 * and renders different menu items depending on the user's role
 * (admin, trainer, member, or guest).
 */

// Calculate how many directory levels deep the current script is, so that
// relative links (e.g. ../../) resolve correctly regardless of page depth.
$nav_depth = substr_count($_SERVER['SCRIPT_NAME'], '/') - 2;
$nav_p = str_repeat('../', $nav_depth);
?>
<header>
  <h1><a href="<?= $nav_p ?>main_pages/all_users/index.php">CyberFit</a></h1>
  <!-- Hamburger toggle for mobile / responsive navigation -->
  <button class="hamburger" aria-label="Abrir menu" aria-expanded="false">&#9776;</button>
  <nav class="nav-menu">
    <ul>
      <!-- Home link – visible to all visitors -->
      <li><a href="<?= $nav_p ?>main_pages/all_users/index.php">Início</a></li>
      <!-- About Us – visible to all visitors -->
      <li><a href="<?= $nav_p ?>main_pages/all_users/about_us.php">Sobre Nós</a></li>
      <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <!-- Admin-only navigation links -->
        <li><a href="<?= $nav_p ?>main_pages/admins/admin_dashboard.php">Dashboard</a></li>
        <li><a href="<?= $nav_p ?>main_pages/admins/admin_catalog.php">Aulas</a></li>
        <li><a href="<?= $nav_p ?>main_pages/admins/admin_equipment.php">Equipamentos</a></li>
      <?php endif; ?>
      <?php if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin'): ?>
      <!-- Member / guest visible links -->
      <li><a href="<?= $nav_p ?>main_pages/members/reservations.php">Reservas</a></li>
      <li><a href="<?= $nav_p ?>main_pages/members/personal_training.php">Personal Training</a></li>
      <li><a href="<?= $nav_p ?>main_pages/members/equipment.php">Equipamentos</a></li>
      <li><a href="<?= $nav_p ?>main_pages/members/trainers.php">Treinadores</a></li>
      <?php endif; ?>
      <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'treinador'): ?>
        <!-- Trainer-specific links -->
        <li><a href="<?= $nav_p ?>main_pages/trainers/trainer_dashboard.php">Dashboard</a></li>
        <li><a href="<?= $nav_p ?>main_pages/trainers/trainer_profile.php">Perfil</a></li>
      <?php elseif (!empty($_SESSION['user_id'])): ?>
        <!-- Regular member profile link -->
        <li><a href="<?= $nav_p ?>main_pages/all_users/profile.php">Perfil</a></li>
      <?php endif; ?>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <!-- Authenticated users see Logout -->
        <li><a href="<?= $nav_p ?>main_pages/all_users/logout.php" class="nav-login">Logout</a></li>
      <?php else: ?>
        <!-- Guests see Login -->
        <li><a href="<?= $nav_p ?>main_pages/all_users/login.php" class="nav-login">Login</a></li>
      <?php endif; ?>
    </ul>
  </nav>
</header>
