<?php
require_once 'db.php';
require_once 'auth.php';
require_login();

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf'] ?? '')) {
        $errors[] = 'Invalid form token.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $date_visit = trim($_POST['date_visit'] ?? date('Y-m-d'));
        $time_visit = trim($_POST['time_visit'] ?? date('H:i'));
        $address = trim($_POST['address'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $school = trim($_POST['school'] ?? '');
        $purpose = strtoupper(trim($_POST['purpose'] ?? 'INQUIRY'));

        // Basic validation
        if ($full_name === '') $errors[] = 'Visitor name is required.';
        if ($date_visit === '') $errors[] = 'Date is required.';

        if (!$errors) {
            $conn = db_connect();
            $stmt = $conn->prepare('INSERT INTO visitors (full_name, date_visit, time_visit, address, contact, school_office, purpose, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $uid = $_SESSION['user_id'] ?? null;
            $stmt->bind_param('sssssssi', $full_name, $date_visit, $time_visit, $address, $contact, $school, $purpose, $uid);
            if ($stmt->execute()) {
                $success = true;
            } else {
                $errors[] = 'Failed to save: ' . $conn->error;
            }
            $stmt->close();
            $conn->close();
        }
    }
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>New Visitor - CCDI Visitor Log</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include 'navbar_partial.php' ?? null; ?>
<div class="container py-4">
  <div class="card shadow-sm">
    <div class="card-body">
      <h5 class="card-title">Log New Visitor</h5>
      <?php if ($success): ?>
        <div class="alert alert-success">Visitor saved. <a href="dashboard.php">Back to dashboard</a></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger"><?php foreach($errors as $e) echo htmlspecialchars($e).'<br>'; ?></div>
      <?php endif; ?>
      <form method="post" class="row g-3">
        <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
        <div class="col-md-12">
          <label class="form-label">Full Name</label>
          <input name="full_name" class="form-control" required value="<?=htmlspecialchars($_POST['full_name'] ?? '')?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Date</label>
          <input name="date_visit" type="date" class="form-control" value="<?=htmlspecialchars($_POST['date_visit'] ?? date('Y-m-d'))?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Time</label>
          <input name="time_visit" type="time" class="form-control" value="<?=htmlspecialchars($_POST['time_visit'] ?? date('H:i'))?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Purpose</label>
          <select name="purpose" class="form-select">
            <?php $opts = ['INQUIRY','EXAM','VISIT','OTHERS']; foreach($opts as $o): ?>
              <option value="<?=$o?>" <?= (($_POST['purpose'] ?? '')===$o)?'selected':''; ?>><?=ucfirst(strtolower($o))?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-12">
          <label class="form-label">Address</label>
          <input name="address" class="form-control" value="<?=htmlspecialchars($_POST['address'] ?? '')?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Contact #</label>
          <input name="contact" class="form-control" value="<?=htmlspecialchars($_POST['contact'] ?? '')?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">School / Office</label>
          <input name="school" class="form-control" value="<?=htmlspecialchars($_POST['school'] ?? '')?>">
        </div>
        <div class="col-md-12 text-end">
          <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
          <button class="btn btn-primary">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>
</body>
</html>
