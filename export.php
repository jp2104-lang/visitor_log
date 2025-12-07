<?php
require_once 'db.php';
require_once 'auth.php';
require_login();

$date = $_GET['date'] ?? date('Y-m-d');

$conn = db_connect();
$stmt = $conn->prepare('SELECT full_name, date_visit, time_visit, address, contact, school_office, purpose FROM visitors WHERE date_visit = ? ORDER BY time_visit ASC');
$stmt->bind_param('s', $date);
$stmt->execute();
$res = $stmt->get_result();

$filename = 'visitors_' . $date . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename='.$filename);

$out = fopen('php://output', 'w');
fputcsv($out, ['Name','Date','Time','Address','Contact','School/Office','Purpose']);
while ($row = $res->fetch_assoc()) {
    fputcsv($out, [$row['full_name'], $row['date_visit'], $row['time_visit'], $row['address'], $row['contact'], $row['school_office'], $row['purpose']]);
}
fclose($out);
exit;
