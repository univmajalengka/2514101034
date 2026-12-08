<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran Siswa Baru | SMK Coding</title>
</head>
<body>
    <header>
        <h3>Formulir Pendaftaran Siswa Baru</h3>
    </header>

    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] === 'sukses'): ?>
            <p><strong>Pendaftaran berhasil.</strong></p>
        <?php elseif ($_GET['status'] === 'gagal'): ?>
            <p><strong>Pendaftaran gagal. Periksa kembali data Anda.</strong></p>
        <?php endif; ?>
    <?php endif; ?>

    <form action="proses-pendaftaran-2.php" method="POST">
        <fieldset>
            <legend>Data Pendaftaran</legend>

            <p>
                <label for="nama">Nama:</label>
                <input type="text" name="nama" id="nama" placeholder="Nama lengkap" required>
            </p>

            <p>
                <label for="alamat">Alamat:</label>
                <textarea name="alamat" id="alamat" required></textarea>
            </p>

            <p>
                <span>Jenis Kelamin:</span>
                <label>
                    <input type="radio" name="jenis_kelamin" id="jenis_kelamin_laki" value="laki-laki" required>
                    Laki-laki
                </label>
                <label>
                    <input type="radio" name="jenis_kelamin" id="jenis_kelamin_perempuan" value="perempuan" required>
                    Perempuan
                </label>
            </p>

            <p>
                <label for="agama">Agama:</label>
                <select name="agama" id="agama" required>
                    <option value="" selected disabled>Pilih agama</option>
                    <option value="Islam">Islam</option>
                    <option value="Kristen">Kristen</option>
                    <option value="Hindu">Hindu</option>
                    <option value="Budha">Budha</option>
                    <option value="Konghucu">Konghucu</option>
                </select>
            </p>

            <p>
                <label for="sekolah_asal">Sekolah Asal:</label>
                <input type="text" name="sekolah_asal" id="sekolah_asal" placeholder="Nama sekolah" required>
            </p>

            <p>
                <button type="submit" name="daftar">Daftar</button>
            </p>
        </fieldset>
    </form>
</body>
</html>
