<?php
session_start();

function oldValue($key, $default = '') {
    return isset($_SESSION['old_input'][$key]) ? htmlspecialchars((string) $_SESSION['old_input'][$key], ENT_QUOTES, 'UTF-8') : $default;
}

$errors = $_SESSION['form_errors'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['old_input']);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071a33">
    <title>Formulir PPDB | SMK PGRI 2 Ponorogo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css?v=20261205" rel="stylesheet">
</head>
<body class="form-page">
    <nav class="navbar site-navbar form-navbar">
        <div class="container">
            <a class="navbar-brand school-brand" href="index.php" aria-label="SMK PGRI 2 Ponorogo - Beranda">
                <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="brand-copy"><strong>SMK PGRI 2</strong><small>PONOROGO</small></span>
            </a>
            <a href="index.php" class="form-back-link"><i class="bi bi-arrow-left"></i><span>Kembali ke beranda</span></a>
        </div>
    </nav>

    <main class="form-main">
        <div class="container">
            <div class="form-intro reveal">
                <div>
                    <span class="section-kicker">PENERIMAAN PESERTA DIDIK BARU</span>
                    <h1>Formulir Pendaftaran<br><em>Siswa Baru.</em></h1>
                    <p>Lengkapi data dengan teliti. Informasi ini digunakan untuk proses pendaftaranmu.</p>
                </div>
                <div class="form-intro-mark"><i class="bi bi-file-earmark-person"></i><span>PPDB<br>SMK PGRI 2</span></div>
            </div>

            <div class="form-progress reveal" aria-label="Tahapan pengisian formulir">
                <div class="progress-step is-active"><span>01</span><div><strong>Data diri</strong><small>Identitas calon siswa</small></div></div>
                <span class="progress-line"></span>
                <div class="progress-step"><span>02</span><div><strong>Periksa data</strong><small>Konfirmasi informasi</small></div></div>
                <span class="progress-line"></span>
                <div class="progress-step"><span>03</span><div><strong>Selesai</strong><small>Pendaftaran terkirim</small></div></div>
            </div>

            <?php if ($errors): ?>
                <div class="alert form-alert reveal" role="alert">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <div><strong>Periksa kembali data Anda</strong>
                        <ul class="mb-0 mt-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4 align-items-start">
                <div class="col-lg-8">
                    <form id="formPendaftaran" action="proses_pendaftaran.php" method="post" novalidate>
                        <div class="application-form">
                            <section class="form-section reveal">
                                <div class="form-section-heading">
                                    <span class="section-index">A</span>
                                    <div><h2>Data pribadi</h2><p>Kenali dirimu melalui informasi berikut.</p></div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-7">
                                        <label for="nama_lengkap" class="form-label">Nama lengkap <span>*</span></label>
                                        <div class="input-with-icon"><i class="bi bi-person"></i><input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="100" required autocomplete="name" placeholder="Sesuai dokumen resmi" value="<?php echo oldValue('nama_lengkap'); ?>"></div>
                                        <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                                    </div>
                                    <div class="col-md-5">
                                        <label for="nisn" class="form-label">NISN <span>*</span></label>
                                        <div class="input-with-icon"><i class="bi bi-hash"></i><input type="text" class="form-control" id="nisn" name="nisn" maxlength="10" inputmode="numeric" pattern="[0-9]{10}" required placeholder="10 digit angka" value="<?php echo oldValue('nisn'); ?>"></div>
                                        <div id="nisnFeedback" class="field-help">Masukkan tepat 10 digit angka.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="tempat_lahir" class="form-label">Tempat lahir <span>*</span></label>
                                        <div class="input-with-icon"><i class="bi bi-geo-alt"></i><input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" maxlength="50" required placeholder="Contoh: Ponorogo" value="<?php echo oldValue('tempat_lahir'); ?>"></div>
                                        <div class="invalid-feedback">Tempat lahir wajib diisi.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="tanggal_lahir" class="form-label">Tanggal lahir <span>*</span></label>
                                        <div class="input-with-icon"><i class="bi bi-calendar3"></i><input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" required value="<?php echo oldValue('tanggal_lahir'); ?>"></div>
                                        <div class="invalid-feedback">Tanggal lahir wajib diisi dan harus valid.</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label d-block">Jenis kelamin <span>*</span></label>
                                        <?php $jenisKelamin = oldValue('jenis_kelamin'); ?>
                                        <div class="gender-options">
                                            <label class="gender-card" for="lk">
                                                <input class="form-check-input" type="radio" name="jenis_kelamin" id="lk" value="Laki-laki" required <?php echo $jenisKelamin === 'Laki-laki' ? 'checked' : ''; ?>>
                                                <span class="gender-icon"><i class="bi bi-person-standing"></i></span><span><strong>Laki-laki</strong><small>Pilih jika sesuai</small></span>
                                            </label>
                                            <label class="gender-card" for="pr">
                                                <input class="form-check-input" type="radio" name="jenis_kelamin" id="pr" value="Perempuan" required <?php echo $jenisKelamin === 'Perempuan' ? 'checked' : ''; ?>>
                                                <span class="gender-icon"><i class="bi bi-person-standing-dress"></i></span><span><strong>Perempuan</strong><small>Pilih jika sesuai</small></span>
                                            </label>
                                        </div>
                                        <div class="invalid-feedback gender-feedback" id="genderFeedback"></div>
                                    </div>
                                </div>
                            </section>

                            <section class="form-section reveal">
                                <div class="form-section-heading">
                                    <span class="section-index">B</span>
                                    <div><h2>Kontak & sekolah</h2><p>Bagaimana kami dapat menghubungimu?</p></div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label for="alamat" class="form-label">Alamat lengkap <span>*</span></label>
                                        <div class="input-with-icon input-textarea"><i class="bi bi-geo"></i><textarea class="form-control" id="alamat" name="alamat" rows="3" required placeholder="Nama jalan, desa/kelurahan, kecamatan"><?php echo oldValue('alamat'); ?></textarea></div>
                                        <div class="invalid-feedback">Alamat lengkap wajib diisi.</div>
                                    </div>
                                    <div class="col-md-7">
                                        <label for="asal_sekolah" class="form-label">Asal sekolah <span>*</span></label>
                                        <div class="input-with-icon"><i class="bi bi-building"></i><input type="text" class="form-control" id="asal_sekolah" name="asal_sekolah" maxlength="100" required placeholder="Nama sekolah sebelumnya" value="<?php echo oldValue('asal_sekolah'); ?>"></div>
                                        <div class="invalid-feedback">Asal sekolah wajib diisi.</div>
                                    </div>
                                    <div class="col-md-5">
                                        <label for="no_hp" class="form-label">Nomor HP <span>*</span></label>
                                        <div class="input-with-icon"><i class="bi bi-phone"></i><input type="tel" class="form-control" id="no_hp" name="no_hp" maxlength="15" inputmode="numeric" pattern="[0-9]{10,15}" required autocomplete="tel" placeholder="10–15 digit angka" value="<?php echo oldValue('no_hp'); ?>"></div>
                                        <div class="invalid-feedback">Nomor HP harus 10 sampai 15 digit angka.</div>
                                    </div>
                                </div>
                            </section>

                            <section class="form-section form-section-last reveal">
                                <div class="form-section-heading">
                                    <span class="section-index">C</span>
                                    <div><h2>Pilihan jurusan</h2><p>Pilih bidang yang ingin kamu tekuni.</p></div>
                                </div>
                                <label for="jurusan" class="form-label">Program keahlian <span>*</span></label>
                                <div class="select-with-icon"><i class="bi bi-compass"></i>
                                    <select class="form-select" id="jurusan" name="jurusan" required>
                                        <?php $jurusan = oldValue('jurusan'); ?>
                                        <option value="">Pilih jurusan pilihanmu</option>
                                        <option value="RPL" <?php echo $jurusan === 'RPL' ? 'selected' : ''; ?>>RPL — Rekayasa Perangkat Lunak</option>
                                        <option value="TKJ" <?php echo $jurusan === 'TKJ' ? 'selected' : ''; ?>>TKJ — Teknik Komputer dan Jaringan</option>
                                    </select>
                                </div>
                                <div class="invalid-feedback">Pilih salah satu jurusan.</div>
                                <div class="major-helper"><i class="bi bi-lightbulb"></i><span>Masih ragu? Pelajari <a href="index.php#informasi-jurusan">informasi program keahlian</a> sebelum memilih.</span></div>
                            </section>

                            <div class="form-actions">
                                <a href="index.php" class="btn btn-form-back"><i class="bi bi-arrow-left"></i> Kembali</a>
                                <button type="submit" class="btn btn-brand btn-lg">Periksa Data <i class="bi bi-arrow-right"></i></button>
                            </div>
                            <p class="form-privacy"><i class="bi bi-lock"></i> Informasi yang kamu kirim digunakan untuk keperluan pendaftaran.</p>
                        </div>
                    </form>
                </div>

                <div class="col-lg-4">
                    <aside class="form-aside reveal reveal-delay">
                        <div class="preview-card">
                            <div class="preview-topline"><span>PRATINJAU CALON SISWA</span><i class="bi bi-three-dots"></i></div>
                            <div class="preview-avatar"><i class="bi bi-person-fill"></i></div>
                            <h3 id="previewNama">Nama Calon Siswa</h3>
                            <p class="preview-caption">Pendaftar baru · SMK PGRI 2 Ponorogo</p>
                            <div class="preview-divider"></div>
                            <span class="preview-overline">PROGRAM PILIHAN</span>
                            <div id="jurusanInfo" class="jurusan-info">Jurusan yang kamu pilih akan ditampilkan di sini.</div>
                        </div>
                        <div class="aside-note">
                            <span class="aside-note-icon"><i class="bi bi-check2-circle"></i></span>
                            <div><strong>Siapkan data dengan benar</strong><p>Gunakan data sesuai dokumen resmi agar proses pendaftaran berjalan lancar.</p></div>
                        </div>
                        <div class="aside-contact"><i class="bi bi-chat-dots"></i><span>Ada kendala saat mengisi?<br><a href="index.php#kontak">Lihat informasi sekolah</a></span></div>
                    </aside>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade confirm-modal" id="konfirmasiModal" tabindex="-1" aria-labelledby="konfirmasiModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="modal-title-wrap">
                        <span class="modal-check"><i class="bi bi-check2"></i></span>
                        <div><span class="modal-kicker">SELANGKAH LAGI</span><h2 class="modal-title" id="konfirmasiModalLabel">Periksa pendaftaranmu</h2></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="modal-intro">Pastikan semua informasi sudah tepat sebelum dikirim. Data yang benar membantu proses pendaftaran berjalan lancar.</p>
                    <div class="confirm-grid" id="confirmGrid" aria-live="polite"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-form-back" data-bs-dismiss="modal"><i class="bi bi-arrow-left"></i> Kembali Periksa</button>
                    <button type="button" class="btn btn-brand" id="setujuKirim">Ya, Kirim Pendaftaran <i class="bi bi-send"></i></button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js?v=20261205"></script>
</body>
</html>
