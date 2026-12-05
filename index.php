<?php
session_start();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#071a33">
    <title>PPDB | SMK PGRI 2 Ponorogo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css?v=20261205-footer-admin" rel="stylesheet">
</head>
<body class="home-page">
    <nav class="navbar navbar-expand-lg site-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand school-brand" href="index.php" aria-label="SMK PGRI 2 Ponorogo - Beranda">
                <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                <span class="brand-copy"><strong>SMK PGRI 2</strong><small>PONOROGO</small></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item"><a class="nav-link active" href="#beranda">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="#informasi-jurusan">Informasi</a></li>
                    <li class="nav-item"><a class="nav-link" href="#alur-pendaftaran">Alur Pendaftaran</a></li>
                    <li class="nav-item"><a class="nav-link" href="#kontak">Kontak</a></li>
                    <li class="nav-item nav-cta"><a class="btn btn-brand" href="formulir.php">Daftar Sekarang <i class="bi bi-arrow-up-right"></i></a></li>
                </ul>
            </div>
        </div>
    </nav>

    <header id="beranda" class="hero-section">
        <div class="hero-glow hero-glow-one"></div>
        <div class="hero-glow hero-glow-two"></div>
        <div class="container hero-container">
            <div class="row align-items-center g-4">
                <div class="col-lg-6 hero-copy reveal">
                    <div class="hero-eyebrow"><span class="eyebrow-dot"></span>Penerimaan Peserta Didik Baru</div>
                    <h1>Mulai Masa Depanmu Bersama <span>SMK PGRI 2 Ponorogo.</span></h1>
                    <p class="hero-lead">Temukan potensi, kuasai keterampilan digital, dan siapkan langkahmu menuju dunia profesional.</p>
                    <div class="hero-actions">
                        <a href="formulir.php" class="btn btn-brand btn-lg">Mulai Pendaftaran <i class="bi bi-arrow-up-right"></i></a>
                        <a href="#informasi-jurusan" class="btn btn-quiet btn-lg"><span class="play-icon"><i class="bi bi-arrow-down"></i></span> Pelajari Lebih Lanjut</a>
                    </div>
                    <div class="hero-proof">
                        <div class="proof-avatar"><i class="bi bi-stars"></i></div>
                        <div><strong>Belajar untuk masa depan</strong><span>Kompetensi, karakter, dan pengalaman.</span></div>
                    </div>
                </div>
                <div class="col-lg-6 reveal reveal-delay">
                    <div class="hero-art" aria-label="Ilustrasi pembelajaran teknologi">
                        <div class="art-grid"></div>
                        <div class="art-orbit orbit-outer"></div>
                        <div class="art-orbit orbit-inner"></div>
                        <div class="art-center">
                            <div class="art-center-top"><span></span><span></span><span></span><small>future.skills</small></div>
                            <div class="art-code">
                                <span class="code-line code-muted">01&nbsp; &lt;future&gt;</span>
                                <span class="code-line"><i class="code-cyan">const</i> passion <b>=</b> <i class="code-yellow">"you"</i>;</span>
                                <span class="code-line"><i class="code-cyan">build</i>(skills, ideas);</span>
                                <span class="code-line code-muted">04&nbsp; &lt;/future&gt;</span>
                            </div>
                            <div class="art-center-footer"><i class="bi bi-lightning-charge-fill"></i> YOUR NEXT CHAPTER</div>
                        </div>
                        <div class="art-float art-float-top"><span class="art-float-icon"><i class="bi bi-code-slash"></i></span><span><small>PROGRAM KEAHLIAN</small><strong>RPL · TKJ</strong></span></div>
                        <div class="art-float art-float-bottom"><span class="art-float-icon cyan"><i class="bi bi-diagram-3-fill"></i></span><span><small>BEKAL MASA DEPAN</small><strong>Skills that matter</strong></span><i class="bi bi-arrow-up-right float-arrow"></i></div>
                        <span class="art-spark spark-one">✳</span><span class="art-spark spark-two">+</span>
                    </div>
                </div>
            </div>
            <div class="hero-bottomline">
                <span>JALAN MENUJU MASA DEPAN DIMULAI DI SINI</span>
                <a href="#informasi-jurusan">Jelajahi program keahlian <i class="bi bi-arrow-down-right"></i></a>
            </div>
        </div>
    </header>

    <main>
        <section id="informasi-jurusan" class="program-section section-space">
            <div class="container">
                <div class="section-heading row align-items-end reveal">
                    <div class="col-lg-7">
                        <span class="section-kicker">PILIH JALURMU</span>
                        <h2>Belajar hal yang<br><em>membuka peluang.</em></h2>
                    </div>
                    <div class="col-lg-5">
                        <p>Dua program keahlian, satu tujuan: membekali kamu dengan keterampilan yang relevan dan siap dikembangkan.</p>
                    </div>
                </div>
                <div class="program-grid">
                    <article class="program-card program-rpl reveal">
                        <div class="program-topline"><span class="program-symbol"><i class="bi bi-braces"></i></span><span class="program-number">01 / 02</span></div>
                        <div class="program-content">
                            <span class="program-label">KREATIF · DIGITAL · LOGIS</span>
                            <h3>Rekayasa Perangkat Lunak</h3>
                            <p>Ubah ide menjadi solusi digital. Pelajari pemrograman, pembuatan website, aplikasi, dan pengembangan perangkat lunak.</p>
                            <a class="program-link" href="formulir.php">Jelajahi RPL <i class="bi bi-arrow-up-right"></i></a>
                        </div>
                        <div class="program-decoration rpl-decoration"><span>&lt;/&gt;</span><i class="bi bi-braces-asterisk"></i></div>
                        <span class="program-code">RPL</span>
                    </article>
                    <article class="program-card program-tkj reveal reveal-delay">
                        <div class="program-topline"><span class="program-symbol"><i class="bi bi-router-fill"></i></span><span class="program-number">02 / 02</span></div>
                        <div class="program-content">
                            <span class="program-label">KONEKSI · SISTEM · JARINGAN</span>
                            <h3>Teknik Komputer dan Jaringan</h3>
                            <p>Bangun konektivitas masa kini. Pelajari jaringan komputer, perangkat keras, konfigurasi, dan administrasi server.</p>
                            <a class="program-link" href="formulir.php">Jelajahi TKJ <i class="bi bi-arrow-up-right"></i></a>
                        </div>
                        <div class="program-decoration tkj-decoration"><i class="bi bi-globe2"></i><span class="signal signal-one"></span><span class="signal signal-two"></span></div>
                        <span class="program-code">TKJ</span>
                    </article>
                </div>
            </div>
        </section>

        <section id="alur-pendaftaran" class="steps-section section-space">
            <div class="container">
                <div class="steps-heading reveal">
                    <span class="section-kicker">MUDAH DAN TERARAH</span>
                    <h2>Empat langkah menuju<br><em>babak berikutnya.</em></h2>
                    <p>Proses pendaftaran dirancang sederhana agar kamu bisa fokus menyiapkan masa depan.</p>
                </div>
                <div class="steps-track">
                    <article class="step-item reveal"><span class="step-number">01</span><span class="step-icon"><i class="bi bi-pencil-square"></i></span><h3>Isi formulir</h3><p>Lengkapi data diri, informasi sekolah, dan jurusan pilihanmu.</p></article>
                    <article class="step-item reveal reveal-delay"><span class="step-number">02</span><span class="step-icon"><i class="bi bi-card-checklist"></i></span><h3>Periksa data</h3><p>Pastikan kembali setiap informasi sudah benar sebelum dikirim.</p></article>
                    <article class="step-item reveal reveal-delay-2"><span class="step-number">03</span><span class="step-icon"><i class="bi bi-send"></i></span><h3>Kirim pendaftaran</h3><p>Setujui konfirmasi untuk mengirim formulir secara aman.</p></article>
                    <article class="step-item reveal reveal-delay-3"><span class="step-number">04</span><span class="step-icon"><i class="bi bi-patch-check"></i></span><h3>Lihat hasil</h3><p>Informasi pendaftaran tampil setelah data berhasil disimpan.</p></article>
                </div>
            </div>
        </section>

        <section class="cta-section">
            <div class="container">
                <div class="cta-panel reveal">
                    <div class="cta-decoration"><span></span><span></span><span></span></div>
                    <div class="cta-copy">
                        <span class="section-kicker">LANGKAH BESAR DIMULAI DARI SINI</span>
                        <h2>Siap Menjadi Bagian dari<br>SMK PGRI 2 Ponorogo?</h2>
                        <p>Isi formulir pendaftaran dan mulai perjalanan menuju masa depan yang kamu inginkan.</p>
                    </div>
                    <a href="formulir.php" class="btn btn-brand btn-lg">Daftar Sekarang <i class="bi bi-arrow-up-right"></i></a>
                </div>
            </div>
        </section>
    </main>

    <footer id="kontak" class="site-footer">
        <div class="container">
            <div class="footer-main">
                <div class="footer-school">
                    <a class="navbar-brand school-brand" href="index.php">
                        <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
                        <span class="brand-copy"><strong>SMK PGRI 2</strong><small>PONOROGO</small></span>
                    </a>
                    <p>Mendampingi generasi muda membangun kompetensi, karakter, dan masa depan.</p>
                </div>
                <div class="footer-links">
                    <span class="footer-heading">JELAJAHI</span>
                    <a href="#beranda">Beranda</a>
                    <a href="#informasi-jurusan">Program Keahlian</a>
                    <a href="#alur-pendaftaran">Alur Pendaftaran</a>
                </div>
                <div class="footer-links footer-contact">
                    <span class="footer-heading">INFORMASI</span>
                    <span><i class="bi bi-geo-alt"></i> Ponorogo, Jawa Timur</span>
                    <a href="formulir.php"><i class="bi bi-arrow-right-circle"></i> Informasi PPDB</a>
                </div>
                <div class="footer-action">
                    <span class="footer-heading">SIAP MELANGKAH?</span>
                    <a href="formulir.php">Mulai pendaftaran <i class="bi bi-arrow-up-right"></i></a>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; <?php echo date('Y'); ?> SMK PGRI 2 Ponorogo.</span>
                <span>Dibangun untuk langkah masa depan.</span>
                <a class="footer-admin-link" href="admin/login.php">Login Admin</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js?v=20261205"></script>
</body>
</html>
