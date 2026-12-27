<?php
require_once __DIR__ . '/koneksi.php';

$pesan = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = mysqli_prepare($db, 'DELETE FROM pemesanan WHERE id=?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = 'Pesanan #' . $id . ' berhasil dihapus.';
        } else {
            $error = 'Pesanan gagal dihapus.';
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = 'ID pesanan tidak valid.';
    }
}

$result = mysqli_query(
    $db,
    'SELECT p.*, COUNT(pp.id) AS jumlah_peserta_db
     FROM pemesanan p
     LEFT JOIN peserta_pemesanan pp ON pp.pemesanan_id=p.id
     GROUP BY p.id
     ORDER BY p.dibuat_pada DESC'
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pesanan Tampomas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body class="booking-page">
    <header class="booking-header" id="booking-top">
        <a class="brand" href="index.html">TAMPOMAS <span>/ OPEN TRIP</span></a>
        <div class="booking-header-actions">
            <a class="back-link" href="index.html#paket">Daftar paket</a>
            <a class="back-link" href="booking.php">Tambah pesanan</a>
        </div>
    </header>

    <main class="booking-main container pesanan-main">
        <div class="booking-title">
            <p class="eyebrow dark">Modifikasi pesanan</p>
            <h1>Daftar pemesanan.</h1>
            <p>Lihat semua pesanan, lalu gunakan tombol Edit atau Delete pada tiap baris.</p>
        </div>

        <?php if ($pesan): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="pesanan-toolbar">
            <label for="pesanan-search">Cari pesanan</label>
            <input id="pesanan-search" type="search" placeholder="Cari paket, nama, atau nomor pesanan">
            <span id="pesanan-count"></span>
        </div>

        <div class="table-responsive pesanan-table-wrap">
            <table class="table pesanan-table align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Paket</th>
                        <th>Tanggal</th>
                        <th>Pemesan</th>
                        <th>Peserta</th>
                        <th>Porter</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td data-label="ID">#<?php echo (int) $row['id']; ?></td>
                            <td data-label="Paket"><?php echo htmlspecialchars($row['paket'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td data-label="Tanggal"><?php echo htmlspecialchars(date('d-m-Y', strtotime($row['tanggal_mulai']))); ?></td>
                            <td data-label="Pemesan">
                                <strong><?php echo htmlspecialchars($row['nama_pemesan'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <small><?php echo htmlspecialchars($row['no_whatsapp'], ENT_QUOTES, 'UTF-8'); ?></small>
                            </td>
                            <td data-label="Peserta"><?php echo (int) $row['jumlah_peserta_db']; ?> orang</td>
                            <td data-label="Porter"><?php echo (int) $row['jumlah_porter'] === 0 ? '-' : (int) $row['jumlah_porter'] . ' orang'; ?></td>
                            <td data-label="Total">Rp <?php echo number_format((float) $row['total_harga'], 0, ',', '.'); ?></td>
                            <td data-label="Status"><span class="status-badge"><?php echo htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td data-label="Aksi">
                                <div class="table-actions">
                                    <a class="btn-edit" href="booking.php?edit=<?php echo (int) $row['id']; ?>">Edit</a>
                                    <form class="delete-form" method="post" action="pesanan.php">
                                        <input type="hidden" name="aksi" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $row['id']; ?>">
                                        <button type="button" class="btn-delete" data-order-id="<?php echo (int) $row['id']; ?>" data-order-name="<?php echo htmlspecialchars($row['nama_pemesan'], ENT_QUOTES, 'UTF-8'); ?>">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center py-4">Belum ada pesanan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <dialog class="delete-dialog" id="delete-dialog" aria-labelledby="delete-dialog-title">
        <div class="delete-dialog-inner">
            <div class="delete-dialog-icon" aria-hidden="true">!</div>
            <h2 id="delete-dialog-title">Hapus pesanan?</h2>
            <p id="delete-dialog-copy">Pesanan ini akan dihapus permanen dari daftar.</p>
            <div class="delete-dialog-actions">
                <button type="button" class="dialog-cancel" id="delete-cancel">Batal</button>
                <button type="button" class="dialog-confirm" id="delete-confirm">Ya, hapus</button>
            </div>
        </div>
    </dialog>

    <?php if ($pesan): ?>
        <div class="toast-notice" id="toast-notice" role="status"><?php echo htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <script>
    (function () {
        const dialog = document.getElementById('delete-dialog');
        const copy = document.getElementById('delete-dialog-copy');
        const cancel = document.getElementById('delete-cancel');
        const confirmButton = document.getElementById('delete-confirm');
        let pendingForm = null;

        document.querySelectorAll('.btn-delete').forEach(function (button) {
            button.addEventListener('click', function () {
                pendingForm = button.closest('.delete-form');
                const id = button.dataset.orderId;
                const name = button.dataset.orderName;
                copy.textContent = 'Pesanan #' + id + ' milik ' + name + ' akan dihapus permanen.';
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
                } else if (window.confirm(copy.textContent)) {
                    pendingForm.submit();
                }
            });
        });

        cancel.addEventListener('click', function () {
            pendingForm = null;
            dialog.close();
        });

        confirmButton.addEventListener('click', function () {
            if (pendingForm) pendingForm.submit();
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                pendingForm = null;
                dialog.close();
            }
        });

        const search = document.getElementById('pesanan-search');
        const rows = Array.from(document.querySelectorAll('.pesanan-table tbody tr'));
        const count = document.getElementById('pesanan-count');

        function filterRows() {
            const query = search.value.trim().toLowerCase();
            let visible = 0;
            rows.forEach(function (row) {
                if (!row.querySelector('.btn-delete')) return;
                const matches = row.textContent.toLowerCase().includes(query);
                row.hidden = !matches;
                if (matches) visible += 1;
            });
            count.textContent = visible + ' pesanan';
        }

        search.addEventListener('input', filterRows);
        filterRows();

        const toast = document.getElementById('toast-notice');
        if (toast) {
            setTimeout(function () { toast.remove(); }, 5000);
        }
    }());
    </script>
</body>
</html>
