<?php
session_start();
// Tampilkan penyebab error dengan jelas (hapus blok ini kalau sudah aman)
set_exception_handler(function ($ex) {
    http_response_code(500);
    echo '<div style="font:16px/1.6 sans-serif;max-width:640px;margin:48px auto;padding:20px;border:1px solid #c0392b;border-radius:10px">'
       . '<b>Web belum bisa membaca database.</b><br>' . htmlspecialchars($ex->getMessage())
       . '<ul><li>Pastikan MySQL sudah Start di XAMPP.</li>'
       . '<li>Pastikan database <code>dispendukcapil</code> sudah diimpor lewat phpMyAdmin.</li>'
       . '<li>Cek user dan password MySQL di config.php.</li></ul></div>';
    exit;
});
// Sesuaikan jika MySQL kamu memakai password
$pdo = new PDO('mysql:host=e7uun6.h.filess.io;port=3306;dbname=dispendukcapil_expectfish;charset=utf8mb4', 'dispendukcapil_expectfish', '10237a0fa7297ea0e9777b811dfa1237d5f83475', [ 
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
// Buat tabel pendukung otomatis jika belum ada (tidak perlu impor akun.sql manual)
$pdo->exec("CREATE TABLE IF NOT EXISTS akun (
    id_akun INT AUTO_INCREMENT PRIMARY KEY,
    nik CHAR(16) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_akun_penduduk FOREIGN KEY (nik) REFERENCES penduduk(nik) ON UPDATE CASCADE
) ENGINE=InnoDB");
$pdo->exec("CREATE TABLE IF NOT EXISTS laporan (
    id_laporan INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    kategori ENUM('Pengaduan', 'Saran', 'Pertanyaan') NOT NULL,
    isi TEXT NOT NULL,
    status ENUM('Baru', 'Dibaca') NOT NULL DEFAULT 'Baru',
    dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function nama_layanan_tampil($s) { return str_ireplace('Surat Keterangan Pindah WNI', 'Surat Keterangan Pindah', (string)$s); }
function syarat_layanan() {
    return [
        'LYN-001' => ['KK asli', 'Akta kelahiran atau surat keterangan lahir', 'Berusia 17 tahun atau sudah menikah'],
        'LYN-002' => ['Surat kehilangan dari kepolisian (jika hilang)', 'KTP-el yang rusak (jika rusak)', 'KK asli'],
        'LYN-003' => ['KTP-el lama', 'KK asli', 'Dokumen pendukung perubahan (akta, ijazah, atau surat nikah)'],
        'LYN-004' => ['Akta perkawinan atau surat nikah', 'KK lama', 'KTP-el pemohon'],
        'LYN-005' => ['Surat keterangan lahir dari rumah sakit atau bidan', 'KK dan KTP-el kedua orang tua', 'Buku nikah atau akta perkawinan orang tua'],
        'LYN-006' => ['Surat keterangan kematian', 'KK dan KTP-el almarhum', 'KTP-el pelapor'],
        'LYN-007' => ['Surat keterangan menikah dari KUA atau pemuka agama', 'KTP-el dan KK kedua mempelai', 'Pas foto berdampingan'],
        'LYN-008' => ['Putusan pengadilan yang berkekuatan hukum tetap', 'Akta perkawinan', 'KTP-el dan KK kedua pihak'],
        'LYN-009' => ['Akta kelahiran anak', 'KK', 'KTP-el kedua orang tua', 'Pas foto anak'],
        'LYN-010' => ['KK asli', 'KTP-el', 'Surat pengantar RT/RW dan kelurahan'],
    ];
}
function ico($n) {
    $p = ['moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
          'pin' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
          'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
          'info' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>',
          'list' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 9h6M9 13h6M9 17h4"/>',
          'search' => '<circle cx="11" cy="11" r="6"/><path d="m20 20-4-4"/>'];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[$n] . '</svg>';
}
function head($t, $a = '') {
    $n = ['index' => 'Beranda', 'layanan' => 'Layanan', 'panduan' => 'Panduan', 'cek_status' => 'Cek Status', 'tentang' => 'Tentang Kami', 'informasi' => 'Informasi & Bantuan', 'lapor' => 'Lapor'];
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($t) . ' | Dispendukcapil Kota Surabaya</title><script>try{document.documentElement.dataset.theme=localStorage.theme||""}catch(e){}</script><link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<div class="topbar"><span>PEMERINTAH KOTA SURABAYA</span><span>PELAYANAN ADMINISTRASI KEPENDUDUKAN</span></div>';
    echo '<header class="nav"><a class="brand" href="index.php?page=index"><b>D</b><span>DISPENDUKCAPIL<small>Kota Surabaya</small></span></a><nav>';
    foreach ($n as $k => $v) echo '<a href="index.php?page=' . $k . '"' . ($k == $a ? ' class="on"' : '') . '>' . $v . '</a>';
    echo '</nav><div class="auth"><button class="theme" id="tg" type="button" aria-label="Ganti tema">' . ico('moon') . '</button>';
    if (!empty($_SESSION['nik'])) echo '<a href="index.php?page=permohonan_saya">Permohonan Saya</a><a class="btn" href="index.php?page=keluar">Keluar</a>';
    else echo '<a href="index.php?page=masuk">Masuk</a><a class="btn" href="index.php?page=daftar">Daftar</a>';
    echo '</div></header><main>';
}
function foot() {
    echo '</main><footer><strong>PORTAL INFORMASI ADMINISTRASI KEPENDUDUKAN</strong><br><span>Prototipe akademik • Bukan situs resmi pemerintah</span><br>&copy; ' . date('Y') . ' • Dispendukcapil Kota Surabaya (simulasi)</footer><script>var themeButton=document.getElementById("tg");if(themeButton){themeButton.onclick=function(){var d=document.documentElement,t=d.dataset.theme==="dark"?"":"dark";d.dataset.theme=t;try{localStorage.theme=t}catch(e){}}}</script></body></html>';
}

$page = $_GET['page'] ?? 'index';
$allowed = ['index','layanan','panduan','cek_status','tentang','informasi','lapor','permohonan_saya','ajukan','berkas','daftar','masuk','keluar'];
if (!in_array($page, $allowed, true)) { http_response_code(404); $page = 'index'; }
if ($page === 'keluar') {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php?page=index');
    exit;
}
if ($page === 'index') {
?>
<?php
head('Beranda', 'index'); ?>
<section class="hero">
  <div class="hero-copy">
    <p class="eyebrow">Portal Administrasi Kependudukan</p>
    <h1>Urus Dokumen Kependudukan Jadi <em>Lebih Mudah.</em></h1>
    <p class="lead">Akses informasi administrasi kependudukan, pelajari persyaratan, dan pantau perkembangan permohonan dalam satu portal yang praktis dan nyaman digunakan.</p>
    <div class="cta">
      <a class="btn" href="index.php?page=layanan">Lihat Informasi Layanan <span aria-hidden="true">→</span></a>
      <a class="btn ghost" href="index.php?page=panduan">Pelajari Panduan</a>
    </div>
    <p class="note"><?= ico('check') ?> Informasi publik dapat diakses tanpa menampilkan data pribadi penduduk.</p>
  </div>
  <figure class="photo">
    <img src="assets/surabaya.jpg" alt="Suasana Kota Surabaya">
    <span class="pin"><?= ico('pin') ?></span>
    <div class="top"><small>JAWA TIMUR</small><b>Surabaya</b><span>Kota Pahlawan</span></div>
    <figcaption>Informasi administrasi kependudukan dalam satu portal.</figcaption>
  </figure>
</section>

<section class="welcome-strip">
  <div><span class="strip-icon">✦</span><div><b>Selamat datang di Portal Adminduk</b><p>Mulai dari informasi, persyaratan, hingga pemantauan permohonan.</p></div></div>
  <a href="index.php?page=informasi">Pusat informasi <span aria-hidden="true">→</span></a>
</section>

<section class="section-heading">
  <div><p class="eyebrow">Akses cepat</p><h2>Apa yang ingin kamu lakukan?</h2></div>
  <p>Temukan fitur yang dibutuhkan dengan lebih praktis.</p>
</section>
<section class="feat">
  <a href="index.php?page=layanan"><span class="fi"><?= ico('info') ?></span><div><h3>Informasi Layanan</h3><p>Lihat detail, biaya, dan estimasi layanan.</p></div><span class="feature-arrow">↗</span></a>
  <a href="index.php?page=panduan"><span class="fi"><?= ico('list') ?></span><div><h3>Persyaratan & Panduan</h3><p>Persiapkan dokumen sebelum mengajukan.</p></div><span class="feature-arrow">↗</span></a>
  <a href="index.php?page=cek_status"><span class="fi"><?= ico('search') ?></span><div><h3>Cek Status</h3><p>Pantau permohonan dengan nomor pengajuan.</p></div><span class="feature-arrow">↗</span></a>
  <a href="index.php?page=permohonan_saya"><span class="fi">▣</span><div><h3>Permohonan Saya</h3><p>Lihat riwayat permohonan setelah masuk.</p></div><span class="feature-arrow">↗</span></a>
  <a href="index.php?page=informasi#faq"><span class="fi">?</span><div><h3>Pusat Bantuan</h3><p>Temukan jawaban atas pertanyaan umum.</p></div><span class="feature-arrow">↗</span></a>
  <a href="index.php?page=lapor"><span class="fi">✉</span><div><h3>Saran & Pengaduan</h3><p>Sampaikan masukan melalui formulir.</p></div><span class="feature-arrow">↗</span></a>
</section>

<section class="home-section service-guide">
  <div class="section-heading">
    <div><p class="eyebrow">Ruang lingkup pelayanan</p><h2>Urusan administrasi kependudukan</h2></div>
    <p>Kenali kelompok dokumen yang umum dibutuhkan masyarakat.</p>
  </div>
  <div class="service-categories">
    <a class="category-card" href="index.php?page=layanan"><span class="category-icon">▤</span><b>Identitas Penduduk</b><span>KTP-el, Kartu Identitas Anak, dan Kartu Keluarga.</span><i>Jelajahi layanan →</i></a>
    <a class="category-card" href="index.php?page=layanan"><span class="category-icon">♧</span><b>Pencatatan Sipil</b><span>Akta kelahiran, perkawinan, perceraian, dan kematian.</span><i>Jelajahi layanan →</i></a>
    <a class="category-card" href="index.php?page=layanan"><span class="category-icon">⌖</span><b>Perpindahan Penduduk</b><span>Informasi pindah datang dan perubahan alamat.</span><i>Jelajahi layanan →</i></a>
    <a class="category-card" href="index.php?page=layanan"><span class="category-icon">▧</span><b>Perubahan Data</b><span>Informasi pembaruan elemen data kependudukan.</span><i>Jelajahi layanan →</i></a>
  </div>
</section>

<section class="home-section process-section">
  <div class="section-heading">
    <div><p class="eyebrow">Alur pelayanan</p><h2>Langkah pengajuan yang mudah dipahami</h2></div>
    <p>Ikuti tahapan berikut sebelum mengajukan permohonan.</p>
  </div>
  <div class="process-grid">
    <article><span>01</span><div><b>Pilih jenis layanan</b><p>Pastikan layanan yang dipilih sesuai dengan kebutuhan administrasi.</p></div></article>
    <article><span>02</span><div><b>Periksa persyaratan</b><p>Baca panduan dan siapkan dokumen pendukung sesuai ketentuan.</p></div></article>
    <article><span>03</span><div><b>Ajukan permohonan</b><p>Masuk ke akun dan lengkapi data yang diminta pada formulir.</p></div></article>
    <article><span>04</span><div><b>Pantau proses</b><p>Gunakan nomor pengajuan untuk melihat perkembangan permohonan.</p></div></article>
  </div>
  <p class="process-disclaimer">Alur pada prototipe ini merupakan gambaran proses umum. Prosedur resmi dapat berbeda menurut jenis layanan.</p>
</section>

<section class="home-section requirements-band">
  <div>
    <p class="eyebrow">Sebelum mengajukan</p>
    <h2>Pastikan dokumen sudah siap</h2>
    <p>Persyaratan tidak selalu sama untuk setiap layanan. Periksa panduan agar tidak ada dokumen yang terlewat.</p>
    <a class="btn" href="index.php?page=panduan">Lihat persyaratan <span>→</span></a>
  </div>
  <div class="document-checklist">
    <div><span>✓</span><p><b>Periksa kelengkapan</b><small>Pastikan dokumen terbaca dan sesuai.</small></p></div>
    <div><span>✓</span><p><b>Periksa kesesuaian data</b><small>Pastikan informasi pada dokumen benar.</small></p></div>
    <div><span>✓</span><p><b>Simpan nomor pengajuan</b><small>Gunakan untuk memantau status permohonan.</small></p></div>
  </div>
</section>

<section class="home-section public-info">
  <div class="section-heading">
    <div><p class="eyebrow">Informasi masyarakat</p><h2>Informasi penting dan bantuan</h2></div>
    <a class="text-link" href="index.php?page=informasi">Lihat pusat informasi →</a>
  </div>
  <div class="public-info-grid">
    <a href="index.php?page=informasi#faq"><span class="info-symbol">?</span><div><b>Pertanyaan umum</b><p>Temukan jawaban seputar akun, persyaratan, dan status pengajuan.</p></div><span>→</span></a>
    <a href="index.php?page=cek_status"><span class="info-symbol">⌕</span><div><b>Pelacakan permohonan</b><p>Periksa perkembangan pengajuan menggunakan nomor permohonan.</p></div><span>→</span></a>
    <a href="index.php?page=lapor"><span class="info-symbol">✉</span><div><b>Saran dan pengaduan</b><p>Sampaikan kendala atau masukan melalui formulir yang tersedia.</p></div><span>→</span></a>
  </div>
</section>
<section class="home-section needs-section">
  <div class="section-heading">
    <div><p class="eyebrow">Panduan sesuai kebutuhan</p><h2>Mulai dari peristiwa yang kamu alami</h2></div>
    <p>Pilih topik untuk menemukan layanan dan persyaratan yang berkaitan.</p>
  </div>
  <div class="needs-grid">
    <a href="index.php?page=panduan"><span>01</span><div><b>Kelahiran anggota keluarga</b><small>Pelajari informasi pencatatan kelahiran dan dokumen pendukung.</small></div><i>→</i></a>
    <a href="index.php?page=panduan"><span>02</span><div><b>Pindah tempat tinggal</b><small>Kenali informasi perpindahan penduduk dan perubahan alamat.</small></div><i>→</i></a>
    <a href="index.php?page=panduan"><span>03</span><div><b>Data kependudukan berubah</b><small>Periksa panduan pembaruan elemen data pada dokumen.</small></div><i>→</i></a>
    <a href="index.php?page=panduan"><span>04</span><div><b>Dokumen hilang atau rusak</b><small>Temukan informasi awal mengenai penggantian dokumen.</small></div><i>→</i></a>
  </div>
</section>
<section class="privacy-panel">
  <div class="privacy-emblem">⌑</div>
  <div><p class="eyebrow">Keamanan informasi</p><h2>Jaga kerahasiaan data kependudukan</h2><p>Jangan membagikan NIK, nomor KK, kata sandi, atau foto dokumen pribadi kepada pihak yang tidak berwenang. Gunakan kanal resmi untuk memeriksa informasi layanan.</p></div>
  <a href="index.php?page=informasi">Baca informasi bantuan →</a>
</section>
<p class="privacy-note">🔒 Data NIK dan informasi pribadi tidak ditampilkan pada halaman publik. Gunakan data dummy untuk demonstrasi akademik.</p>

<?php foot();
}
elseif ($page === 'layanan') {
?>
<?php
$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare("SELECT * FROM jenis_layanan WHERE nama_layanan LIKE ? ORDER BY id_layanan");
$st->execute(["%$q%"]); $rows = $st->fetchAll();
head('Layanan', 'layanan'); ?>
<section class="page">
  <h2>Layanan Kependudukan</h2>
  <form class="search" method="get"><input name="q" value="<?= e($q) ?>" placeholder="Cari layanan, misalnya KTP atau akta"><button class="btn">Cari</button></form>
  <?php if (!$rows): ?><p class="empty">Tidak ada layanan untuk "<?= e($q) ?>". Coba kata kunci lain.</p><?php endif; ?>
  <div class="grid">
  <?php foreach ($rows as $r): $aktif = $r['status_aktif'] == 'Aktif'; ?>
    <<?= $aktif ? 'a href="index.php?page=ajukan&amp;id=' . e($r['id_layanan']) . '"' : 'article' ?> class="card<?= $aktif ? ' klik' : '' ?>">
      <span class="tag <?= $aktif ? 'ok' : 'off' ?>"><?= e($r['status_aktif']) ?></span>
      <h3><?= e(nama_layanan_tampil($r['nama_layanan'])) ?></h3>
      <dl><dt>Estimasi</dt><dd><?= (int)$r['estimasi_hari'] ?> hari kerja</dd>
          <dt>Biaya</dt><dd><?= $r['biaya'] > 0 ? 'Rp ' . number_format($r['biaya'], 0, ',', '.') : 'Gratis' ?></dd></dl>
      <?php if ($aktif): ?><span class="card-cta">Ajukan &amp; upload berkas →</span><?php endif; ?>
    </<?= $aktif ? 'a' : 'article' ?>>
  <?php endforeach; ?>
  </div>
</section>
<?php foot();

}
elseif ($page === 'panduan') {
?>
<?php
$syarat = syarat_layanan();
$L = $pdo->query("SELECT id_layanan, nama_layanan FROM jenis_layanan WHERE status_aktif='Aktif' ORDER BY id_layanan")->fetchAll();
head('Panduan', 'panduan'); ?>
<section class="page narrow">
  <h2>Panduan Pengajuan</h2>
  <ol class="steps">
    <li><b>Pilih layanan.</b> Lihat estimasi waktu dan biaya di halaman Layanan.</li>
    <li><b>Siapkan dokumen.</b> Lengkapi persyaratan sesuai layanan di bawah ini.</li>
    <li><b>Ajukan ke loket.</b> Petugas verifikator memeriksa berkas dan memberi nomor permohonan.</li>
    <li><b>Pantau status.</b> Masukkan nomor permohonan di halaman Cek Status.</li>
  </ol>
  <h2 style="margin-top:36px">Persyaratan per layanan</h2>
  <?php foreach ($L as $l): ?>
    <details class="card"><summary><?= e(nama_layanan_tampil($l['nama_layanan'])) ?></summary>
      <ul><?php foreach ($syarat[$l['id_layanan']] ?? ['Hubungi loket untuk informasi persyaratan'] as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
    </details>
  <?php endforeach; ?>
</section>
<?php foot();

}
elseif ($page === 'cek_status') {
?>
<?php
$id = strtoupper(trim($_GET['id'] ?? '')); $r = null;
if ($id !== '') {
    $st = $pdo->prepare("SELECT p.*, l.nama_layanan, l.estimasi_hari, t.nama_petugas, t.jabatan
      FROM permohonan_layanan p JOIN jenis_layanan l ON l.id_layanan = p.id_layanan
      JOIN petugas_verifikator t ON t.id_petugas = p.id_petugas WHERE p.id_permohonan = ?");
    $st->execute([$id]); $r = $st->fetch();
}
head('Cek Status', 'cek_status'); ?>
<section class="page narrow">
  <h2>Cek Status Permohonan</h2>
  <form class="search" method="get"><input name="id" value="<?= e($id) ?>" placeholder="Nomor permohonan, contoh PRM-2026-001" required><button class="btn">Cek status</button></form>
  <?php if ($id !== '' && !$r): ?><p class="empty">Nomor <b><?= e($id) ?></b> tidak ditemukan. Periksa kembali penulisannya.</p><?php endif; ?>
  <?php if ($r): $nik = substr($r['nik_pemohon'], 0, 4) . str_repeat('*', 8) . substr($r['nik_pemohon'], -4); ?>
  <article class="card result">
    <span class="tag s-<?= strtolower($r['status_permohonan']) ?>"><?= e($r['status_permohonan']) ?></span>
    <h3><?= e(nama_layanan_tampil($r['nama_layanan'])) ?></h3>
    <dl>
      <dt>Nomor permohonan</dt><dd><?= e($r['id_permohonan']) ?></dd>
      <dt>NIK pemohon</dt><dd><?= e($nik) ?></dd>
      <dt>Tanggal pengajuan</dt><dd><?= date('d-m-Y', strtotime($r['tanggal_pengajuan'])) ?></dd>
      <dt>Perkiraan selesai</dt><dd><?= date('d-m-Y', strtotime($r['tanggal_pengajuan'] . ' +' . (int)$r['estimasi_hari'] . ' days')) ?></dd>
      <dt>Petugas verifikator</dt><dd><?= e($r['nama_petugas']) ?>, <?= e($r['jabatan']) ?></dd>
      <dt>Keterangan</dt><dd><?= e($r['keterangan'] ?: '-') ?></dd>
    </dl>
  </article>
  <?php endif; ?>
</section>
<?php foot();

}
elseif ($page === 'tentang') {
?>
<?php
$w = []; foreach ($pdo->query("SELECT kecamatan, desa_kelurahan FROM wilayah ORDER BY kecamatan, desa_kelurahan") as $r) $w[$r['kecamatan']][] = $r['desa_kelurahan'];
$p = $pdo->query("SELECT nama_petugas, jabatan FROM petugas_verifikator ORDER BY id_petugas")->fetchAll();
head('Tentang Kami', 'tentang'); ?>
<section class="page">
  <h2>Tentang Kami</h2>
  <p class="prose">Dinas Kependudukan dan Pencatatan Sipil Kota Surabaya melayani pencatatan data penduduk dan peristiwa penting: KTP-el, Kartu Keluarga, akta kelahiran, kematian, perkawinan, dan perceraian. Portal ini mengumpulkan informasi layanan dan pemantauan permohonan dalam satu tempat.</p>
  <div class="two">
    <div class="card"><h3>Cakupan wilayah</h3><ul><?php foreach ($w as $kec => $kel): ?><li><b>Kecamatan <?= e($kec) ?>:</b> <?= e(implode(', ', $kel)) ?></li><?php endforeach; ?></ul></div>
    <div class="card"><h3>Petugas verifikator</h3><ul><?php foreach ($p as $x): ?><li><b><?= e($x['nama_petugas']) ?></b>, <?= e($x['jabatan']) ?></li><?php endforeach; ?></ul></div>
  </div>
</section>
<?php foot();

}
elseif ($page === 'informasi') {
?>
<?php
head('Informasi & Bantuan', 'informasi'); ?>
<section class="page">
  <p class="eyebrow">Pusat informasi</p>
  <h2>Informasi dan Bantuan</h2>
  <p class="lead">Baca informasi umum, temukan jawaban pertanyaan yang sering diajukan dan pelajari panduan pengajuan layanan.</p>

  <div class="notice-card">
    <span class="notice-symbol">i</span>
    <div><b>Perhatikan informasi sebelum mengajukan</b><p>Persyaratan dan alur dapat berbeda sesuai jenis layanan. Gunakan halaman layanan dan panduan sebagai referensi awal.</p></div>
  </div>

  <div class="section-heading" id="faq"><div><p class="eyebrow">FAQ</p><h2>Pertanyaan yang sering diajukan</h2></div></div>
  <div class="faq-list">
    <details class="card"><summary>Bagaimana cara mengetahui persyaratan layanan?</summary><p>Buka menu Layanan untuk melihat informasi layanan, kemudian buka menu Panduan untuk membaca persyaratan yang tersedia.</p></details>
    <details class="card"><summary>Bagaimana cara memantau permohonan?</summary><p>Gunakan menu Cek Status dan masukkan nomor permohonan. Jika sudah memiliki akun, riwayat juga dapat dilihat pada menu Permohonan Saya.</p></details>
    <details class="card"><summary>Apakah saya harus membuat akun?</summary><p>Akun diperlukan untuk menggunakan fitur yang membutuhkan identitas pemohon, seperti melihat riwayat permohonan.</p></details>
    <details class="card"><summary>Mengapa data penduduk tidak ditampilkan di halaman utama?</summary><p>Data kependudukan merupakan informasi pribadi. Karena itu, halaman publik hanya menampilkan informasi umum dan tidak menyediakan daftar NIK atau data pribadi penduduk.</p></details>
    <details class="card"><summary>Bagaimana jika mengalami kendala?</summary><p>Kamu dapat menyampaikan saran atau pengaduan melalui formulir pada menu Lapor. Untuk informasi resmi terbaru, periksa kanal resmi Disdukcapil Kota Surabaya.</p></details>
  </div>
  <p class="prototype-note"><b>Catatan proyek:</b> Website ini merupakan prototipe akademik dan tidak terintegrasi dengan sistem pemerintah.</p>
</section>
<?php foot();
}
elseif ($page === 'berkas') {
    if (empty($_SESSION['nik'])) { http_response_code(403); exit('Silakan masuk terlebih dahulu.'); }
    $st = $pdo->prepare("SELECT * FROM berkas_permohonan WHERE id_berkas = ? AND nik = ?");
    $st->execute([(int)($_GET['id'] ?? 0), $_SESSION['nik']]); $b = $st->fetch();
    $f = $b ? __DIR__ . '/uploads/' . $b['nama_file'] : '';
    if (!$b || !is_file($f)) { http_response_code(404); exit('Berkas tidak ditemukan.'); }
    header('Content-Type: ' . $b['tipe']);
    header('Content-Length: ' . filesize($f));
    header('Content-Disposition: inline; filename="' . rawurlencode($b['nama_asli']) . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($f);
    exit;
}
elseif ($page === 'ajukan') {
if (empty($_SESSION['nik'])) { header('Location: index.php?page=masuk'); exit; }
$idl = strtoupper(trim($_GET['id'] ?? ''));
$st = $pdo->prepare("SELECT * FROM jenis_layanan WHERE id_layanan = ? AND status_aktif = 'Aktif'");
$st->execute([$idl]); $lay = $st->fetch();
if (!$lay) { header('Location: index.php?page=layanan'); exit; }

$pdo->exec("CREATE TABLE IF NOT EXISTS berkas_permohonan (
    id_berkas INT AUTO_INCREMENT PRIMARY KEY,
    nik CHAR(16) NOT NULL,
    id_layanan VARCHAR(20) NOT NULL,
    persyaratan VARCHAR(200) NOT NULL,
    nama_asli VARCHAR(200) NOT NULL,
    nama_file VARCHAR(80) NOT NULL,
    tipe VARCHAR(60) NOT NULL,
    ukuran INT NOT NULL,
    diunggah_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_berkas_penduduk FOREIGN KEY (nik) REFERENCES penduduk(nik) ON UPDATE CASCADE
) ENGINE=InnoDB");

$dir = __DIR__ . '/uploads';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|html?)$\">\nRequire all denied\n</FilesMatch>\n");

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$syarat = syarat_layanan()[$idl] ?? ['Dokumen pendukung'];
$boleh = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$maks = 2 * 1024 * 1024; $err = $ok = ''; $tersimpan = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) $err = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    else {
        $fi = new finfo(FILEINFO_MIME_TYPE); $pesan = [];
        foreach ($syarat as $i => $nama) {
            $f = $_FILES['berkas'] ?? null;
            if (!$f || ($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            if ($f['error'][$i] !== UPLOAD_ERR_OK) { $pesan[] = "$nama: gagal diunggah."; continue; }
            if ($f['size'][$i] > $maks) { $pesan[] = "$nama: ukuran melebihi 2 MB."; continue; }
            $ext = strtolower(pathinfo($f['name'][$i], PATHINFO_EXTENSION));
            $mime = $fi->file($f['tmp_name'][$i]);
            if (!isset($boleh[$ext]) || $boleh[$ext] !== $mime) { $pesan[] = "$nama: format harus PDF, JPG, atau PNG."; continue; }
            $acak = bin2hex(random_bytes(16)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'][$i], $dir . '/' . $acak)) { $pesan[] = "$nama: gagal menyimpan berkas."; continue; }
            $lama = $pdo->prepare("SELECT id_berkas, nama_file FROM berkas_permohonan WHERE nik = ? AND id_layanan = ? AND persyaratan = ?");
            $lama->execute([$_SESSION['nik'], $idl, $nama]);
            foreach ($lama->fetchAll() as $o) {
                @unlink($dir . '/' . $o['nama_file']);
                $pdo->prepare("DELETE FROM berkas_permohonan WHERE id_berkas = ?")->execute([$o['id_berkas']]);
            }
            $pdo->prepare("INSERT INTO berkas_permohonan (nik, id_layanan, persyaratan, nama_asli, nama_file, tipe, ukuran) VALUES (?,?,?,?,?,?,?)")
                ->execute([$_SESSION['nik'], $idl, $nama, mb_substr(basename($f['name'][$i]), 0, 200), $acak, $mime, (int)$f['size'][$i]]);
            $tersimpan++;
        }
        if ($pesan) $err = implode(' ', $pesan);
        if ($tersimpan) $ok = $tersimpan . ' berkas berhasil diunggah.';
        elseif (!$pesan) $err = 'Pilih minimal satu berkas untuk diunggah.';
    }
}
$ada = $pdo->prepare("SELECT * FROM berkas_permohonan WHERE nik = ? AND id_layanan = ?");
$ada->execute([$_SESSION['nik'], $idl]); $terunggah = [];
foreach ($ada->fetchAll() as $b) $terunggah[$b['persyaratan']] = $b;
head('Ajukan Layanan', 'layanan'); ?>
<section class="page narrow">
  <p class="hint"><a href="index.php?page=layanan">← Kembali ke daftar layanan</a></p>
  <h2><?= e(nama_layanan_tampil($lay['nama_layanan'])) ?></h2>
  <p class="lead">Unggah berkas persyaratan di bawah ini. Format PDF, JPG, atau PNG, maksimal 2 MB per berkas.</p>
  <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
  <?php if ($ok): ?><p class="ok-msg" role="status"><?= e($ok) ?></p><?php endif; ?>
  <form class="form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <?php foreach ($syarat as $i => $nama): $b = $terunggah[$nama] ?? null; ?>
    <label><?= e($nama) ?>
      <input type="file" name="berkas[<?= $i ?>]" accept=".pdf,.jpg,.jpeg,.png">
      <?php if ($b): ?><span class="upl-ok">✓ Sudah diunggah: <a href="index.php?page=berkas&amp;id=<?= (int)$b['id_berkas'] ?>" target="_blank" rel="noopener"><?= e($b['nama_asli']) ?></a> (<?= number_format($b['ukuran'] / 1024, 0, ',', '.') ?> KB). Pilih berkas baru untuk menggantinya.</span><?php endif; ?>
    </label>
    <?php endforeach; ?>
    <button class="btn">Unggah berkas</button>
    <p class="hint">Berkas hanya dapat dilihat oleh pemilik akun. Prototipe akademik, tidak terhubung dengan sistem resmi.</p>
  </form>
</section>
<?php foot();

}
elseif ($page === 'lapor') {
?>
<?php
$err = $ok = ''; $v = ['nama' => '', 'email' => '', 'kategori' => 'Pengaduan', 'isi' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    if ($v['nama'] === '' || mb_strlen($v['isi']) < 10) $err = 'Isi nama dan tulis laporan minimal 10 karakter.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email belum benar.';
    elseif (!in_array($v['kategori'], ['Pengaduan', 'Saran', 'Pertanyaan'])) $err = 'Kategori tidak dikenal.';
    else {
        $pdo->prepare("INSERT INTO laporan (nama, email, kategori, isi) VALUES (?, ?, ?, ?)")->execute([$v['nama'], $v['email'], $v['kategori'], $v['isi']]);
        $ok = 'Laporan terkirim. Terima kasih, kami akan menindaklanjuti lewat email.'; $v = ['nama' => '', 'email' => '', 'kategori' => 'Pengaduan', 'isi' => ''];
    }
}
head('Lapor', 'lapor'); ?>
<section class="page narrow">
  <h2>Lapor</h2>
  <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
  <?php if ($ok): ?><p class="ok-msg" role="status"><?= e($ok) ?></p><?php endif; ?>
  <form class="form" method="post">
    <label>Nama<input name="nama" value="<?= e($v['nama']) ?>" required></label>
    <label>Email<input type="email" name="email" value="<?= e($v['email']) ?>" required></label>
    <label>Kategori<select name="kategori"><?php foreach (['Pengaduan', 'Saran', 'Pertanyaan'] as $k): ?><option<?= $v['kategori'] == $k ? ' selected' : '' ?>><?= $k ?></option><?php endforeach; ?></select></label>
    <label>Isi laporan<textarea name="isi" rows="5" required><?= e($v['isi']) ?></textarea></label>
    <button class="btn">Kirim laporan</button>
  </form>
</section>
<?php foot();

}
elseif ($page === 'permohonan_saya') {
?>
<?php
if (empty($_SESSION['nik'])) { header('Location: index.php?page=masuk'); exit; }
$st = $pdo->prepare("SELECT p.id_permohonan, p.tanggal_pengajuan, p.status_permohonan, l.nama_layanan
  FROM permohonan_layanan p JOIN jenis_layanan l ON l.id_layanan = p.id_layanan
  WHERE p.nik_pemohon = ? ORDER BY p.tanggal_pengajuan DESC");
$st->execute([$_SESSION['nik']]); $rows = $st->fetchAll();
head('Permohonan Saya'); ?>
<section class="page narrow">
  <h2>Permohonan Saya</h2>
  <p class="lead">Halo, <?= e($_SESSION['nama']) ?>.</p>
  <?php if (!$rows): ?><p class="empty">Belum ada permohonan atas NIK ini. Ajukan layanan lewat loket, lalu nomornya akan muncul di sini.</p><?php endif; ?>
  <div class="grid one">
  <?php foreach ($rows as $r): ?>
    <a class="card" href="index.php?page=cek_status&amp;id=<?= e($r['id_permohonan']) ?>">
      <span class="tag s-<?= strtolower($r['status_permohonan']) ?>"><?= e($r['status_permohonan']) ?></span>
      <h3><?= e(nama_layanan_tampil($r['nama_layanan'])) ?></h3>
      <dl><dt>Nomor</dt><dd><?= e($r['id_permohonan']) ?></dd><dt>Diajukan</dt><dd><?= date('d-m-Y', strtotime($r['tanggal_pengajuan'])) ?></dd></dl>
    </a>
  <?php endforeach; ?>
  </div>
</section>
<?php foot();

}
elseif ($page === 'daftar') {
?>
<?php
$err = ''; $v = ['nik' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v['nik'] = trim($_POST['nik'] ?? ''); $v['email'] = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    if (!preg_match('/^\d{16}$/', $v['nik'])) $err = 'NIK harus 16 digit angka.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email belum benar.';
    elseif (strlen($pw) < 8) $err = 'Kata sandi minimal 8 karakter.';
    elseif ($pw !== $pw2) $err = 'Konfirmasi kata sandi tidak sama.';
    else {
        $c = $pdo->prepare("SELECT nama_lengkap FROM penduduk WHERE nik = ? AND status_hidup = 'Hidup'");
        $c->execute([$v['nik']]); $p = $c->fetch();
        if (!$p) $err = 'NIK tidak ditemukan di data kependudukan.';
        else {
            $d = $pdo->prepare("SELECT 1 FROM akun WHERE nik = ? OR email = ?"); $d->execute([$v['nik'], $v['email']]);
            if ($d->fetch()) $err = 'NIK atau email sudah terdaftar. Silakan masuk.';
            else {
                $pdo->prepare("INSERT INTO akun (nik, email, password_hash) VALUES (?, ?, ?)")
                    ->execute([$v['nik'], $v['email'], password_hash($pw, PASSWORD_DEFAULT)]);
                session_regenerate_id(true); $_SESSION['nik'] = $v['nik']; $_SESSION['nama'] = $p['nama_lengkap'];
                header('Location: index.php?page=permohonan_saya'); exit;
            }
        }
    }
}
head('Daftar'); ?>
<section class="page narrow">
  <h2>Daftar Akun</h2>
  <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
  <form class="form" method="post">
    <label>NIK<input name="nik" value="<?= e($v['nik']) ?>" inputmode="numeric" maxlength="16" required></label>
    <label>Email<input type="email" name="email" value="<?= e($v['email']) ?>" required></label>
    <label>Kata sandi<input type="password" name="password" minlength="8" required></label>
    <label>Ulangi kata sandi<input type="password" name="password2" minlength="8" required></label>
    <button class="btn">Buat akun</button>
    <p class="hint">Sudah punya akun? <a href="index.php?page=masuk">Masuk</a></p>
  </form>
</section>
<?php foot();

}
elseif ($page === 'masuk') {
?>
<?php
$err = ''; $id = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['id'] ?? ''); $pw = $_POST['password'] ?? '';
    $st = $pdo->prepare("SELECT a.nik, a.password_hash, p.nama_lengkap FROM akun a JOIN penduduk p ON p.nik = a.nik WHERE a.nik = ? OR a.email = ?");
    $st->execute([$id, $id]); $a = $st->fetch();
    if ($a && password_verify($pw, $a['password_hash'])) {
        session_regenerate_id(true); $_SESSION['nik'] = $a['nik']; $_SESSION['nama'] = $a['nama_lengkap'];
        header('Location: index.php?page=permohonan_saya'); exit;
    }
    $err = 'NIK/email atau kata sandi salah.';
}
head('Masuk'); ?>
<section class="page narrow">
  <h2>Masuk</h2>
  <?php if ($err): ?><p class="alert" role="alert"><?= e($err) ?></p><?php endif; ?>
  <form class="form" method="post">
    <label>NIK atau email<input name="id" value="<?= e($id) ?>" required></label>
    <label>Kata sandi<input type="password" name="password" required></label>
    <button class="btn">Masuk</button>
    <p class="hint">Belum punya akun? <a href="index.php?page=daftar">Daftar</a></p>
  </form>
</section>
<?php foot();

}
