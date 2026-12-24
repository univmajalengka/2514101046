<?php
require __DIR__ . '/api/db.php';

$prices = [
  'Reguler'    => 35000,
  'Piknik VIP' => 75000,
  'Keluarga'   => 240000,
];
$addons = [
  0     => 'Tanpa Add-on',
  20000 => 'Tikar + Bean Bag',
  50000 => 'Paket Sunset Snack',
];

$editOrder = null;
$errorMsg  = '';
$noticeMsg = '';

function e($val) {
  return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}

// Proses POST: Create, Update, Pay, atau Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? 'create';

  if ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
      $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
      $stmt->bind_param("i", $id);
      $stmt->execute();
      header("Location: tiket.php?msg=deleted#crud-section");
      exit;
    }
  } elseif ($action === 'pay') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
      $stmt = $conn->prepare("UPDATE orders SET status = 'Lunas' WHERE id = ?");
      $stmt->bind_param("i", $id);
      $stmt->execute();
      header("Location: tiket.php?msg=paid&focus=" . $id . "#crud-section");
      exit;
    }
  } else {
    $nama       = trim($_POST['nama'] ?? '');
    $wa         = trim($_POST['wa'] ?? '');
    $paket      = $_POST['paket'] ?? 'Reguler';
    $tanggal    = $_POST['tanggal'] ?? date('Y-m-d');
    $qty        = max(1, (int) ($_POST['jumlah'] ?? 1));
    $addonPrice = (int) ($_POST['addon'] ?? 0);
    $editId     = (int) ($_POST['edit_id'] ?? 0);

    if (!array_key_exists($paket, $prices)) $paket = 'Reguler';
    if (!array_key_exists($addonPrice, $addons)) $addonPrice = 0;

    $addonLabel = $addons[$addonPrice];
    $total      = ($prices[$paket] * $qty) + $addonPrice;

    if ($nama === '' || $wa === '') {
      $errorMsg = 'Nama dan No. WhatsApp wajib diisi.';
    } elseif ($editId > 0) {
      $stmt = $conn->prepare(
        "UPDATE orders SET nama=?, wa=?, paket=?, tanggal=?, qty=?, addon_label=?, addon_price=?, total=? WHERE id=?"
      );
      $stmt->bind_param("ssssisiii", $nama, $wa, $paket, $tanggal, $qty, $addonLabel, $addonPrice, $total, $editId);
      if ($stmt->execute()) {
        header("Location: tiket.php?msg=updated&focus=" . $editId . "&open_qr=" . $editId . "#crud-section");
        exit;
      }
      $errorMsg = 'Gagal update: ' . $stmt->error;
    } else {
      $code = 'PCT-' . strtoupper(substr(uniqid(), -5));
      $stmt = $conn->prepare(
        "INSERT INTO orders (code, nama, wa, paket, tanggal, qty, addon_label, addon_price, total, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Pembayaran')"
      );
      $stmt->bind_param("sssssisii", $code, $nama, $wa, $paket, $tanggal, $qty, $addonLabel, $addonPrice, $total);
      if ($stmt->execute()) {
        $newId = $conn->insert_id;
        header("Location: tiket.php?msg=created&focus=" . $newId . "&open_qr=" . $newId . "#crud-section");
        exit;
      }
      $errorMsg = 'Gagal simpan: ' . $stmt->error;
    }
  }
}

if (!empty($_GET['edit'])) {
  $editId = (int) $_GET['edit'];
  $stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
  $stmt->bind_param("i", $editId);
  $stmt->execute();
  $editOrder = $stmt->get_result()->fetch_assoc();
}

$orders = [];
$res = $conn->query("SELECT * FROM orders ORDER BY id DESC");
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $orders[] = $row;
  }
}

$msgMap = [
  'created' => 'Pesanan berhasil disimpan ke database.',
  'updated' => 'Pesanan berhasil diperbarui.',
  'paid'    => 'Status pesanan diubah menjadi Lunas.',
  'deleted' => 'Pesanan berhasil dibatalkan / dihapus.',
];
$noticeMsg = $msgMap[$_GET['msg'] ?? ''] ?? '';
$focusId   = (int) ($_GET['focus'] ?? 0);
$openQrId  = (int) ($_GET['open_qr'] ?? 0);

$selectedPaket = $editOrder['paket'] ?? 'Reguler';
$selectedNama  = $editOrder['nama'] ?? '';
$selectedWa    = $editOrder['wa'] ?? '';
$selectedTgl   = $editOrder['tanggal'] ?? date('Y-m-d');
$selectedQty   = (int) ($editOrder['qty'] ?? 1);
$selectedAddon = (int) ($editOrder['addon_price'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tiket &amp; Jam Buka - Pictniq Land</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="page">
  <div class="main-header">
    <div class="header-brand">
      <span>Selamat Datang Di</span>
      <img src="img/pictniqtitle.png" alt="Pictniq Land" class="brand-title-img">
    </div>
    <div class="subtitle">Sensasi Piknik Sambil Keliling Dunia</div>
  </div>

  <div class="banner" id="bannerArea">
    <div class="banner-item" onclick="openModal('img/IMG_20260707_142144.jpg')">
      <img class="bg-img crop-atas" src="img/IMG_20260707_142144.jpg" alt="Wisata 1">
    </div>
    <div class="banner-item" onclick="openModal('img/image.png')">
      <img class="bg-img crop-tengah" src="img/image.png" alt="Wisata 2">
    </div>
    <div class="banner-item" onclick="openModal('img/IMG_20260707_142147.jpg')">
      <img class="bg-img crop-bawah" src="img/IMG_20260707_142147.jpg" alt="Wisata 3">
    </div>
    <img class="banner-logo-img" id="bannerLogo" src="img/pictniqteks.png" alt="Logo Pictniq Land">
  </div>

  <div id="imageModal" class="modal" onclick="closeModal()">
    <span class="close-modal">&times;</span>
    <img class="modal-content" id="modalImg">
  </div>

  <nav class="nav">
    <a href="index.html">Beranda</a>
    <a href="about.html">TENTANG KAMI</a>
    <a href="landmark.html">LANDMARK DUNIA</a>
    <a href="tiket.php" class="active">TIKET &amp; JAM BUKA</a>
    <a href="gallery.html">GALERI FOTO</a>
  </nav>

  <!-- 1. PILIH 3 BORDER TIKET -->
  <section class="section-card">
    <div class="section-header">
      <span class="section-badge">Info Kunjungan</span>
      <h1>Tiket &amp; Jam Buka Pictniq Land</h1>
      <p>Buka setiap hari pukul <strong>09.00 – 21.00 WIB</strong>. Klik salah satu border paket—form di bawah langsung ikut berubah.</p>
    </div>

    <div class="ticket-grid" id="ticketGrid">
      <article class="ticket-card <?php echo $selectedPaket === 'Reguler' ? 'selected' : ''; ?>" data-paket="Reguler" tabindex="0">
        <div>
          <span class="landmark-tag">Weekday / Reguler</span>
          <h3>Tiket Reguler</h3>
          <div class="ticket-price">Rp 35.000</div>
          <ul class="ticket-list">
            <li>Akses seluruh spot landmark dunia</li>
            <li>Area taman &amp; jalur pejalan kaki</li>
            <li>Bebas foto sepuasnya</li>
          </ul>
        </div>
        <button type="button" class="ticket-btn"><?php echo $selectedPaket === 'Reguler' ? 'Terpilih' : 'Pilih Paket'; ?></button>
      </article>

      <article class="ticket-card <?php echo $selectedPaket === 'Piknik VIP' ? 'selected' : ''; ?>" data-paket="Piknik VIP" tabindex="0">
        <div>
          <span class="landmark-tag">Paling Ramai</span>
          <h3>Paket Piknik VIP</h3>
          <div class="ticket-price">Rp 75.000</div>
          <ul class="ticket-list">
            <li>Semua fasilitas Tiket Reguler</li>
            <li>Sewa matras piknik + <em>bean bag</em></li>
            <li>Voucher snack &amp; minuman</li>
          </ul>
        </div>
        <button type="button" class="ticket-btn"><?php echo $selectedPaket === 'Piknik VIP' ? 'Terpilih' : 'Pilih Paket'; ?></button>
      </article>

      <article class="ticket-card <?php echo $selectedPaket === 'Keluarga' ? 'selected' : ''; ?>" data-paket="Keluarga" tabindex="0">
        <div>
          <span class="landmark-tag">Rombongan</span>
          <h3>Paket Keluarga (4 Org)</h3>
          <div class="ticket-price">Rp 240.000</div>
          <ul class="ticket-list">
            <li>Tiket masuk untuk 4 orang</li>
            <li>Spot piknik teduh prioritas</li>
            <li>Paket kuliner sunset hemat</li>
          </ul>
        </div>
        <button type="button" class="ticket-btn"><?php echo $selectedPaket === 'Keluarga' ? 'Terpilih' : 'Pilih Paket'; ?></button>
      </article>
    </div>

    <div class="about-stats">
      <div class="stat-box"><strong>Senin – Jumat</strong><span>09.00 – 21.00 WIB</span></div>
      <div class="stat-box"><strong>Sabtu – Minggu</strong><span>08.30 – 21.30 WIB</span></div>
      <div class="stat-box"><strong>Anak &lt; 3 Tahun</strong><span>Gratis (pendamping dewasa)</span></div>
    </div>
  </section>

  <!-- 2. FORUM PHP DI BAWAHNYA -->
  <section id="forum-section" class="section-card">
    <div class="section-header">
      <span class="section-badge">Form Pemesanan</span>
      <h2><?php echo $editOrder ? 'Edit Pesanan ' . e($editOrder['code']) : 'Isi Data Tiket'; ?></h2>
      <p>Paket otomatis sinkron dengan border di atas. Klik <strong>Simpan Pesanan</strong> untuk masuk ke tabel CRUD dan buka QR.</p>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div style="background:#fee2e2;color:#b91c1c;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-weight:700;"><?php echo e($errorMsg); ?></div>
    <?php elseif ($noticeMsg !== ''): ?>
      <div style="background:#dcfce7;color:#15803d;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-weight:700;"><?php echo e($noticeMsg); ?></div>
    <?php endif; ?>

    <div class="reservation-layout">
      <form method="POST" action="tiket.php#crud-section" class="form-box" id="ticketForm">
        <input type="hidden" name="action" value="<?php echo $editOrder ? 'update' : 'create'; ?>">
        <input type="hidden" name="edit_id" value="<?php echo (int) ($editOrder['id'] ?? 0); ?>">

        <div class="form-row">
          <div class="form-group">
            <label for="nama">Nama Pengunjung</label>
            <input type="text" id="nama" name="nama" value="<?php echo e($selectedNama); ?>" required>
          </div>
          <div class="form-group">
            <label for="wa">No. WhatsApp</label>
            <input type="tel" id="wa" name="wa" value="<?php echo e($selectedWa); ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="paket">Jenis Paket</label>
            <select id="paket" name="paket">
              <option value="Reguler" data-price="35000" <?php echo $selectedPaket === 'Reguler' ? 'selected' : ''; ?>>Tiket Reguler (Rp 35.000)</option>
              <option value="Piknik VIP" data-price="75000" <?php echo $selectedPaket === 'Piknik VIP' ? 'selected' : ''; ?>>Paket Piknik VIP (Rp 75.000)</option>
              <option value="Keluarga" data-price="240000" <?php echo $selectedPaket === 'Keluarga' ? 'selected' : ''; ?>>Paket Keluarga 4 Org (Rp 240.000)</option>
            </select>
          </div>
          <div class="form-group">
            <label for="tanggal">Tanggal Kunjungan</label>
            <input type="date" id="tanggal" name="tanggal" value="<?php echo e($selectedTgl); ?>" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="jumlah">Jumlah Paket</label>
            <input type="number" id="jumlah" name="jumlah" min="1" max="50" value="<?php echo $selectedQty; ?>" required>
          </div>
          <div class="form-group">
            <label for="addon">Add-on</label>
            <select id="addon" name="addon">
              <option value="0" <?php echo $selectedAddon === 0 ? 'selected' : ''; ?>>Tanpa Add-on (Rp 0)</option>
              <option value="20000" <?php echo $selectedAddon === 20000 ? 'selected' : ''; ?>>Tikar + Bean Bag (Rp 20.000)</option>
              <option value="50000" <?php echo $selectedAddon === 50000 ? 'selected' : ''; ?>>Paket Sunset Snack (Rp 50.000)</option>
            </select>
          </div>
        </div>

        <div class="action-group">
          <button type="submit" class="btn-primary"><?php echo $editOrder ? 'Update Pesanan' : 'Simpan Pesanan'; ?></button>
          <?php if ($editOrder): ?>
            <a href="tiket.php#forum-section" class="btn-secondary">Batal Edit</a>
          <?php endif; ?>
        </div>
      </form>

      <aside class="summary-box">
        <h3 style="margin:0 0 12px;color:#ff5722;">Ringkasan Harga</h3>
        <div class="summary-line"><span>Paket</span><strong id="sumPaket">-</strong></div>
        <div class="summary-line"><span>Jumlah</span><strong id="sumJumlah">-</strong></div>
        <div class="summary-line"><span>Add-on</span><strong id="sumAddon">-</strong></div>
        <div class="summary-total"><span>Total</span><span id="sumTotal">-</span></div>
      </aside>
    </div>
  </section>

  <!-- 3. TABEL CRUD MYSQL -->
  <section id="crud-section" class="section-card">
    <div class="section-header">
      <span class="section-badge">Database MySQL</span>
      <h2>Daftar Pemesanan &amp; QR Code</h2>
    </div>

    <div class="table-wrap">
      <table class="crud-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th>Paket</th>
            <th>Tanggal</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($orders)): ?>
            <tr><td colspan="7" style="text-align:center;color:#777;">Belum ada pesanan.</td></tr>
          <?php else: ?>
            <?php foreach ($orders as $o): ?>
              <?php
                $isPaid = ($o['status'] ?? '') === 'Lunas';
                $meta   = ($o['nama'] ?? '-') . ' • ' . ($o['paket'] ?? '-') . ' • ' . ($o['status'] ?? '');
              ?>
              <tr<?php echo (int) $o['id'] === $focusId ? ' style="background:#fff3ed;"' : ''; ?>>
                <td><strong><?php echo e($o['code']); ?></strong></td>
                <td><?php echo e($o['nama']); ?></td>
                <td><?php echo e($o['paket']); ?> (&times;<?php echo (int) $o['qty']; ?>)</td>
                <td><?php echo e($o['tanggal']); ?></td>
                <td><strong>Rp <?php echo number_format((int) $o['total'], 0, ',', '.'); ?></strong></td>
                <td><span class="status-badge <?php echo $isPaid ? 'status-paid' : 'status-pending'; ?>"><?php echo e($o['status']); ?></span></td>
                <td>
                  <div class="action-group">
                    <button type="button" class="btn-qr"
                      data-id="<?php echo (int) $o['id']; ?>"
                      data-code="<?php echo e($o['code']); ?>"
                      data-meta="<?php echo e($meta); ?>"
                      data-paid="<?php echo $isPaid ? '1' : '0'; ?>"
                      onclick="openQrModal(this)">QR Code</button>
                    <a href="tiket.php?edit=<?php echo (int) $o['id']; ?>#forum-section" class="btn-edit">Edit</a>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Batalkan dan hapus pesanan ini?');">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo (int) $o['id']; ?>">
                      <button type="submit" class="btn-cancel">Batalkan</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<!-- Modal QR + Bayar / Cancel -->
<div id="qrFakeModal" class="qr-modal" onclick="closeQrModal(event)">
  <div class="qr-modal-card" onclick="event.stopPropagation()">
    <div style="font-size:11px;font-weight:800;color:#ff5722;letter-spacing:1px;">E-TICKET (SIMULASI)</div>
    <h3 id="qrModalCode" style="margin:4px 0 0;color:#222;">PCT-001</h3>
    <p id="qrModalMeta" style="margin:6px 0 0;font-size:12.5px;color:#666;"></p>

    <div class="fake-qr-frame"><div class="fake-qr-matrix"></div></div>
    <p id="qrModalPrompt" style="margin:0 0 14px;font-size:13px;font-weight:700;color:#ff5722;">
      silahkan lakukan pembayaran
    </p>

    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
      <form method="POST" id="payOrderForm" style="display:inline;">
        <input type="hidden" name="action" value="pay">
        <input type="hidden" name="id" id="payOrderId" value="">
        <button type="submit" id="payOrderBtn" class="btn-qr">Lakukan Pembayaran</button>
      </form>
      <button type="button" class="btn-edit" onclick="closeQrModal()">Close</button>
    </div>
  </div>
</div>

<script>
  function openModal(src) {
    document.getElementById("modalImg").src = src;
    document.getElementById("imageModal").style.display = "flex";
  }
  function closeModal() {
    document.getElementById("imageModal").style.display = "none";
  }

  const paketSelect = document.getElementById("paket");
  const qtyInput    = document.getElementById("jumlah");
  const addonSelect = document.getElementById("addon");
  const fmt         = (n) => "Rp " + Number(n || 0).toLocaleString("id-ID");

  function syncSummary() {
    const opt  = paketSelect.options[paketSelect.selectedIndex];
    const unit = Number(opt.dataset.price || 0);
    const qty  = Math.max(1, Number(qtyInput.value || 1));
    const add  = Number(addonSelect.value || 0);
    document.getElementById("sumPaket").textContent  = opt.value;
    document.getElementById("sumJumlah").textContent = qty;
    document.getElementById("sumAddon").textContent  = fmt(add);
    document.getElementById("sumTotal").textContent  = fmt(unit * qty + add);
  }

  const ticketCards = document.querySelectorAll(".ticket-card");
  function syncCardsFromSelect() {
    ticketCards.forEach((card) => {
      const active = card.dataset.paket === paketSelect.value;
      card.classList.toggle("selected", active);
      card.querySelector(".ticket-btn").textContent = active ? "Terpilih" : "Pilih Paket";
    });
  }

  ticketCards.forEach((card) => {
    const choose = () => {
      paketSelect.value = card.dataset.paket;
      syncCardsFromSelect();
      syncSummary();
      document.getElementById("forum-section").scrollIntoView({ behavior: "smooth", block: "start" });
    };
    card.addEventListener("click", choose);
    card.querySelector(".ticket-btn").addEventListener("click", (e) => {
      e.stopPropagation();
      choose();
    });
  });

  paketSelect.addEventListener("change", () => { syncCardsFromSelect(); syncSummary(); });
  qtyInput.addEventListener("input", syncSummary);
  addonSelect.addEventListener("change", syncSummary);
  syncCardsFromSelect();
  syncSummary();

  function openQrModalFromData(data) {
    const isPaid = data.paid === "1" || data.paid === 1 || data.paid === true;
    document.getElementById("qrModalCode").textContent = data.code || "PCT-001";
    document.getElementById("qrModalMeta").textContent = data.meta || "";
    document.getElementById("payOrderId").value = data.id || "";

    const promptEl = document.getElementById("qrModalPrompt");
    const payBtn   = document.getElementById("payOrderBtn");

    if (isPaid) {
      promptEl.textContent = "Pembayaran sudah lunas.";
      promptEl.style.color = "#15803d";
      payBtn.style.display = "none";
    } else {
      promptEl.textContent = "silahkan lakukan pembayaran";
      promptEl.style.color = "#ff5722";
      payBtn.style.display = "inline-flex";
    }

    document.getElementById("qrFakeModal").classList.add("open");
  }

  function openQrModal(btn) {
    openQrModalFromData({
      id: btn.dataset.id,
      code: btn.dataset.code,
      meta: btn.dataset.meta,
      paid: btn.dataset.paid
    });
  }

  function closeQrModal(e) {
    if (e && e.target && e.target.id !== "qrFakeModal") return;
    document.getElementById("qrFakeModal").classList.remove("open");
  }

  const autoOpenId = <?php echo $openQrId; ?>;
  if (autoOpenId > 0) {
    const targetBtn = document.querySelector(`.btn-qr[data-id="${autoOpenId}"]`);
    if (targetBtn) openQrModal(targetBtn);
  }
</script>
</body>
</html>