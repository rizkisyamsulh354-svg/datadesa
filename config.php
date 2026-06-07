<?php
// config.php - Database configuration and auto-initialization for SIDATRA Desa Way Ilahan

define('DB_DIR', __DIR__ . '/database');
define('DB_FILE', DB_DIR . '/sidatra.sqlite');
define('UPLOAD_DIR', __DIR__ . '/uploads');

// Ensure required directories exist
$required_dirs = [
    DB_DIR,
    UPLOAD_DIR,
    UPLOAD_DIR . '/news',
    UPLOAD_DIR . '/gallery',
    UPLOAD_DIR . '/apparatus',
    UPLOAD_DIR . '/documents'
];

foreach ($required_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}

// Establish DB connection using PDO SQLite
try {
    $db = new PDO('sqlite:' . DB_FILE);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Initialize tables if they do not exist
$db->exec("
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        fullname TEXT,
        email TEXT,
        photo TEXT,
        last_login TEXT
    );

    CREATE TABLE IF NOT EXISTS apparatus (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        role TEXT NOT NULL,
        photo TEXT,
        display_order INTEGER DEFAULT 0
    );

    CREATE TABLE IF NOT EXISTS demographics (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category TEXT NOT NULL,
        label TEXT NOT NULL,
        count INTEGER DEFAULT 0,
        UNIQUE(category, label)
    );

    CREATE TABLE IF NOT EXISTS finances (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        type TEXT NOT NULL, -- 'Pendapatan', 'Belanja', 'Pembiayaan'
        category TEXT NOT NULL,
        budget INTEGER DEFAULT 0,
        realization INTEGER DEFAULT 0,
        year INTEGER NOT NULL
    );

    CREATE TABLE IF NOT EXISTS news (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        content TEXT NOT NULL,
        image TEXT,
        type TEXT NOT NULL, -- 'Berita' / 'Pengumuman'
        created_at TEXT NOT NULL
    );

    CREATE TABLE IF NOT EXISTS gallery (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        image TEXT NOT NULL,
        created_at TEXT NOT NULL
    );

    CREATE TABLE IF NOT EXISTS documents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        file_path TEXT NOT NULL,
        description TEXT,
        category TEXT DEFAULT 'Dokumen Lainnya',
        created_at TEXT NOT NULL
    );

    CREATE TABLE IF NOT EXISTS feedbacks (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        status TEXT DEFAULT 'Belum Dibaca', -- 'Belum Dibaca' / 'Selesai'
        created_at TEXT NOT NULL
    );
");

// Attempt to add new columns if they don't exist (SQLite ALTER TABLE)
$existing_columns_users = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('fullname', $existing_columns_users)) {
    try { $db->exec("ALTER TABLE users ADD COLUMN fullname TEXT"); } catch(Exception $e) {}
}
if (!in_array('email', $existing_columns_users)) {
    try { $db->exec("ALTER TABLE users ADD COLUMN email TEXT"); } catch(Exception $e) {}
}
if (!in_array('photo', $existing_columns_users)) {
    try { $db->exec("ALTER TABLE users ADD COLUMN photo TEXT"); } catch(Exception $e) {}
}

$existing_columns_docs = $db->query("PRAGMA table_info(documents)")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('category', $existing_columns_docs)) {
    try { $db->exec("ALTER TABLE documents ADD COLUMN category TEXT DEFAULT 'Dokumen Lainnya'"); } catch(Exception $e) {}
}

// Check if tables are seeded, seed them if empty
$stmt = $db->query("SELECT COUNT(*) FROM users");
if ($stmt->fetchColumn() == 0) {
    // Seed admin (Username: admin, Password: adminwayilahan2026)
    $hashed_password = password_hash('adminwayilahan2026', PASSWORD_DEFAULT);
    $db->prepare("INSERT INTO users (username, password) VALUES (?, ?)")->execute(['admin', $hashed_password]);

    // Seed Apparatus
    $apparatus_data = [
        ['Bapak Muhammad Saleh', 'Kepala Desa', '', 1],
        ['Bapak Ahmad Fauzi', 'Sekretaris Desa', '', 2],
        ['Ibu Siti Aminah', 'Kaur Keuangan', '', 3],
        ['Bapak Hendra Wijaya', 'Kaur Pembangunan', '', 4],
        ['Bapak Supardi', 'Kepala Dusun I', '', 5],
        ['Bapak Sukarman', 'Kepala Dusun II', '', 6],
        ['Bapak Mulyono', 'Kepala Dusun III', '', 7],
        ['Bapak Junaidi', 'Kepala Dusun IV', '', 8]
    ];
    $stmt_app = $db->prepare("INSERT INTO apparatus (name, role, photo, display_order) VALUES (?, ?, ?, ?)");
    foreach ($apparatus_data as $app) {
        $stmt_app->execute($app);
    }

    // Seed Demographics
    $demographics_data = [
        // Genders
        ['Jenis Kelamin', 'Laki-laki', 1245],
        ['Jenis Kelamin', 'Perempuan', 1180],
        // Occupations
        ['Pekerjaan', 'Petani', 820],
        ['Pekerjaan', 'Buruh Tani', 430],
        ['Pekerjaan', 'Wiraswasta', 180],
        ['Pekerjaan', 'Pedagang', 120],
        ['Pekerjaan', 'PNS / TNI / POLRI', 45],
        ['Pekerjaan', 'Pelajar / Mahasiswa', 350],
        ['Pekerjaan', 'Belum / Tidak Bekerja', 480],
        // Educations
        ['Pendidikan', 'Tidak / Belum Sekolah', 240],
        ['Pendidikan', 'SD / Sederajat', 850],
        ['Pendidikan', 'SMP / Sederajat', 620],
        ['Pendidikan', 'SMA / SMK / Sederajat', 540],
        ['Pendidikan', 'Diploma / Sarjana', 175],
        // Dusun
        ['Wilayah Dusun', 'Dusun I', 650],
        ['Wilayah Dusun', 'Dusun II', 580],
        ['Wilayah Dusun', 'Dusun III', 610],
        ['Wilayah Dusun', 'Dusun IV', 585]
    ];
    $stmt_demo = $db->prepare("INSERT INTO demographics (category, label, count) VALUES (?, ?, ?)");
    foreach ($demographics_data as $demo) {
        $stmt_demo->execute($demo);
    }

    // Seed Finances (APBDes 2026)
    $finances_data = [
        ['Pendapatan', 'Dana Desa (DD)', 980000000, 980000000, 2026],
        ['Pendapatan', 'Alokasi Dana Desa (ADD)', 450000000, 450000000, 2026],
        ['Pendapatan', 'Bagi Hasil Pajak & Retribusi', 25000000, 22000000, 2026],
        ['Pendapatan', 'Pendapatan Asli Desa (PADes)', 15000000, 18000000, 2026],
        
        ['Belanja', 'Penyelenggaraan Pemerintahan Desa', 420000000, 415000000, 2026],
        ['Belanja', 'Pelaksanaan Pembangunan Desa', 650000000, 620000000, 2026],
        ['Belanja', 'Pembinaan Kemasyarakatan Desa', 120000000, 115000000, 2026],
        ['Belanja', 'Pemberdayaan Masyarakat Desa', 180000000, 175000000, 2026],
        ['Belanja', 'Penanggulangan Bencana & Darurat', 50000000, 45000000, 2026],

        ['Pembiayaan', 'Penerimaan Pembiayaan (SILPA)', 35000000, 35000000, 2026],
        ['Pembiayaan', 'Pengeluaran Pembiayaan', 15000000, 15000000, 2026]
    ];
    $stmt_fin = $db->prepare("INSERT INTO finances (type, category, budget, realization, year) VALUES (?, ?, ?, ?, ?)");
    foreach ($finances_data as $fin) {
        $stmt_fin->execute($fin);
    }

    // Seed News
    $news_data = [
        [
            'Pembangunan Jalan Rabat Beton Dusun III Selesai Dilaksanakan',
            'Pembangunan infrastruktur jalan usaha tani berupa rabat beton sepanjang 450 meter di Dusun III Desa Way Ilahan telah rampung dilaksanakan 100%. Pembangunan ini didanai oleh Dana Desa (DD) Tahap I Anggaran 2026. Dengan selesainya jalan ini, diharapkan akses transportasi pertanian warga semakin lancar dan meningkatkan kesejahteraan ekonomi desa.',
            '',
            'Berita',
            date('Y-m-d H:i:s')
        ],
        [
            'Penyaluran Bantuan Langsung Tunai (BLT) Dana Desa Tahap II 2026',
            'Diberitahukan kepada seluruh Keluarga Penerima Manfaat (KPM) BLT Dana Desa Way Ilahan bahwa penyaluran dana bantuan Tahap II akan diselenggarakan pada hari Rabu, 10 Juni 2026, bertempat di Balai Desa Way Ilahan mulai pukul 09.00 WIB s/d selesai. Warga diminta membawa KTP asli dan KK.',
            '',
            'Pengumuman',
            date('Y-m-d H:i:s', strtotime('-1 days'))
        ],
        [
            'Pelatihan Digitalisasi UMKM Desa Way Ilahan',
            'Pemerintah Desa Way Ilahan bekerja sama dengan Dinas Koperasi dan UMKM Kabupaten Tanggamus mengadakan pelatihan pemasaran digital bagi para pelaku usaha mikro dan kecil di desa. Kegiatan ini dilaksanakan di Aula Balai Desa guna mendorong daya saing produk lokal desa ke tingkat kabupaten dan provinsi.',
            '',
            'Berita',
            date('Y-m-d H:i:s', strtotime('-3 days'))
        ]
    ];
    $stmt_news = $db->prepare("INSERT INTO news (title, content, image, type, created_at) VALUES (?, ?, ?, ?, ?)");
    foreach ($news_data as $news) {
        $stmt_news->execute($news);
    }

    // Seed Gallery
    $gallery_data = [
        ['Musyawarah Rencana Pembangunan Desa (Musrenbangdes) 2026', '', date('Y-m-d H:i:s', strtotime('-10 days'))],
        ['Kegiatan Gotong Royong Kebersihan Lingkungan Dusun II', '', date('Y-m-d H:i:s', strtotime('-15 days'))]
    ];
    $stmt_gal = $db->prepare("INSERT INTO gallery (title, image, created_at) VALUES (?, ?, ?)");
    foreach ($gallery_data as $gal) {
        $stmt_gal->execute($gal);
    }

    // Seed Documents
    $doc_data = [
        ['Laporan Realisasi APBDes Desa Way Ilahan Tahun Anggaran 2025', '', 'Laporan lengkap pertanggungjawaban realisasi APBDes tahun anggaran 2025.', date('Y-m-d H:i:s')],
        ['Peraturan Desa (Perdes) Rencana Kerja Pemerintah Desa (RKPDes) 2026', '', 'Dokumen perencanaan pembangunan desa dan acuan program kerja tahun 2026.', date('Y-m-d H:i:s')]
    ];
    $stmt_doc = $db->prepare("INSERT INTO documents (title, file_path, description, created_at) VALUES (?, ?, ?, ?)");
    foreach ($doc_data as $doc) {
        $stmt_doc->execute($doc);
    }
}
?>
