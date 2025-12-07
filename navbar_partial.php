<?php
if (!isset($_SESSION)) session_start();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">CCDI Visitor Log</a>
    <div class="d-flex align-items-center">
      <span class="text-white me-3"><?= htmlspecialchars($_SESSION['display_name'] ?? $_SESSION['username'] ?? '') ?></span>
      <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">Dashboard</a>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>
