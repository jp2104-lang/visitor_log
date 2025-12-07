<?php
require_once 'db.php';
require_once 'auth.php';
require_login();

$conn = db_connect();

// Filtering / search inputs
$search = trim($_GET['q'] ?? '');
$filter_purpose = trim($_GET['purpose'] ?? '');
$show_date = $_GET['date'] ?? date('Y-m-d'); // default today

// Build query with prepared statements
$where = 'WHERE date_visit = ?';
$params = [$show_date];
$types = 's';

if ($filter_purpose !== '') {
    $where .= ' AND purpose = ?';
    $params[] = $filter_purpose;
    $types .= 's';
}

if ($search !== '') {
    $where .= ' AND (full_name LIKE ? OR contact LIKE ? OR school_office LIKE ?)';
    $like = "%{$search}%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}

// Get visitors list
$sql = "SELECT id, full_name, date_visit, time_visit, contact, address, school_office, purpose, created_at FROM visitors $where ORDER BY time_visit ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Stats: total today, total exam, others
$stats_stmt = $conn->prepare("SELECT COUNT(*) as total,
SUM(purpose = 'EXAM') AS exam_count,
SUM(purpose = 'TODAY') AS today_count,
SUM(purpose = 'OTHERS') AS others_count
FROM visitors WHERE date_visit = ?");
$stats_stmt->bind_param('s', $show_date);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// purposes list for filter select (distinct)
$purp_res = $conn->query("SELECT DISTINCT purpose FROM visitors ORDER BY purpose");
$purposes = $purp_res->fetch_all(MYSQLI_ASSOC);

$stmt->close();
$stats_stmt->close();
$purp_res->close();
$conn->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Dashboard - CCDI Visitor Log</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-light bg-white shadow-sm px-3 py-2">
    <div class="d-flex justify-content-between align-items-center w-100">
        <div>
            <strong>Welcome, <?= htmlspecialchars($_SESSION['display_name'] ?? $_SESSION['username']) ?>!</strong>
        </div>
        <div>
            <a href="add_visitor.php" class="btn btn-primary btn-sm me-2">New Visitor</a>
            <a href="logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Filter Section -->
    <div class="card mb-3 shadow-sm">
        <div class="card-body">
            <form class="row g-2" method="get">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Filter:</label>
                    <input type="date" name="date" value="<?= htmlspecialchars($show_date) ?>" class="form-control">
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-bold">Purpose:</label>
                    <select name="purpose" class="form-select">
                        <option value="">-- All --</option>
                        <?php foreach($purposes as $p): ?>
                          <option value="<?= htmlspecialchars($p['purpose']) ?>"
                            <?= ($filter_purpose === $p['purpose']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['purpose']) ?>
                          </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Search:</label>
                    <input type="search" name="q" class="form-control"
                        placeholder="Search name/contact/school"
                        value="<?= htmlspecialchars($search) ?>">
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100">Apply</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Visitors Table -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <table class="table table-bordered text-center">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Visitor Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if ($result->num_rows === 0): ?>
                    <tr><td colspan="3" class="py-3">No visitors found.</td></tr>

                <?php else: ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars(date('d M Y', strtotime($row['date_visit']))) ?></td>

                            <td>
                                <strong><?= htmlspecialchars($row['full_name']) ?></strong>
                                <br>
                                <small class="text-muted">
                                    <?= htmlspecialchars($row['school_office']) ?>
                                </small>
                            </td>

                            <td>
                                <!-- EDIT BUTTON -->
                                   <a href="edit_visitor.php?id=<?= $row['id'] ?>" 
                                        class="btn btn-sm btn-outline-primary me-1">
                                        Edit
                                   </a>

                                <!-- DELETE BUTTON -->
                                  <form method="post" action="delete.php"
                                  onsubmit="return confirm('Delete this visitor?');"
                                  style="display:inline-block;">
                                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                  <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
                                  <button class="btn btn-sm btn-outline-danger">Delete</button>
                                 </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

    <!-- Stats Boxes -->
    <div class="row text-center">
        <div class="col-md-4 mb-3">
            <div class="p-4 bg-white shadow-sm rounded">
                <h1><?= (int)$stats['total'] ?></h1>
                <div class="fw-bold">TODAY</div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="p-4 bg-white shadow-sm rounded">
                <h1><?= (int)$stats['exam_count'] ?></h1>
                <div class="fw-bold">EXAM</div>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="p-4 bg-white shadow-sm rounded">
                <h1><?= (int)$stats['others_count'] ?></h1>
                <div class="fw-bold">OTHERS</div>
            </div>
        </div>
    </div>

</div>
</body>
</html>
