<?php
// index.php - Public frontpage of SIDATRA Desa Way Ilahan
require_once __DIR__ . '/config.php';

// 1. Fetch Quick Stats
// Total Population
$stmt_pop = $db->query("SELECT SUM(count) FROM demographics WHERE category = 'Jenis Kelamin'");
$total_population = $stmt_pop->fetchColumn() ?: 0;

// Total Dusun
$stmt_dusun = $db->query("SELECT COUNT(*) FROM demographics WHERE category = 'Wilayah Dusun'");
$total_dusun = $stmt_dusun->fetchColumn() ?: 0;

// Total APBDes Budget (Pendapatan & Belanja 2026)
$stmt_income = $db->query("SELECT SUM(budget) FROM finances WHERE type = 'Pendapatan' AND year = 2026");
$total_income = $stmt_income->fetchColumn() ?: 0;

$stmt_spending = $db->query("SELECT SUM(budget) FROM finances WHERE type = 'Belanja' AND year = 2026");
$total_spending = $stmt_spending->fetchColumn() ?: 0;

// 2. Fetch Apparatus
$apparatus = $db->query("SELECT * FROM apparatus ORDER BY display_order ASC, name ASC")->fetchAll();

// 3. Fetch Demographics for Chart JSON output
$demo_gender = $db->query("SELECT label, count FROM demographics WHERE category = 'Jenis Kelamin'")->fetchAll();
$demo_occupation = $db->query("SELECT label, count FROM demographics WHERE category = 'Pekerjaan' ORDER BY count DESC")->fetchAll();
$demo_education = $db->query("SELECT label, count FROM demographics WHERE category = 'Pendidikan' ORDER BY count DESC")->fetchAll();
$demo_dusun = $db->query("SELECT label, count FROM demographics WHERE category = 'Wilayah Dusun'")->fetchAll();

// 4. Fetch APBDes detailed categories
$fin_pendapatan = $db->query("SELECT * FROM finances WHERE type = 'Pendapatan' AND year = 2026 ORDER BY budget DESC")->fetchAll();
$fin_belanja = $db->query("SELECT * FROM finances WHERE type = 'Belanja' AND year = 2026 ORDER BY budget DESC")->fetchAll();
$fin_pembiayaan = $db->query("SELECT * FROM finances WHERE type = 'Pembiayaan' AND year = 2026 ORDER BY budget DESC")->fetchAll();

// Calculate actual totals with realization
$total_real_income = 0; $total_bud_income = 0;
foreach ($fin_pendapatan as $f) { $total_real_income += $f['realization']; $total_bud_income += $f['budget']; }

$total_real_spending = 0; $total_bud_spending = 0;
foreach ($fin_belanja as $f) { $total_real_spending += $f['realization']; $total_bud_spending += $f['budget']; }

$total_real_pembiayaan = 0; $total_bud_pembiayaan = 0;
foreach ($fin_pembiayaan as $f) { $total_real_pembiayaan += $f['realization']; $total_bud_pembiayaan += $f['budget']; }

// 5. Fetch News & Announcements
$news = $db->query("SELECT * FROM news ORDER BY created_at DESC")->fetchAll();

// 6. Fetch Gallery
$gallery = $db->query("SELECT * FROM gallery ORDER BY created_at DESC")->fetchAll();

// 7. Fetch Documents
$documents = $db->query("SELECT * FROM documents ORDER BY created_at DESC")->fetchAll();

// Helper to format currency
function format_rupiah($value) {
    return "Rp " . number_format($value, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIDATRA - Portal Transparansi Desa Way Ilahan</title>
    <meta name="description" content="Sistem Informasi Data dan Transparansi Keuangan Desa Way Ilahan, Kecamatan Pulau Panggung, Tanggamus, Lampung. Terbuka untuk umum dan dikelola oleh admin desa.">
    <!-- Font & Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <!-- Header & Navigation -->
    <header class="glass">
        <div class="container nav-bar">
            <div class="logo">
                <div class="logo-icon flex-center">
                    <i class="fa-solid fa-mountain-sun"></i>
                </div>
                <div class="logo-text">
                    <h1>Desa Way Ilahan</h1>
                    <span>Tanggamus, Lampung</span>
                </div>
            </div>
            
            <button class="menu-toggle" id="menuToggle">
                <i class="fa-solid fa-bars"></i>
            </button>

            <ul class="nav-links" id="navLinks">
                <li><span class="nav-link active" onclick="switchSection('home')"><i class="fa-solid fa-house"></i> Beranda</span></li>
                <li><span class="nav-link" onclick="switchSection('profile')"><i class="fa-solid fa-circle-info"></i> Profil</span></li>
                <li><span class="nav-link" onclick="switchSection('apparatus')"><i class="fa-solid fa-users"></i> Aparatur</span></li>
                <li><span class="nav-link" onclick="switchSection('demographics')"><i class="fa-solid fa-chart-pie"></i> Kependudukan</span></li>
                <li><span class="nav-link" onclick="switchSection('finances')"><i class="fa-solid fa-scale-balanced"></i> Keuangan (APBDes)</span></li>
                <li><span class="nav-link" onclick="switchSection('news')"><i class="fa-solid fa-newspaper"></i> Berita</span></li>
                <li><span class="nav-link" onclick="switchSection('gallery-docs')"><i class="fa-solid fa-images"></i> Galeri & Dokumen</span></li>
                <li><span class="nav-link" onclick="switchSection('contact')"><i class="fa-solid fa-envelope"></i> Hubungi Kami</span></li>
                <li><a href="admin.php" class="nav-link nav-link-btn"><i class="fa-solid fa-user-lock"></i> Admin Login</a></li>
            </ul>
        </div>
    </header>

    <!-- Content Sections -->
    <main>

        <!-- 1. HOME SECTION -->
        <section id="home-section" class="app-section active">
            <!-- Hero -->
            <div class="hero">
                <div class="container hero-content">
                    <span class="hero-badge">Portal Resmi Transparansi Desa</span>
                    <h2>SIDATRA Desa Way Ilahan</h2>
                    <p>Sistem Informasi Data dan Transparansi Keuangan Desa Way Ilahan, Kecamatan Pulau Panggung, Kabupaten Tanggamus, Provinsi Lampung. Akses informasi publik secara terbuka dan akuntabel.</p>
                    <div class="hero-actions">
                        <button class="btn btn-primary" onclick="switchSection('finances')">
                            <i class="fa-solid fa-chart-line"></i> Lihat APBDes 2026
                        </button>
                        <button class="btn btn-secondary" onclick="switchSection('profile')">
                            <i class="fa-solid fa-book-open"></i> Pelajari Profil Desa
                        </button>
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="container stat-cards-wrapper">
                <div class="stat-grid">
                    <div class="stat-card glass">
                        <div class="stat-card-icon flex-center"><i class="fa-solid fa-users"></i></div>
                        <div class="stat-card-number"><?= number_format($total_population, 0, ',', '.') ?></div>
                        <div class="stat-card-label">Total Penduduk</div>
                    </div>
                    <div class="stat-card glass">
                        <div class="stat-card-icon flex-center"><i class="fa-solid fa-map-location-dot"></i></div>
                        <div class="stat-card-number"><?= $total_dusun ?></div>
                        <div class="stat-card-label">Wilayah Dusun</div>
                    </div>
                    <div class="stat-card glass">
                        <div class="stat-card-icon flex-center"><i class="fa-solid fa-wallet"></i></div>
                        <div class="stat-card-number"><?= format_rupiah($total_income) ?></div>
                        <div class="stat-card-label">Pendapatan Desa</div>
                    </div>
                    <div class="stat-card glass">
                        <div class="stat-card-icon flex-center"><i class="fa-solid fa-cart-shopping"></i></div>
                        <div class="stat-card-number"><?= format_rupiah($total_spending) ?></div>
                        <div class="stat-card-label">Belanja Desa</div>
                    </div>
                </div>
            </div>

            <!-- Welcome Message / Short Intro -->
            <div class="container py-5">
                <div class="profile-grid">
                    <div class="profile-card glass">
                        <h3>Selamat Datang di Desa Way Ilahan</h3>
                        <p class="mb-4">Desa Way Ilahan terletak di wilayah pegunungan yang subur di Kecamatan Pulau Panggung, Kabupaten Tanggamus, Lampung. Dengan komitmen kebersamaan, kami menyajikan sistem transparansi informasi ini (SIDATRA) agar seluruh lapisan masyarakat dapat memantau pembangunan dan pengelolaan dana desa secara real-time.</p>
                        <p>Melalui website ini, Anda dapat mengakses data kependudukan terkini, realisasi APBDes tahun berjalan, berita pembangunan, serta mengunduh dokumen peraturan desa. Kami berharap portal ini mempermudah pelayanan informasi publik bagi seluruh warga Way Ilahan.</p>
                    </div>
                    
                    <div class="map-card glass">
                        <h3>Lokasi Balai Desa</h3>
                        <div class="map-wrapper">
                            <!-- OpenStreetMap Embed -->
                            <iframe 
                                width="100%" 
                                height="100%" 
                                frameborder="0" 
                                scrolling="no" 
                                marginheight="0" 
                                marginwidth="0" 
                                src="https://www.openstreetmap.org/export/embed.html?bbox=104.750000%2C-5.350000%2C104.850000%2C-5.250000&amp;layer=mapnik&amp;marker=-5.2974%2C104.7891" 
                                style="border: 0;">
                            </iframe>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. PROFILE SECTION -->
        <section id="profile-section" class="app-section">
            <div class="container py-5">
                <div class="section-title-wrap">
                    <span class="section-subtitle">Mengenal Lebih Dekat</span>
                    <h2 class="section-title">Profil Desa Way Ilahan</h2>
                    <p class="section-desc">Sejarah singkat, letak geografis, serta Visi dan Misi pembangunan Desa Way Ilahan.</p>
                </div>

                <div class="profile-grid">
                    <div class="profile-card glass">
                        <h3>Visi & Misi Desa</h3>
                        <div class="vision-mission-box">
                            <div class="vm-item">
                                <h4>VISI</h4>
                                <p><em>"Terwujudnya Desa Way Ilahan yang Mandiri, Sejahtera, Transparan, dan Religius Berbasis Sektor Pertanian Terpadu."</em></p>
                            </div>
                            <div class="vm-item">
                                <h4>MISI</h4>
                                <ol>
                                    <li>Mewujudkan tata kelola pemerintahan desa yang bersih, transparan, akuntabel, dan bebas dari KKN.</li>
                                    <li>Meningkatkan kualitas sarana dan prasarana umum, pertanian, dan kesehatan desa.</li>
                                    <li>Mendorong peningkatan ekonomi masyarakat melalui optimalisasi UMKM dan sektor pertanian kopi, kakao, serta lada.</li>
                                    <li>Meningkatkan kerukunan hidup bermasyarakat yang religius, aman, dan tertib.</li>
                                </ol>
                            </div>
                        </div>
                    </div>

                    <div class="profile-card glass">
                        <h3>Letak Geografis</h3>
                        <table class="data-table" style="background:transparent; margin-top:20px;">
                            <tr><td><strong>Provinsi</strong></td><td>Lampung</td></tr>
                            <tr><td><strong>Kabupaten</strong></td><td>Tanggamus</td></tr>
                            <tr><td><strong>Kecamatan</strong></td><td>Pulau Panggung</td></tr>
                            <tr><td><strong>Koordinat</strong></td><td>-5.2974, 104.7891</td></tr>
                            <tr><td><strong>Batas Utara</strong></td><td>Desa Tekad</td></tr>
                            <tr><td><strong>Batas Selatan</strong></td><td>Kawasan Hutan Lindung</td></tr>
                            <tr><td><strong>Batas Timur</strong></td><td>Desa Pulau Panggung</td></tr>
                            <tr><td><strong>Batas Barat</strong></td><td>Desa Gunung Megang</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. APPARATUS SECTION -->
        <section id="apparatus-section" class="app-section">
            <div class="container py-5">
                <div class="section-title-wrap">
                    <span class="section-subtitle">Pemerintah Desa</span>
                    <h2 class="section-title">Aparatur Desa Way Ilahan</h2>
                    <p class="section-desc">Para pelayan masyarakat yang berdedikasi tinggi demi kemajuan Desa Way Ilahan.</p>
                </div>

                <div class="apparatus-grid">
                    <?php if (empty($apparatus)): ?>
                        <div class="glass flex-center" style="grid-column: 1/-1; padding: 40px;">Data aparatur belum diinput oleh administrator.</div>
                    <?php else: ?>
                        <?php foreach ($apparatus as $app): ?>
                            <div class="apparatus-card glass">
                                <div class="apparatus-photo-wrap">
                                    <?php if (!empty($app['photo']) && file_exists(UPLOAD_DIR . '/apparatus/' . $app['photo'])): ?>
                                        <img src="uploads/apparatus/<?= $app['photo'] ?>" alt="<?= htmlspecialchars($app['name']) ?>" class="apparatus-photo">
                                    <?php else: ?>
                                        <i class="fa-solid fa-user-tie"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="apparatus-info">
                                    <div class="apparatus-name"><?= htmlspecialchars($app['name']) ?></div>
                                    <div class="apparatus-role"><?= htmlspecialchars($app['role']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- 4. DEMOGRAPHICS SECTION -->
        <section id="demographics-section" class="app-section">
            <div class="container py-5">
                <div class="section-title-wrap">
                    <span class="section-subtitle">Statistik Kependudukan</span>
                    <h2 class="section-title">Data Penduduk Desa</h2>
                    <p class="section-desc">Grafik interaktif data penduduk berdasarkan jenis kelamin, pekerjaan, pendidikan, dan dusun.</p>
                </div>

                <!-- Demographic Data Attributes for JS integration -->
                <div id="demographic-data" 
                     data-gender='<?= json_encode($demo_gender) ?>' 
                     data-occupation='<?= json_encode($demo_occupation) ?>' 
                     data-education='<?= json_encode($demo_education) ?>' 
                     data-dusun='<?= json_encode($demo_dusun) ?>' 
                     style="display:none;">
                </div>

                <div class="demographics-grid">
                    <div class="chart-card glass">
                        <h3><i class="fa-solid fa-venus-mars"></i> Jenis Kelamin</h3>
                        <div class="chart-container">
                            <canvas id="genderChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card glass">
                        <h3><i class="fa-solid fa-map"></i> Distribusi per Wilayah Dusun</h3>
                        <div class="chart-container">
                            <canvas id="dusunChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card glass" style="grid-column: span 2;">
                        <h3><i class="fa-solid fa-briefcase"></i> Jenis Pekerjaan</h3>
                        <div class="chart-container" style="height:350px;">
                            <canvas id="occupationChart"></canvas>
                        </div>
                    </div>

                    <div class="chart-card glass" style="grid-column: span 2;">
                        <h3><i class="fa-solid fa-graduation-cap"></i> Tingkat Pendidikan</h3>
                        <div class="chart-container" style="height:350px;">
                            <canvas id="educationChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 5. APBDES (FINANCES) SECTION -->
        <section id="finances-section" class="app-section">
            <div class="container py-5">
                <div class="section-title-wrap">
                    <span class="section-subtitle">Transparansi Anggaran</span>
                    <h2 class="section-title">Laporan Keuangan APBDes 2026</h2>
                    <p class="section-desc">Transparansi alokasi pendapatan, pengeluaran belanja, serta pembiayaan desa tahun anggaran 2026.</p>
                </div>

                <!-- APBDes Sub tabs -->
                <div class="apbdes-tabs">
                    <button class="tab-btn active" onclick="switchFinanceTab('income')"><i class="fa-solid fa-circle-down"></i> Pendapatan</button>
                    <button class="tab-btn" onclick="switchFinanceTab('spending')"><i class="fa-solid fa-circle-up"></i> Belanja</button>
                    <button class="tab-btn" onclick="switchFinanceTab('pembiayaan')"><i class="fa-solid fa-rotate-left"></i> Pembiayaan</button>
                </div>

                <!-- 5.1 INCOME SUB TAB -->
                <div id="fin-income-pane" class="finance-pane active">
                    <div class="apbdes-content-wrap">
                        <div class="progress-list">
                            <h3 class="mb-4 text-primary"><i class="fa-solid fa-money-bill-trend-up"></i> Realisasi Pendapatan</h3>
                            <?php foreach ($fin_pendapatan as $item): 
                                $percent = $item['budget'] > 0 ? round(($item['realization'] / $item['budget']) * 100, 1) : 0;
                            ?>
                                <div class="progress-item">
                                    <div class="progress-info">
                                        <span class="progress-label"><?= htmlspecialchars($item['category']) ?></span>
                                        <span class="progress-amount"><?= $percent ?>%</span>
                                    </div>
                                    <div class="progress-bar-bg">
                                        <div class="progress-bar-fill" style="width: 0%;" data-width="<?= $percent ?>%"></div>
                                    </div>
                                    <div class="progress-footer">
                                        <span>Anggaran: <?= format_rupiah($item['budget']) ?></span>
                                        <span>Realisasi: <?= format_rupiah($item['realization']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="table-card glass">
                            <h3>Rincian Pendapatan Desa</h3>
                            <div class="table-responsive mt-4">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Uraian Sumber Pendapatan</th>
                                            <th>Anggaran (Budget)</th>
                                            <th>Realisasi (Actual)</th>
                                            <th>Persentase</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($fin_pendapatan as $item): 
                                            $percent = $item['budget'] > 0 ? round(($item['realization'] / $item['budget']) * 100, 1) : 0;
                                        ?>
                                            <tr>
                                                <td><?= htmlspecialchars($item['category']) ?></td>
                                                <td><?= format_rupiah($item['budget']) ?></td>
                                                <td><?= format_rupiah($item['realization']) ?></td>
                                                <td><strong><?= $percent ?>%</strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="total-row">
                                            <td>TOTAL PENDAPATAN</td>
                                            <td><?= format_rupiah($total_bud_income) ?></td>
                                            <td><?= format_rupiah($total_real_income) ?></td>
                                            <td><strong><?= $total_bud_income > 0 ? round(($total_real_income / $total_bud_income) * 100, 1) : 0 ?>%</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5.2 SPENDING SUB TAB -->
                <div id="fin-spending-pane" class="finance-pane" style="display:none;">
                    <div class="apbdes-content-wrap">
                        <div class="progress-list">
                            <h3 class="mb-4 text-primary"><i class="fa-solid fa-chart-pie"></i> Realisasi Belanja</h3>
                            <?php foreach ($fin_belanja as $item): 
                                $percent = $item['budget'] > 0 ? round(($item['realization'] / $item['budget']) * 100, 1) : 0;
                            ?>
                                <div class="progress-item">
                                    <div class="progress-info">
                                        <span class="progress-label"><?= htmlspecialchars($item['category']) ?></span>
                                        <span class="progress-amount"><?= $percent ?>%</span>
                                    </div>
                                    <div class="progress-bar-bg">
                                        <div class="progress-bar-fill" style="width: 0%;" data-width="<?= $percent ?>%"></div>
                                    </div>
                                    <div class="progress-footer">
                                        <span>Anggaran: <?= format_rupiah($item['budget']) ?></span>
                                        <span>Realisasi: <?= format_rupiah($item['realization']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="table-card glass">
                            <h3>Rincian Pengeluaran Belanja Desa</h3>
                            <div class="table-responsive mt-4">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Uraian Bidang Belanja</th>
                                            <th>Anggaran (Budget)</th>
                                            <th>Realisasi (Actual)</th>
                                            <th>Persentase</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($fin_belanja as $item): 
                                            $percent = $item['budget'] > 0 ? round(($item['realization'] / $item['budget']) * 100, 1) : 0;
                                        ?>
                                            <tr>
                                                <td><?= htmlspecialchars($item['category']) ?></td>
                                                <td><?= format_rupiah($item['budget']) ?></td>
                                                <td><?= format_rupiah($item['realization']) ?></td>
                                                <td><strong><?= $percent ?>%</strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="total-row">
                                            <td>TOTAL BELANJA</td>
                                            <td><?= format_rupiah($total_bud_spending) ?></td>
                                            <td><?= format_rupiah($total_real_spending) ?></td>
                                            <td><strong><?= $total_bud_spending > 0 ? round(($total_real_spending / $total_bud_spending) * 100, 1) : 0 ?>%</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5.3 PEMBIAYAAN SUB TAB -->
                <div id="fin-pembiayaan-pane" class="finance-pane" style="display:none;">
                    <div class="apbdes-content-wrap">
                        <div class="progress-list">
                            <h3 class="mb-4 text-primary"><i class="fa-solid fa-arrows-spin"></i> Realisasi Pembiayaan</h3>
                            <?php foreach ($fin_pembiayaan as $item): 
                                $percent = $item['budget'] > 0 ? round(($item['realization'] / $item['budget']) * 100, 1) : 0;
                            ?>
                                <div class="progress-item">
                                    <div class="progress-info">
                                        <span class="progress-label"><?= htmlspecialchars($item['category']) ?></span>
                                        <span class="progress-amount"><?= $percent ?>%</span>
                                    </div>
                                    <div class="progress-bar-bg">
                                        <div class="progress-bar-fill" style="width: 0%;" data-width="<?= $percent ?>%"></div>
                                    </div>
                                    <div class="progress-footer">
                                        <span>Anggaran: <?= format_rupiah($item['budget']) ?></span>
                                        <span>Realisasi: <?= format_rupiah($item['realization']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="table-card glass">
                            <h3>Rincian Pembiayaan Desa</h3>
                            <div class="table-responsive mt-4">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Uraian Pembiayaan</th>
                                            <th>Anggaran (Budget)</th>
                                            <th>Realisasi (Actual)</th>
                                            <th>Persentase</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($fin_pembiayaan as $item): 
                                            $percent = $item['budget'] > 0 ? round(($item['realization'] / $item['budget']) * 100, 1) : 0;
                                        ?>
                                            <tr>
                                                <td><?= htmlspecialchars($item['category']) ?></td>
                                                <td><?= format_rupiah($item['budget']) ?></td>
                                                <td><?= format_rupiah($item['realization']) ?></td>
                                                <td><strong><?= $percent ?>%</strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="total-row">
                                            <td>TOTAL PEMBIAYAAN</td>
                                            <td><?= format_rupiah($total_bud_pembiayaan) ?></td>
                                            <td><?= format_rupiah($total_real_pembiayaan) ?></td>
                                            <td><strong><?= $total_bud_pembiayaan > 0 ? round(($total_real_pembiayaan / $total_bud_pembiayaan) * 100, 1) : 0 ?>%</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 6. NEWS SECTION -->
        <section id="news-section" class="app-section">
            <div class="container py-5">
                <div class="section-title-wrap">
                    <span class="section-subtitle">Kabar Informasi</span>
                    <h2 class="section-title">Berita & Pengumuman Desa</h2>
                    <p class="section-desc">Ikuti perkembangan proyek, regulasi terbaru, dan pengumuman penting Desa Way Ilahan.</p>
                </div>

                <div class="news-filter">
                    <button class="tab-btn active" onclick="filterNews('All')">Semua</button>
                    <button class="tab-btn" onclick="filterNews('Berita')">Berita</button>
                    <button class="tab-btn" onclick="filterNews('Pengumuman')">Pengumuman</button>
                </div>

                <div class="news-grid">
                    <?php if (empty($news)): ?>
                        <div class="glass flex-center" style="grid-column: 1/-1; padding: 40px;">Belum ada berita atau pengumuman yang ditambahkan.</div>
                    <?php else: ?>
                        <?php foreach ($news as $item): ?>
                            <div class="news-card glass news-item-box" data-type="<?= $item['type'] ?>">
                                <div class="news-img-wrap">
                                    <?php if (!empty($item['image']) && file_exists(UPLOAD_DIR . '/news/' . $item['image'])): ?>
                                        <img src="uploads/news/<?= $item['image'] ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="news-img">
                                    <?php else: ?>
                                        <i class="fa-solid fa-newspaper"></i>
                                    <?php endif; ?>
                                    <span class="news-tag <?= $item['type'] === 'Pengumuman' ? 'announcement' : '' ?>"><?= htmlspecialchars($item['type']) ?></span>
                                </div>
                                <div class="news-body">
                                    <div class="news-date"><i class="fa-regular fa-calendar-days"></i> <?= date('d M Y H:i', strtotime($item['created_at'])) ?></div>
                                    <h3 class="news-title"><?= htmlspecialchars($item['title']) ?></h3>
                                    <p class="news-excerpt"><?= htmlspecialchars($item['content']) ?></p>
                                    <a class="read-more-btn" onclick="openNewsModal(<?= htmlspecialchars(json_encode($item['title'])) ?>, <?= htmlspecialchars(json_encode($item['content'])) ?>, '<?= $item['image'] ? 'uploads/news/' . $item['image'] : '' ?>', '<?= date('d M Y H:i', strtotime($item['created_at'])) ?>', '<?= $item['type'] ?>')">Selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- 7. GALLERY & DOCUMENTS SECTION -->
        <section id="gallery-docs-section" class="app-section">
            <div class="container py-5">
                <div class="section-title-wrap">
                    <span class="section-subtitle">Media & Berkas</span>
                    <h2 class="section-title">Galeri Kegiatan & Dokumen Publik</h2>
                    <p class="section-desc">Dokumentasi visual program kerja desa serta berkas penting yang dapat diunduh bebas.</p>
                </div>

                <!-- Documents sub-section -->
                <div class="gallery-section-title">Dokumen Publik Desa</div>
                <div class="document-list">
                    <?php if (empty($documents)): ?>
                        <div class="glass flex-center" style="grid-column: 1/-1; padding: 30px;">Belum ada dokumen publik yang diunggah.</div>
                    <?php else: ?>
                        <?php foreach ($documents as $doc): ?>
                            <div class="doc-item">
                                <div class="doc-icon"><i class="fa-regular fa-file-pdf"></i></div>
                                <div class="doc-info">
                                    <div class="doc-title"><?= htmlspecialchars($doc['title']) ?></div>
                                    <div class="doc-desc"><?= htmlspecialchars($doc['description']) ?> - <?= date('d M Y', strtotime($doc['created_at'])) ?></div>
                                </div>
                                <a href="uploads/documents/<?= $doc['file_path'] ?>" class="doc-btn" download><i class="fa-solid fa-download"></i> Unduh</a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Gallery sub-section -->
                <div class="gallery-section-title">Galeri Kegiatan Desa</div>
                <div class="gallery-grid">
                    <?php if (empty($gallery)): ?>
                        <div class="glass flex-center" style="grid-column: 1/-1; padding: 40px;">Belum ada foto kegiatan yang diunggah.</div>
                    <?php else: ?>
                        <?php foreach ($gallery as $gal): ?>
                            <div class="gallery-card" onclick="openGalleryLightbox('uploads/gallery/<?= $gal['image'] ?>', <?= htmlspecialchars(json_encode($gal['title'])) ?>)">
                                <?php if (!empty($gal['image']) && file_exists(UPLOAD_DIR . '/gallery/' . $gal['image'])): ?>
                                    <img src="uploads/gallery/<?= $gal['image'] ?>" alt="<?= htmlspecialchars($gal['title']) ?>">
                                <?php else: ?>
                                    <div class="flex-center" style="background:#ddd; height:100%;"><i class="fa-regular fa-image" style="font-size:2rem; color:#888;"></i></div>
                                <?php endif; ?>
                                <div class="gallery-overlay"><?= htmlspecialchars($gal['title']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- 8. CONTACT SECTION -->
        <section id="contact-section" class="app-section">
            <div class="container py-5">
                <div class="section-title-wrap">
                    <span class="section-subtitle">Layanan Pengaduan & Kontak</span>
                    <h2 class="section-title">Hubungi Kami & Ajukan Masukan</h2>
                    <p class="section-desc">Sampaikan kritik, saran, pengaduan pembangunan, atau pertanyaan Anda langsung ke admin desa.</p>
                </div>

                <div class="contact-grid">
                    <!-- Contact details -->
                    <div class="contact-info-card glass">
                        <h3>Kontak Balai Desa</h3>
                        <div class="contact-details">
                            <div class="contact-detail-item">
                                <div class="cd-icon flex-center"><i class="fa-solid fa-location-dot"></i></div>
                                <div class="cd-text">
                                    <h4>Alamat Resmi</h4>
                                    <p>Jl. Raya Panggung No. 12, Desa Way Ilahan, Kec. Pulau Panggung, Kabupaten Tanggamus, Lampung, 35385.</p>
                                </div>
                            </div>
                            <div class="contact-detail-item">
                                <div class="cd-icon flex-center"><i class="fa-solid fa-envelope"></i></div>
                                <div class="cd-text">
                                    <h4>Email Pemerintah Desa</h4>
                                    <p>pemdes@wayilahan.desa.id</p>
                                </div>
                            </div>
                            <div class="contact-detail-item">
                                <div class="cd-icon flex-center"><i class="fa-solid fa-phone"></i></div>
                                <div class="cd-text">
                                    <h4>Telepon / WhatsApp</h4>
                                    <p>+62 821-7654-3210</p>
                                </div>
                            </div>
                            <div class="contact-detail-item">
                                <div class="cd-icon flex-center"><i class="fa-solid fa-clock"></i></div>
                                <div class="cd-text">
                                    <h4>Jam Kerja Pelayanan</h4>
                                    <p>Senin - Jumat: 08.00 - 15.30 WIB</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Feedback form -->
                    <div class="form-card glass">
                        <h3>Formulir Aspirasi & Pengaduan</h3>
                        <p class="mb-4" style="font-size:0.9rem; color: var(--text-light);">Laporan Anda akan ditinjau langsung oleh admin dan ditindaklanjuti secara tertutup.</p>
                        
                        <!-- Dynamic Alert Notifications -->
                        <?php if (isset($_GET['feedback_success'])): ?>
                            <div class="alert alert-success">
                                <i class="fa-solid fa-circle-check"></i> Terima kasih! Aspirasi Anda berhasil dikirim dan akan segera diproses oleh admin.
                            </div>
                        <?php elseif (isset($_GET['feedback_error'])): ?>
                            <div class="alert alert-danger">
                                <i class="fa-solid fa-circle-xmark"></i> 
                                <?php 
                                    if ($_GET['feedback_error'] === 'empty') echo "Gagal mengirim! Semua kolom formulir wajib diisi.";
                                    elseif ($_GET['feedback_error'] === 'email') echo "Gagal mengirim! Format email tidak valid.";
                                    else echo "Terjadi kesalahan sistem. Silakan coba lagi nanti.";
                                ?>
                            </div>
                        <?php endif; ?>

                        <form action="actions.php?action=submit_feedback" method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="fb_name">Nama Lengkap</label>
                                    <input type="text" id="fb_name" name="name" required placeholder="Masukkan nama Anda">
                                </div>
                                <div class="form-group">
                                    <label for="fb_email">Alamat Email</label>
                                    <input type="email" id="fb_email" name="email" required placeholder="Masukkan email aktif">
                                </div>
                                <div class="form-group col-span-2">
                                    <label for="fb_subject">Subjek / Judul Laporan</label>
                                    <input type="text" id="fb_subject" name="subject" required placeholder="Contoh: Pengaduan Jalan Rusak, Usul Kegiatan">
                                </div>
                                <div class="form-group col-span-2">
                                    <label for="fb_message">Isi Aspirasi / Pengaduan</label>
                                    <textarea id="fb_message" name="message" required placeholder="Tuliskan secara lengkap detail aspirasi atau pengaduan Anda..."></textarea>
                                </div>
                                <div class="form-group col-span-2">
                                    <button type="submit" class="btn btn-primary" style="justify-content:center;">
                                        <i class="fa-solid fa-paper-plane"></i> Kirim Laporan
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Modal for News Details -->
    <div class="modal-overlay" id="newsModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Judul Berita</h3>
                <button class="close-modal" id="closeNewsModal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="modalMeta" class="news-date mb-4"></div>
                <div id="modalImageWrap" class="mb-4" style="border-radius: var(--radius-md); overflow:hidden; display:none;">
                    <img id="modalImage" src="" alt="Gambar Berita" style="width:100%; max-height:300px; object-fit:cover;">
                </div>
                <div id="modalContent" style="white-space: pre-wrap; font-size: 0.95rem; color:var(--text-body);">Isi berita...</div>
            </div>
        </div>
    </div>

    <!-- Lightbox for Gallery Activities -->
    <div class="modal-overlay" id="galleryLightbox">
        <div class="modal-content" style="max-width:800px; background: transparent; box-shadow: none;">
            <div class="modal-header" style="background:transparent; border:none; padding:10px 0; justify-content: flex-end;">
                <button class="close-modal" id="closeLightbox" style="font-size:2rem; color:white;">&times;</button>
            </div>
            <div class="modal-body" style="padding:0; position:relative; overflow:hidden;">
                <img id="lightboxImage" src="" alt="Foto Kegiatan" style="width:100%; border-radius:var(--radius-md); max-height:80vh; object-fit:contain;">
                <div id="lightboxCaption" style="position:absolute; bottom:0; left:0; width:100%; padding:20px; background:linear-gradient(transparent, rgba(0,0,0,0.85)); color:white; font-family:'Outfit'; text-align:center; font-weight:600; border-radius: 0 0 var(--radius-md) var(--radius-md);">Keterangan Foto</div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container footer-grid">
            <div class="footer-col">
                <div class="footer-logo">
                    <div class="footer-logo-icon flex-center"><i class="fa-solid fa-mountain-sun"></i></div>
                    <h3>Desa Way Ilahan</h3>
                </div>
                <p>Website Resmi Sistem Informasi dan Transparansi Data Desa Way Ilahan, Kecamatan Pulau Panggung, Kabupaten Tanggamus, Provinsi Lampung.</p>
                <div class="mt-4" style="font-size:1.2rem; display:flex; gap:16px;">
                    <a href="#" style="color:white;"><i class="fa-brands fa-facebook"></i></a>
                    <a href="#" style="color:white;"><i class="fa-brands fa-youtube"></i></a>
                    <a href="#" style="color:white;"><i class="fa-brands fa-instagram"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Peta Situs</h4>
                <ul>
                    <li><span style="cursor:pointer;" onclick="switchSection('home')">Beranda</span></li>
                    <li><span style="cursor:pointer;" onclick="switchSection('profile')">Profil Desa</span></li>
                    <li><span style="cursor:pointer;" onclick="switchSection('apparatus')">Pemerintahan & Aparatur</span></li>
                    <li><span style="cursor:pointer;" onclick="switchSection('demographics')">Statistik Penduduk</span></li>
                    <li><span style="cursor:pointer;" onclick="switchSection('finances')">Keuangan & APBDes</span></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Pemerintahan Kecamatan</h4>
                <p>Kecamatan Pulau Panggung, Kabupaten Tanggamus, Provinsi Lampung.</p>
                <p class="mt-4" style="font-size:0.85rem;"><i class="fa-solid fa-info-circle"></i> Hanya administrator terdaftar yang memiliki otoritas untuk memperbarui atau mengunggah data publik.</p>
            </div>
        </div>
        <div class="container footer-bottom">
            <p>&copy; 2026 Pemerintah Desa Way Ilahan. Hak Cipta Dilindungi Undang-Undang.</p>
            <p>Dibuat secara profesional untuk Transparansi Publik.</p>
        </div>
    </footer>

    <!-- App JavaScript -->
    <script src="js/app.js"></script>
</body>
</html>
