<?php

require_once __DIR__ . '/config.php';
require_admin_auth();

$mysqli = db_connect();

// handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id > 0) {
        $d = $mysqli->prepare('DELETE FROM bookings WHERE id = ?');
        $d->bind_param('i', $id);
        $d->execute();
        $d->close();
    }
    header('Location: admin.php');
    exit;
}

// handle export
if (isset($_GET['export'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename=bookings.csv');
  $out = fopen('php://output', 'w');
  fputcsv($out, ['id','name','contact','car','ip','mail_sent','created_at']);
  $res = $mysqli->query('SELECT id,name,contact,car,IFNULL(ip,"") as ip,IFNULL(mail_sent,0) as mail_sent,created_at FROM bookings ORDER BY created_at DESC');
  while ($row = $res->fetch_assoc()) {
    fputcsv($out, [$row['id'],$row['name'],$row['contact'],$row['car'],$row['ip'],$row['mail_sent'],$row['created_at']]);
  }
  $res->free();
  $mysqli->close();
  exit;
}

$res = $mysqli->query('SELECT id,name,contact,car,IFNULL(ip,"") as ip,IFNULL(mail_sent,0) as mail_sent,created_at FROM bookings ORDER BY created_at DESC');
// handle viewing logs
$logsDir = __DIR__ . '/logs';
if (!is_dir($logsDir)) @mkdir($logsDir, 0755, true);
// view logs via ?viewlogs=rate or ?viewlogs=bookings
if (isset($_GET['viewlogs'])) {
  $which = $_GET['viewlogs'] === 'rate' ? 'rate_limit.log' : 'bookings.log';
  $file = $logsDir . '/' . $which;
  header('Content-Type: text/plain; charset=utf-8');
  if (file_exists($file)) {
    echo file_get_contents($file);
  } else {
    echo "(no logs)";
  }
  exit;
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Kojeki - Bookings Admin</title>
    <style>body{font-family:Arial,Helvetica,sans-serif;padding:18px}table{border-collapse:collapse;width:100%}th,td{padding:8px;border:1px solid #ddd}th{background:#f3f3f3}</style>
  </head>
  <body>
    <h1>Bookings</h1>
    <p><a href="?export=1">Export CSV</a> | <a href="../index.html">Site</a></p>
    <table>
      <thead>
        <tr><th>ID</th><th>Name</th><th>Contact</th><th>Car</th><th>IP</th><th>Mail Sent</th><th>Created</th><th>Action</th></tr>
      </thead>
      <tbody>
<?php while ($row = $res->fetch_assoc()): ?>
        <tr>
          <td><?php safe_echo($row['id']); ?></td>
          <td><?php safe_echo($row['name']); ?></td>
          <td><?php safe_echo($row['contact']); ?></td>
          <td><?php safe_echo($row['car']); ?></td>
          <td><?php safe_echo($row['ip']); ?></td>
          <td><?php safe_echo($row['mail_sent'] ? 'yes' : 'no'); ?></td>
          <td><?php safe_echo($row['created_at']); ?></td>
          <td><a href="?delete=<?php echo (int)$row['id']; ?>" onclick="return confirm('Delete booking <?php echo (int)$row['id']; ?>?')">Delete</a></td>
        </tr>
<?php endwhile; ?>
      </tbody>
    </table>
  </body>
</html>
