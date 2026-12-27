<?php
require_once __DIR__ . '/koneksi.php';

$errors = [];
$success = null;
$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$hargaPaket = [
    'Open Trip Pendakian Sehari' => ['tipe' => 'orang', 'harga' => 275000],
    'Open Trip Camping' => ['tipe' => 'orang', 'harga' => 475000],
    'Private Pendakian Sehari' => ['tipe' => 'grup', 'harga' => 1200000, 'tambahan' => 200000],
    'Private Camping' => ['tipe' => 'grup', 'harga' => 1900000, 'tambahan' => 350000],
];
$hargaPorter = 150000;

function hitungBiaya($paket, $jumlahPeserta, $jumlahPorter, $hargaPaket, $hargaPorter) {
    if (!isset($hargaPaket[$paket]) || $jumlahPeserta < 1) return 0;
    $paketData = $hargaPaket[$paket];
    $total = $paketData['tipe'] === 'orang'
        ? $paketData['harga'] * $jumlahPeserta
        : $paketData['harga'] + max(0, $jumlahPeserta - 4) * $paketData['tambahan'];
    $total += $jumlahPorter * $hargaPorter;
    return $total;
}

$old = [
    'paket' => isset($_GET['paket']) && isset($hargaPaket[urldecode($_GET['paket'])])
        ? urldecode($_GET['paket'])
        : 'Open Trip Pendakian Sehari',
    'tanggal_mulai' => '',
    'nama_pemesan' => '',
    'no_whatsapp' => '',
    'pengalaman' => 'Pemula / belum pernah mendaki',
    'peserta' => ['', ''],
    'porter' => false,
    'jumlah_porter' => 1,
    'catatan' => '',
];

if ($editId > 0) {
    $stmtEdit = mysqli_prepare($db, 'SELECT * FROM pemesanan WHERE id = ?');
    mysqli_stmt_bind_param($stmtEdit, 'i', $editId);
    mysqli_stmt_execute($stmtEdit);
    $resultEdit = mysqli_stmt_get_result($stmtEdit);
    $recordEdit = mysqli_fetch_assoc($resultEdit);
    mysqli_stmt_close($stmtEdit);

    if ($recordEdit) {
        $old = [
            'paket' => $recordEdit['paket'],
            'tanggal_mulai' => $recordEdit['tanggal_mulai'],
            'nama_pemesan' => $recordEdit['nama_pemesan'],
            'no_whatsapp' => $recordEdit['no_whatsapp'],
            'pengalaman' => $recordEdit['pengalaman'],
            'peserta' => [],
            'porter' => ((int) $recordEdit['jumlah_porter'] > 0),
            'jumlah_porter' => (int) $recordEdit['jumlah_porter'] ?: 1,
            'catatan' => $recordEdit['catatan'] ?? '',
        ];
        $stmtPeserta = mysqli_prepare($db, 'SELECT nama_peserta FROM peserta_pemesanan WHERE pemesanan_id = ? ORDER BY id');
        mysqli_stmt_bind_param($stmtPeserta, 'i', $editId);
        mysqli_stmt_execute($stmtPeserta);
        $resultPeserta = mysqli_stmt_get_result($stmtPeserta);
        while ($pesertaRow = mysqli_fetch_assoc($resultPeserta)) {
            $old['peserta'][] = $pesertaRow['nama_peserta'];
        }
        mysqli_stmt_close($stmtPeserta);
        if (!$old['peserta']) $old['peserta'] = [''];
    } else {
        $editId = 0;
        $errors[] = 'Pesanan yang ingin diedit tidak ditemukan.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $editId = (int) ($_POST['edit_id'] ?? 0);
    $old['paket'] = trim($_POST['paket'] ?? '');
    $old['tanggal_mulai'] = trim($_POST['tanggal_mulai'] ?? '');
    $old['nama_pemesan'] = trim($_POST['nama_pemesan'] ?? '');
    $old['no_whatsapp'] = trim($_POST['no_whatsapp'] ?? '');
    $old['pengalaman'] = trim($_POST['pengalaman'] ?? '');
    $old['peserta'] = array_map('trim', $_POST['peserta'] ?? []);
    $old['porter'] = isset($_POST['porter']);
    $old['jumlah_porter'] = (int) ($_POST['jumlah_porter'] ?? 1);
    $old['catatan'] = trim($_POST['catatan'] ?? '');

    $paketList = [
        'Open Trip Pendakian Sehari',
        'Open Trip Camping',
        'Private Pendakian Sehari',
        'Private Camping',
    ];
    $pengalamanList = [
        'Pemula / belum pernah mendaki',
        'Pernah mendaki 1-2 kali',
        'Sudah berpengalaman',
    ];

    if (!in_array($old['paket'], $paketList, true)) {
        $errors[] = 'Paket pendakian tidak valid.';
    }

    $tanggal = DateTime::createFromFormat('Y-m-d', $old['tanggal_mulai']);
    $tanggalValid = $tanggal && $tanggal->format('Y-m-d') === $old['tanggal_mulai'];
    if (!$tanggalValid) {
        $errors[] = 'Tanggal mulai wajib diisi dengan format yang valid.';
    } elseif ($old['tanggal_mulai'] < date('Y-m-d')) {
        $errors[] = 'Tanggal mulai tidak boleh sebelum hari ini.';
    }

    if ($old['nama_pemesan'] === '' || mb_strlen($old['nama_pemesan']) > 100) {
        $errors[] = 'Nama pemesan wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^(?:08|\+62)[0-9]{8,13}$/', $old['no_whatsapp'])) {
        $errors[] = 'Nomor WhatsApp harus diawali 08 atau +62.';
    }
    if (!in_array($old['pengalaman'], $pengalamanList, true)) {
        $errors[] = 'Pengalaman mendaki tidak valid.';
    }

    $peserta = array_values(array_filter($old['peserta'], static fn ($nama) => $nama !== ''));
    if (count($peserta) < 1) {
        $errors[] = 'Minimal satu nama peserta wajib diisi.';
    }
    if (count($peserta) > 20) {
        $errors[] = 'Jumlah peserta maksimal 20 orang.';
    }
    foreach ($peserta as $namaPeserta) {
        if (mb_strlen($namaPeserta) > 100) {
            $errors[] = 'Nama peserta maksimal 100 karakter.';
            break;
        }
    }

    if ($old['porter'] && ($old['jumlah_porter'] < 1 || $old['jumlah_porter'] > 5)) {
        $errors[] = 'Jumlah porter harus antara 1 sampai 5.';
    }
    if (!$old['porter']) {
        $old['jumlah_porter'] = 0;
    }
    if (mb_strlen($old['catatan']) > 1000) {
        $errors[] = 'Catatan maksimal 1000 karakter.';
    }

    if (!$errors) {
        mysqli_begin_transaction($db);
        $jumlahPeserta = count($peserta);
        $totalHarga = hitungBiaya($old['paket'], $jumlahPeserta, $old['jumlah_porter'], $hargaPaket, $hargaPorter);

        if ($editId > 0) {
            $sqlPemesanan = 'UPDATE pemesanan SET paket=?, tanggal_mulai=?, nama_pemesan=?, no_whatsapp=?,
                pengalaman=?, jumlah_peserta=?, jumlah_porter=?, total_harga=?, catatan=? WHERE id=?';
        } else {
            $sqlPemesanan = 'INSERT INTO pemesanan
                (paket, tanggal_mulai, nama_pemesan, no_whatsapp, pengalaman, jumlah_peserta, jumlah_porter, total_harga, catatan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
        }
        $stmtPemesanan = mysqli_prepare($db, $sqlPemesanan);

        if (!$stmtPemesanan) {
            $errors[] = 'Pemesanan gagal disiapkan.';
        } else {
            if ($editId > 0) {
                mysqli_stmt_bind_param(
                    $stmtPemesanan,
                    'sssssiidsi',
                    $old['paket'],
                    $old['tanggal_mulai'],
                    $old['nama_pemesan'],
                    $old['no_whatsapp'],
                    $old['pengalaman'],
                    $jumlahPeserta,
                    $old['jumlah_porter'],
                    $totalHarga,
                    $old['catatan'],
                    $editId
                );
            } else {
                mysqli_stmt_bind_param(
                    $stmtPemesanan,
                    'sssssiids',
                    $old['paket'],
                    $old['tanggal_mulai'],
                    $old['nama_pemesan'],
                    $old['no_whatsapp'],
                    $old['pengalaman'],
                    $jumlahPeserta,
                    $old['jumlah_porter'],
                    $totalHarga,
                    $old['catatan']
                );
            }

            if (!mysqli_stmt_execute($stmtPemesanan)) {
                $errors[] = 'Pemesanan gagal disimpan.';
            } else {
                $pemesananId = $editId > 0 ? $editId : mysqli_insert_id($db);
                if ($editId > 0) {
                    $deletePeserta = mysqli_prepare($db, 'DELETE FROM peserta_pemesanan WHERE pemesanan_id=?');
                    mysqli_stmt_bind_param($deletePeserta, 'i', $pemesananId);
                    if (!mysqli_stmt_execute($deletePeserta)) {
                        $errors[] = 'Peserta lama gagal diperbarui.';
                    }
                    mysqli_stmt_close($deletePeserta);
                }
                $sqlPeserta = 'INSERT INTO peserta_pemesanan (pemesanan_id, nama_peserta) VALUES (?, ?)';
                $stmtPeserta = mysqli_prepare($db, $sqlPeserta);

                if (!$stmtPeserta) {
                    $errors[] = 'Data peserta gagal disiapkan.';
                } else {
                    foreach ($peserta as $namaPeserta) {
                        mysqli_stmt_bind_param($stmtPeserta, 'is', $pemesananId, $namaPeserta);
                        if (!mysqli_stmt_execute($stmtPeserta)) {
                            $errors[] = 'Data peserta gagal disimpan.';
                            break;
                        }
                    }
                }

                if (!empty($errors)) {
                    if (isset($stmtPeserta)) {
                        mysqli_stmt_close($stmtPeserta);
                    }
                    mysqli_rollback($db);
                } else {
                    mysqli_commit($db);
                    $success = $pemesananId;
                    $old = [
                        'paket' => 'Open Trip Pendakian Sehari',
                        'tanggal_mulai' => '',
                        'nama_pemesan' => '',
                        'no_whatsapp' => '',
                        'pengalaman' => 'Pemula / belum pernah mendaki',
                        'peserta' => ['', ''],
                        'porter' => false,
                        'jumlah_porter' => 1,
                        'catatan' => '',
                    ];
                }
            }
            mysqli_stmt_close($stmtPemesanan);
        }

        if (!empty($errors)) {
            mysqli_rollback($db);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Form pemesanan guide Gunung Tampomas.">
    <title>Booking Guide Tampomas</title>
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
            <a class="back-link" href="index.html#paket">&larr; Daftar paket</a>
            <a class="back-link" href="pesanan.php">Daftar pesanan</a>
        </div>
    </header>

    <main class="booking-main container">
        <div class="booking-title">
            <p class="eyebrow dark">Pemesanan guide Tampomas</p>
            <h1>Rencanakan pendakianmu.</h1>
            <p>Lengkapi data pemesanan. Data akan disimpan ke database dan dapat dikonfirmasi melalui WhatsApp.</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <?php echo $editId > 0 ? 'Pemesanan berhasil diperbarui' : 'Pemesanan berhasil disimpan'; ?>
                dengan nomor <strong>#<?php echo $success; ?></strong>.
                Silakan konfirmasi melalui WhatsApp basecamp.
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Periksa kembali data berikut:</strong>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="order-layout" method="post" action="booking.php<?php echo $editId > 0 ? '?edit=' . $editId : ''; ?>">
            <input type="hidden" name="edit_id" value="<?php echo $editId; ?>">
            <div class="order-fields">
                <section class="form-section">
                    <div class="form-section-heading"><span>01</span><h2>Pilih paket & tanggal</h2></div>
                    <div class="form-field mb-3">
                        <label for="paket">Paket pendakian</label>
                        <select class="form-select" id="paket" name="paket" required>
                            <?php
                            $paketOptions = [
                                'Open Trip Pendakian Sehari',
                                'Open Trip Camping',
                                'Private Pendakian Sehari',
                                'Private Camping',
                            ];
                            foreach ($paketOptions as $paketOption):
                            ?>
                                <option value="<?php echo htmlspecialchars($paketOption, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $old['paket'] === $paketOption ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($paketOption, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field mb-3">
                        <label for="tanggal_mulai">Tanggal mulai</label>
                        <input class="form-control" id="tanggal_mulai" name="tanggal_mulai" type="date" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($old['tanggal_mulai'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        <span class="field-hint">Jadwal keberangkatan tetap perlu dikonfirmasi dengan basecamp.</span>
                    </div>
                </section>

                <section class="form-section">
                    <div class="form-section-heading"><span>02</span><h2>Data pemesan</h2></div>
                    <div class="form-row">
                        <div class="form-field mb-3">
                            <label for="nama_pemesan">Nama pemesan</label>
                            <input class="form-control" id="nama_pemesan" name="nama_pemesan" type="text" maxlength="100" autocomplete="name" placeholder="Nama lengkap" value="<?php echo htmlspecialchars($old['nama_pemesan'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="form-field mb-3">
                            <label for="no_whatsapp">Nomor WhatsApp pemesan</label>
                            <input class="form-control" id="no_whatsapp" name="no_whatsapp" type="tel" maxlength="20" autocomplete="tel" placeholder="08xxxxxxxxxx" value="<?php echo htmlspecialchars($old['no_whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    <div class="form-field mb-3">
                        <label for="pengalaman">Pengalaman mendaki</label>
                        <select class="form-select" id="pengalaman" name="pengalaman" required>
                            <?php foreach (['Pemula / belum pernah mendaki', 'Pernah mendaki 1-2 kali', 'Sudah berpengalaman'] as $pengalaman): ?>
                                <option value="<?php echo htmlspecialchars($pengalaman, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $old['pengalaman'] === $pengalaman ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pengalaman, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </section>

                <section class="form-section">
                    <div class="form-section-heading"><span>03</span><h2>Nama peserta</h2></div>
                    <p class="section-help">Masukkan nama semua peserta yang ikut, termasuk pemesan.</p>
                    <div class="participant-list" id="participant-list">
                        <?php foreach (array_pad($old['peserta'], 2, '') as $index => $namaPeserta): ?>
                            <div class="participant-row">
                                <label for="participant-<?php echo $index + 1; ?>">Peserta <?php echo $index + 1; ?></label>
                                <input id="participant-<?php echo $index + 1; ?>" name="peserta[]" type="text" maxlength="100" placeholder="Nama lengkap" value="<?php echo htmlspecialchars($namaPeserta, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if ($index >= 2): ?>
                                    <button type="button" class="remove-participant">Hapus</button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="add-participant" id="add-participant">+ Tambah peserta</button>
                </section>

                <section class="form-section">
                    <div class="form-section-heading"><span>04</span><h2>Perlengkapan tambahan</h2></div>
                    <label class="porter-toggle" for="porter">
                        <input id="porter" name="porter" type="checkbox" <?php echo $old['porter'] ? 'checked' : ''; ?>>
                        <span><strong>Tanyakan jasa porter</strong><small>Biaya dan ketersediaan porter dikonfirmasi basecamp.</small></span>
                    </label>
                    <div class="form-field porter-count-field">
                        <label for="jumlah_porter">Jumlah porter <span>(jika diperlukan)</span></label>
                        <input class="form-control" id="jumlah_porter" name="jumlah_porter" type="number" min="1" max="5" value="<?php echo (int) $old['jumlah_porter']; ?>">
                    </div>
                    <div class="form-field">
                        <label for="catatan">Catatan untuk guide <span>(opsional)</span></label>
                        <textarea class="form-control" id="catatan" name="catatan" maxlength="1000" rows="3" placeholder="Alergi, kebutuhan khusus, atau pertanyaan paket"><?php echo htmlspecialchars($old['catatan'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </section>
            </div>

            <aside class="order-summary">
                <p class="summary-kicker">LANGKAH BERIKUTNYA</p>
                <h2><?php echo $editId > 0 ? 'Perbarui pesanan' : 'Simpan & konfirmasi'; ?></h2>
                <p class="summary-duration">Pemesanan akan tersimpan ke database sebelum dikonfirmasi oleh basecamp.</p>
                <div class="summary-line"><span>Basecamp</span><strong>Via Cibeureum</strong></div>
                <div class="summary-line"><span>WhatsApp</span><strong>0818-0980-7475</strong></div>
                <div class="summary-line"><span>Estimasi biaya</span><strong id="estimasi-biaya">Rp 0</strong></div>
                <button class="booking-submit btn btn-success" type="submit"><?php echo $editId > 0 ? 'Simpan perubahan' : 'Simpan pemesanan'; ?> <span aria-hidden="true">&rarr;</span></button>
                <?php
                $whatsappText = 'Halo Basecamp Tampomas, saya ingin konfirmasi pemesanan.';
                if ($success) {
                    $whatsappText = 'Halo Basecamp Tampomas, saya sudah menyimpan pemesanan #' . $success . ' dan ingin dikonfirmasi.';
                }
                ?>
                <p class="form-status">Permintaan menunggu konfirmasi basecamp. Tidak ada pembayaran online.</p>
                <a class="summary-contact" href="tel:+6281809807475">Telepon basecamp: 0818-0980-7475</a>
            </aside>
        </form>
    </main>

    <footer class="booking-footer">
        <span>TAMPOMAS / OPEN TRIP</span>
        <a href="https://maps.app.goo.gl/jqfVbo1FiS6jEmNEA" target="_blank" rel="noopener noreferrer">Basecamp via Cibeureum &middot; Google Maps &nearr;</a>
    </footer>

    <script>
    (function () {
        const list = document.getElementById('participant-list');
        const addButton = document.getElementById('add-participant');
        const porter = document.getElementById('porter');
        const porterCount = document.getElementById('jumlah_porter');
        const paket = document.getElementById('paket');
        const estimasi = document.getElementById('estimasi-biaya');
        const form = document.querySelector('.order-layout');
        const submitButton = form.querySelector('.booking-submit');
        const harga = {
            'Open Trip Pendakian Sehari': { tipe: 'orang', harga: 275000, tambahan: 0 },
            'Open Trip Camping': { tipe: 'orang', harga: 475000, tambahan: 0 },
            'Private Pendakian Sehari': { tipe: 'grup', harga: 1200000, tambahan: 200000 },
            'Private Camping': { tipe: 'grup', harga: 1900000, tambahan: 350000 }
        };

        function updateEstimasi() {
            const pesertaCount = Math.max(1, Array.from(list.querySelectorAll('.participant-row input'))
                .filter((input) => input.value.trim() !== '').length);
            const data = harga[paket.value];
            let total = data.tipe === 'orang'
                ? data.harga * pesertaCount
                : data.harga + Math.max(0, pesertaCount - 4) * data.tambahan;
            if (porter.checked) total += (parseInt(porterCount.value, 10) || 0) * 150000;
            estimasi.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        function updateParticipants() {
            const rows = list.querySelectorAll('.participant-row');
            rows.forEach((row, index) => {
                const label = row.querySelector('label');
                const input = row.querySelector('input');
                const remove = row.querySelector('.remove-participant');
                label.textContent = 'Peserta ' + (index + 1);
                label.setAttribute('for', 'participant-' + (index + 1));
                input.id = 'participant-' + (index + 1);
                if (index >= 2 && !remove) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'remove-participant';
                    button.textContent = 'Hapus';
                    row.appendChild(button);
                } else if (index < 2 && remove) {
                    remove.remove();
                }
            });
            addButton.disabled = rows.length >= 20;
            updateEstimasi();
        }

        addButton.addEventListener('click', function () {
            if (list.querySelectorAll('.participant-row').length >= 20) return;
            const row = document.createElement('div');
            row.className = 'participant-row';
            row.innerHTML = '<label>Peserta</label><input name="peserta[]" type="text" maxlength="100" placeholder="Nama lengkap"><button type="button" class="remove-participant">Hapus</button>';
            list.appendChild(row);
            updateParticipants();
        });

        list.addEventListener('click', function (event) {
            if (event.target.classList.contains('remove-participant')) {
                event.target.closest('.participant-row').remove();
                updateParticipants();
            }
        });

        function updatePorter() {
            porterCount.disabled = !porter.checked;
            updateEstimasi();
        }
        porter.addEventListener('change', updatePorter);
        porterCount.addEventListener('change', updateEstimasi);
        paket.addEventListener('change', updateEstimasi);
        list.addEventListener('input', updateEstimasi);
        updatePorter();
        updateParticipants();
        updateEstimasi();

        form.addEventListener('submit', function () {
            submitButton.disabled = true;
            submitButton.innerHTML = 'Memproses pemesanan <span aria-hidden="true">•••</span>';
        });
    }());
    </script>
</body>
</html>
