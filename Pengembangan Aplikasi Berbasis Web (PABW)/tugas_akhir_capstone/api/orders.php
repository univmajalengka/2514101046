<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
  if (isset($_GET['test'])) {
    $res = $conn->query("SELECT COUNT(*) AS total_rows FROM orders");
    if (!$res) {
      http_response_code(500);
      echo json_encode(['ok' => false, 'error' => $conn->error]);
      exit;
    }
    $row = $res->fetch_assoc();
    $dbRes = $conn->query("SELECT DATABASE() AS db_name");
    $dbName = ($dbRes && ($d = $dbRes->fetch_assoc())) ? $d['db_name'] : 'if0_43767402_pictniq';
    echo json_encode([
      'ok' => true,
      'db' => $dbName,
      'table' => 'orders',
      'total_rows' => (int) $row['total_rows']
    ]);
    exit;
  }

  if (!empty($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_assoc());
    exit;
  }

  $res = $conn->query("SELECT * FROM orders ORDER BY id DESC");
  if (!$res) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $conn->error]);
    exit;
  }

  $rows = [];
  while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
  }
  echo json_encode($rows);
  exit;
}

$raw = json_decode(file_get_contents('php://input'), true);
$in = is_array($raw) ? $raw : $_POST;
$action = $in['action'] ?? 'create';

if ($action === 'pay') {
  $id = (int) ($in['id'] ?? 0);
  $stmt = $conn->prepare("UPDATE orders SET status = 'Lunas' WHERE id = ?");
  $stmt->bind_param("i", $id);
  $ok = $stmt->execute();
  echo json_encode(['ok' => $ok, 'error' => $ok ? null : $stmt->error]);
  exit;
}

if ($action === 'delete') {
  $id = (int) ($in['id'] ?? 0);
  $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
  $stmt->bind_param("i", $id);
  $ok = $stmt->execute();
  echo json_encode(['ok' => $ok, 'error' => $ok ? null : $stmt->error]);
  exit;
}

$nama       = trim($in['nama'] ?? '');
$wa         = trim($in['wa'] ?? '');
$paket      = trim($in['paket'] ?? 'Reguler');
$tanggal    = trim($in['tanggal'] ?? date('Y-m-d'));
$qty        = max(1, (int) ($in['qty'] ?? 1));
$addonLabel = trim($in['addon_label'] ?? 'Tanpa Add-on');
$addonPrice = max(0, (int) ($in['addon_price'] ?? 0));
$total      = max(0, (int) ($in['total'] ?? 0));
$id         = (int) ($in['id'] ?? 0);

if ($action === 'update' && $id > 0) {
  $stmt = $conn->prepare(
    "UPDATE orders SET nama=?, wa=?, paket=?, tanggal=?, qty=?, addon_label=?, addon_price=?, total=? WHERE id=?"
  );
  $stmt->bind_param("ssssisiii", $nama, $wa, $paket, $tanggal, $qty, $addonLabel, $addonPrice, $total, $id);
  $ok = $stmt->execute();
  echo json_encode(['ok' => $ok, 'id' => $id, 'error' => $ok ? null : $stmt->error]);
  exit;
}

$code = 'PCT-' . strtoupper(substr(uniqid(), -5));
$stmt = $conn->prepare(
  "INSERT INTO orders (code, nama, wa, paket, tanggal, qty, addon_label, addon_price, total, status)
   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Pembayaran')"
);
$stmt->bind_param("sssssisii", $code, $nama, $wa, $paket, $tanggal, $qty, $addonLabel, $addonPrice, $total);
$ok = $stmt->execute();
if (!$ok) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => $stmt->error]);
  exit;
}
echo json_encode(['ok' => true, 'id' => $conn->insert_id, 'code' => $code]);