<?php
require_once 'db.php';
require_once 'auth.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: dashboard.php');
    exit;
}

$conn = db_connect();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf'] ?? '')) $errors[] = 'Invalid token.';
    $full_name = trim($_POST['full_name'] ?? '');
    $date_visit = trim($_POST['date_visit'] ?? '');
    $time_visit = trim($_POST['time_visit'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $school = trim($_POST['school'] ?? '');
    $purpose = strtoupper(trim($_POST['purpose'] ?? 'INQUIRY'));

    if ($full_name === '') $errors[] = 'Name required.';
    if ($date_visit === '') $errors[] = 'Date required.';

    if (!$errors) {
        $stmt = $conn->prepare('UPDATE visitors SET full_name=?, date_visit=?, time_visit=?, address=?, contact=?, school_office=?, purpose=? WHERE id = ?');
        $stmt->bind_param('sssssssi', $full_name, $date_visit, $time_visit, $address, $contact, $school, $purpose, $id);
        if ($stmt->execute()) {
            $success = true;
        } else {
            $errors[] = 'Update failed: ' . $conn->error;
        }
        $stmt->close();
    }
}

$stmt = $conn->prepare('SELECT id, full_name, date_visit, time_visit, address, contact, school_office, purpose FROM visitors WHERE id = ? LIMIT 1');
$stmt->bind_param('i',$id);
$stmt->execute();
$res = $stmt->get_result();
$visitor = $res->fetch_assoc();
$stmt->close();
$conn->close();

if (!$visitor) {
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Edit Visitor</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include 'navbar_partial.php' ?>
<div class="container py-4">
  <div class="card">
    <div class="card-body">
      <h5 class="card-title">Edit Visitor</h5>
      <?php if ($success): ?><div class="alert alert-success">Saved. <a href="dashboard.php">Back</a></div><?php endif; ?>
      <?php if ($errors): ?><div class="alert alert-danger"><?php foreach($errors as $e) echo htmlspecialchars($e).'<br>'; ?></div><?php endif; ?>
      <form method="post" class="row g-3">
        <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
        <div class="col-12"><label>Full Name</label><input name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? $visitor['full_name']) ?>" class="form-control"></div>
        <div class="col-md-4"><label>Date</label><input name="date_visit" type="date" value="<?= htmlspecialchars($_POST['date_visit'] ?? $visitor['date_visit']) ?>" class="form-control"></div>
        <div class="col-md-4"><label>Time</label><input name="time_visit" type="time" value="<?= htmlspecialchars($_POST['time_visit'] ?? $visitor['time_visit']) ?>" class="form-control"></div>
        <div class="col-md-4"><label>Purpose</label><select name="purpose" class="form-select"><?php $opts=['INQUIRY','EXAM','VISIT','OTHERS']; foreach($opts as $o): ?><option value="<?=$o?>" <?=((($_POST['purpose'] ?? $visitor['purpose'])===$o)?'selected':'')?>><?=ucfirst(strtolower($o))?></option><?php endforeach;?></select></div>
        <div class="col-12"><label>Address</label><input name="address" value="<?= htmlspecialchars($_POST['address'] ?? $visitor['address']) ?>" class="form-control"></div>
        <div class="col-md-6"><label>Contact</label><input name="contact" value="<?= htmlspecialchars($_POST['contact'] ?? $visitor['contact']) ?>" class="form-control"></div>
        <div class="col-md-6"><label>School/Office</label><input name="school" value="<?= htmlspecialchars($_POST['school'] ?? $visitor['school_office']) ?>" class="form-control"></div>
        <div class="col-12 text-end">
          <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
          <button class="btn btn-primary">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>
</body>
</html>
