<?php
// admin.php - Administrator Control Panel & Login
session_start();
require_once __DIR__ . '/config.php';

$is_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Active tab determination
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
$allowed_tabs = ['dashboard', 'apparatus', 'demographics', 'finances', 'news', 'gallery', 'documents', 'feedbacks', 'settings'];
if (!in_array($active_tab, $allowed_tabs)) {
    $active_tab = 'dashboard';
}

// Data fetching if logged in
if ($is_logged_in) {
    // Stats for Dashboard Overview
    $total_apps = $db->query("SELECT COUNT(*) FROM apparatus")->fetchColumn();
    $total_news = $db->query("SELECT COUNT(*) FROM news")->fetchColumn();
    $total_unread_fb = $db->query("SELECT COUNT(*) FROM feedbacks WHERE status = 'Belum Dibaca'")->fetchColumn();
    $total_docs = $db->query("SELECT COUNT(*) FROM documents")->fetchColumn();
    $total_gallery = $db->query("SELECT COUNT(*) FROM gallery")->fetchColumn();

    // Fetch lists
    $apparatus_list = $db->query("SELECT * FROM apparatus ORDER BY display_order ASC, name ASC")->fetchAll();
    $demographics_list = $db->query("SELECT * FROM demographics ORDER BY category ASC, label ASC")->fetchAll();
    $finances_list = $db->query("SELECT * FROM finances ORDER BY year DESC, type ASC, budget DESC")->fetchAll();
    $news_list = $db->query("SELECT * FROM news ORDER BY created_at DESC")->fetchAll();
    $gallery_list = $db->query("SELECT * FROM gallery ORDER BY created_at DESC")->fetchAll();
    $documents_list = $db->query("SELECT * FROM documents ORDER BY created_at DESC")->fetchAll();
    $feedbacks_list = $db->query("SELECT * FROM feedbacks ORDER BY status ASC, created_at DESC")->fetchAll();
    
    // Fetch admin profile info
    $admin_profile = $db->query("SELECT * FROM users WHERE id = " . intval($_SESSION['admin_id']))->fetch();
    
    // Group demographics by category for easier form display
    $demo_groups = [];
    foreach ($demographics_list as $demo) {
        $demo_groups[$demo['category']][] = $demo;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SIDATRA Desa Way Ilahan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="<?= !$is_logged_in ? 'admin-login-body' : '' ?>">

    <?php if (!$is_logged_in): ?>
        <!-- LOGIN INTERFACE -->
        <div class="admin-login-card">
            <div class="text-center mb-4">
                <div class="logo-icon flex-center" style="margin: 0 auto 12px; width:50px; height:50px; font-size:1.5rem;">
                    <i class="fa-solid fa-user-lock"></i>
                </div>
                <h2>Login Administrator</h2>
                <p style="font-size:0.85rem; color:var(--text-light);">Sistem Informasi Data Desa Way Ilahan</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger" style="font-size:0.85rem; padding:12px; margin-bottom:16px;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <?php 
                        if ($_GET['error'] === 'empty') echo "Username & Password wajib diisi.";
                        elseif ($_GET['error'] === 'invalid') echo "Username atau Password salah.";
                        else echo "Terjadi kesalahan keamanan.";
                    ?>
                </div>
            <?php endif; ?>

            <form action="actions.php?action=login" method="POST">
                <div class="form-group mb-4">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required placeholder="Masukkan username admin" style="width:100%;">
                </div>
                <div class="form-group mb-4">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Masukkan password admin" style="width:100%;">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                    <i class="fa-solid fa-right-to-bracket"></i> Masuk ke Dashboard
                </button>
            </form>
            <div class="text-center mt-4">
                <a href="index.php" style="font-size:0.9rem; font-weight:600;"><i class="fa-solid fa-arrow-left"></i> Kembali ke Portal Publik</a>
            </div>
        </div>

    <?php else: ?>
        <!-- ADMIN DASHBOARD PANEL -->
        <div class="admin-layout">
            
            <!-- Sidebar -->
            <aside class="admin-sidebar">
                <div class="admin-logo">
                    <div class="logo-icon flex-center" style="width:36px; height:36px; font-size:1rem; background:linear-gradient(135deg, var(--secondary), var(--secondary-light)); color:#0d201a;"><i class="fa-solid fa-mountain-sun"></i></div>
                    <h2>SIDATRA <span>Admin Panel</span></h2>
                </div>

                <ul class="admin-menu">
                    <li><a href="admin.php?tab=dashboard" class="admin-menu-link <?= $active_tab === 'dashboard' ? 'active' : '' ?>"><i class="fa-solid fa-gauge"></i> Overview Dashboard</a></li>
                    <li><a href="admin.php?tab=apparatus" class="admin-menu-link <?= $active_tab === 'apparatus' ? 'active' : '' ?>"><i class="fa-solid fa-users"></i> Aparatur Desa</a></li>
                    <li><a href="admin.php?tab=demographics" class="admin-menu-link <?= $active_tab === 'demographics' ? 'active' : '' ?>"><i class="fa-solid fa-chart-pie"></i> Data Penduduk</a></li>
                    <li><a href="admin.php?tab=finances" class="admin-menu-link <?= $active_tab === 'finances' ? 'active' : '' ?>"><i class="fa-solid fa-scale-balanced"></i> Keuangan (APBDes)</a></li>
                    <li><a href="admin.php?tab=news" class="admin-menu-link <?= $active_tab === 'news' ? 'active' : '' ?>"><i class="fa-solid fa-newspaper"></i> Berita & Pengumuman</a></li>
                    <li><a href="admin.php?tab=gallery" class="admin-menu-link <?= $active_tab === 'gallery' ? 'active' : '' ?>"><i class="fa-solid fa-images"></i> Galeri Kegiatan</a></li>
                    <li><a href="admin.php?tab=documents" class="admin-menu-link <?= $active_tab === 'documents' ? 'active' : '' ?>"><i class="fa-solid fa-file-pdf"></i> Dokumen Publik</a></li>
                    <li>
                        <a href="admin.php?tab=feedbacks" class="admin-menu-link <?= $active_tab === 'feedbacks' ? 'active' : '' ?>">
                            <i class="fa-solid fa-envelope-open-text"></i> Kotak Pengaduan 
                            <?php if ($total_unread_fb > 0): ?>
                                <span style="background:var(--danger); color:white; font-size:0.7rem; padding:2px 6px; border-radius:50px; margin-left:auto;"><?= $total_unread_fb ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li><a href="admin.php?tab=settings" class="admin-menu-link <?= $active_tab === 'settings' ? 'active' : '' ?>"><i class="fa-solid fa-gears"></i> Pengaturan Akun</a></li>
                    <li><a href="actions.php?action=logout" class="admin-menu-link admin-menu-logout"><i class="fa-solid fa-power-off"></i> Logout Sesi</a></li>
                </ul>

                <div style="font-size:0.75rem; text-align:center; color:rgba(255,255,255,0.4); margin-top:20px; border-top:1px solid rgba(255,255,255,0.05); padding-top:16px;">
                    Desa Way Ilahan &copy; 2026
                </div>
            </aside>

            <!-- Main Content Area -->
            <main class="admin-main">
                
                <!-- Admin Header -->
                <div class="admin-header">
                    <div>
                        <?php
                        $title_map = [
                            'dashboard' => 'Overview Dashboard',
                            'apparatus' => 'Kelola Aparatur Desa',
                            'demographics' => 'Kelola Data Penduduk',
                            'finances' => 'Kelola Keuangan & APBDes',
                            'news' => 'Kelola Berita & Pengumuman',
                            'gallery' => 'Kelola Galeri Foto',
                            'documents' => 'Kelola Dokumen Publik',
                            'feedbacks' => 'Kotak Aspirasi & Laporan Warga',
                            'settings' => 'Pengaturan Akun Admin'
                        ];
                        $current_title = isset($title_map[$active_tab]) ? $title_map[$active_tab] : 'Admin Control Panel';
                        ?>
                        <h1 id="adminTabTitle"><?= $current_title ?></h1>
                        <p style="font-size:0.85rem; color:var(--text-light);">Selamat Datang, Administrator Desa Way Ilahan</p>
                    </div>
                    <div class="admin-user">
                        <div class="text-right">
                            <h4 style="font-size:0.95rem;"><?= htmlspecialchars($_SESSION['admin_username']) ?></h4>
                            <span style="font-size:0.75rem; color:var(--text-light); text-transform:uppercase; font-weight:600; letter-spacing:0.5px;">Level Admin</span>
                        </div>
                        <div class="admin-avatar">
                            <?= strtoupper(substr($_SESSION['admin_username'], 0, 2)) ?>
                        </div>
                        <a href="index.php" class="btn btn-secondary btn-sm" target="_blank"><i class="fa-solid fa-globe"></i> Lihat Web</a>
                    </div>
                </div>

                <!-- Alert Messages -->
                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success" id="adminAlert" style="font-size:0.9rem; padding:12px; margin-bottom:24px;">
                        <i class="fa-solid fa-circle-check"></i>
                        <?php
                            if ($_GET['msg'] === 'added') echo "Data berhasil ditambahkan.";
                            elseif ($_GET['msg'] === 'updated') echo "Perubahan data berhasil disimpan.";
                            elseif ($_GET['msg'] === 'deleted') echo "Data berhasil dihapus.";
                            elseif ($_GET['msg'] === 'error') echo "Terjadi kesalahan saat memproses data.";
                            elseif ($_GET['msg'] === 'user_exists') echo "Gagal menyimpan! Username baru sudah digunakan.";
                            elseif ($_GET['msg'] === 'pw_mismatch') echo "Gagal menyimpan! Konfirmasi password tidak cocok.";
                            else echo "Aksi berhasil diproses.";
                        ?>
                    </div>
                <?php endif; ?>

                <!-- --- PANES CONTAINER --- -->

                <!-- 1. OVERVIEW DASHBOARD PANE -->
                <div id="pane-dashboard" class="admin-pane <?= $active_tab === 'dashboard' ? 'active' : '' ?>">
                    <div class="stat-grid mb-4">
                        <div class="stat-card glass" style="background:white; border-left: 4px solid var(--primary);">
                            <div class="stat-card-icon flex-center"><i class="fa-solid fa-users"></i></div>
                            <div class="stat-card-number"><?= $total_apps ?></div>
                            <div class="stat-card-label">Aparatur Desa</div>
                        </div>
                        <div class="stat-card glass" style="background:white; border-left: 4px solid var(--secondary);">
                            <div class="stat-card-icon flex-center"><i class="fa-solid fa-newspaper"></i></div>
                            <div class="stat-card-number"><?= $total_news ?></div>
                            <div class="stat-card-label">Berita / Pengumuman</div>
                        </div>
                        <div class="stat-card glass" style="background:white; border-left: 4px solid var(--danger);">
                            <div class="stat-card-icon flex-center"><i class="fa-solid fa-comment-dots"></i></div>
                            <div class="stat-card-number"><?= $total_unread_fb ?></div>
                            <div class="stat-card-label">Pengaduan Unread</div>
                        </div>
                        <div class="stat-card glass" style="background:white; border-left: 4px solid var(--info);">
                            <div class="stat-card-icon flex-center"><i class="fa-solid fa-folder-open"></i></div>
                            <div class="stat-card-number"><?= $total_docs ?></div>
                            <div class="stat-card-label">Dokumen Publik</div>
                        </div>
                    </div>

                    <!-- Recent Feedback -->
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h3>Pengaduan & Aspirasi Warga Terbaru</h3>
                            <button class="btn btn-secondary btn-sm" onclick="switchAdminTab('feedbacks')">Lihat Semua</button>
                        </div>
                        <div class="admin-card-body">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Nama Warga</th>
                                            <th>Subjek</th>
                                            <th>Tanggal Masuk</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $recent_feedbacks = array_slice($feedbacks_list, 0, 5);
                                        if (empty($recent_feedbacks)): 
                                        ?>
                                            <tr><td colspan="5" class="text-center">Belum ada aspirasi atau pengaduan masuk.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($recent_feedbacks as $fb): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= htmlspecialchars($fb['name']) ?></strong><br>
                                                        <span style="font-size:0.75rem; color:var(--text-light);"><?= htmlspecialchars($fb['email']) ?></span>
                                                    </td>
                                                    <td><?= htmlspecialchars($fb['subject']) ?></td>
                                                    <td><?= date('d M Y H:i', strtotime($fb['created_at'])) ?></td>
                                                    <td>
                                                        <span class="badge <?= $fb['status'] === 'Belum Dibaca' ? 'badge-danger' : 'badge-success' ?>"><?= htmlspecialchars($fb['status']) ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if ($fb['status'] === 'Belum Dibaca'): ?>
                                                            <a href="actions.php?action=update_feedback_status&id=<?= $fb['id'] ?>" class="btn btn-success btn-sm"><i class="fa-solid fa-check"></i> Tandai Selesai</a>
                                                        <?php else: ?>
                                                            <span style="font-size:0.8rem; color:var(--text-light);"><i class="fa-solid fa-circle-check"></i> Selesai ditinjau</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. APPARATUS PANE -->
                <div id="pane-apparatus" class="admin-pane <?= $active_tab === 'apparatus' ? 'active' : '' ?>">
                    <div style="display:grid; grid-template-columns: 0.8fr 1.2fr; gap:30px;">
                        
                        <!-- Add Form -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3>Tambah Aparatur Desa</h3>
                            </div>
                            <div class="admin-card-body">
                                <form action="actions.php?action=add_apparatus" method="POST" enctype="multipart/form-data">
                                    <div class="form-group mb-4">
                                        <label for="app_name">Nama Lengkap</label>
                                        <input type="text" id="app_name" name="name" required placeholder="Contoh: Joko Widodo, S.H." style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="app_role">Jabatan</label>
                                        <input type="text" id="app_role" name="role" required placeholder="Contoh: Kepala Dusun I, Kaur Umum" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="app_order">Urutan Tampilan</label>
                                        <input type="number" id="app_order" name="display_order" value="0" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="app_photo">Foto Aparatur (JPG/PNG)</label>
                                        <input type="file" id="app_photo" name="photo" accept="image/*" style="width:100%;">
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                                        <i class="fa-solid fa-plus"></i> Tambahkan Aparatur
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- List table -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3>Daftar Aparatur Desa Aktif</h3>
                            </div>
                            <div class="admin-card-body">
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Foto</th>
                                                <th>Nama</th>
                                                <th>Jabatan</th>
                                                <th>Urutan</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($apparatus_list)): ?>
                                                <tr><td colspan="5" class="text-center">Belum ada data aparatur desa.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($apparatus_list as $app): ?>
                                                    <tr>
                                                        <td>
                                                            <?php if (!empty($app['photo']) && file_exists(UPLOAD_DIR . '/apparatus/' . $app['photo'])): ?>
                                                                <img src="uploads/apparatus/<?= $app['photo'] ?>" alt="" style="width:40px; height:40px; object-fit:cover; border-radius:50px;">
                                                            <?php else: ?>
                                                                <div class="flex-center" style="width:40px; height:40px; border-radius:50px; background:#e2e8f0; color:#475569;"><i class="fa-solid fa-user"></i></div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><strong><?= htmlspecialchars($app['name']) ?></strong></td>
                                                        <td><?= htmlspecialchars($app['role']) ?></td>
                                                        <td><?= $app['display_order'] ?></td>
                                                        <td>
                                                            <button class="btn btn-warning btn-sm" onclick="openEditApparatusModal(<?= $app['id'] ?>, <?= htmlspecialchars(json_encode($app['name'])) ?>, <?= htmlspecialchars(json_encode($app['role'])) ?>, <?= $app['display_order'] ?>)"><i class="fa-solid fa-pen-to-square"></i></button>
                                                            <a href="actions.php?action=delete_apparatus&id=<?= $app['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus aparatur ini?')"><i class="fa-solid fa-trash"></i></a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. DEMOGRAPHICS PANE -->
                <div id="pane-demographics" class="admin-pane <?= $active_tab === 'demographics' ? 'active' : '' ?>">
                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h3>Kelola Data Penduduk & Kependudukan</h3>
                        </div>
                        <div class="admin-card-body">
                            <form action="actions.php?action=update_demographics" method="POST">
                                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:30px;">
                                    
                                    <?php foreach ($demo_groups as $cat => $items): ?>
                                        <div class="admin-card" style="margin-bottom:0; box-shadow:none; border:1px solid var(--border-color);">
                                            <div class="admin-card-header" style="background:#f8faf9;">
                                                <h4 style="font-size:1rem; color:var(--primary);"><i class="fa-solid fa-chart-simple"></i> Kategori: <?= htmlspecialchars($cat) ?></h4>
                                            </div>
                                            <div class="admin-card-body" style="display:flex; flex-direction:column; gap:12px;">
                                                <?php foreach ($items as $item): ?>
                                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px;">
                                                        <label style="font-weight:500; font-size:0.9rem; flex-grow:1;"><?= htmlspecialchars($item['label']) ?></label>
                                                        <input type="number" name="counts[<?= htmlspecialchars($item['category'] . ':' . $item['label']) ?>]" value="<?= $item['count'] ?>" min="0" required style="width:120px; padding:6px 12px;">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                </div>
                                <div class="mt-4 text-center">
                                    <button type="submit" class="btn btn-success" style="padding:14px 40px;">
                                        <i class="fa-solid fa-floppy-disk"></i> Simpan Seluruh Pembaruan Penduduk
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- 4. APBDES FINANCES PANE -->
                <div id="pane-finances" class="admin-pane <?= $active_tab === 'finances' ? 'active' : '' ?>">
                    <div style="display:grid; grid-template-columns: 0.8fr 1.2fr; gap:30px;">
                        
                        <!-- Add Form -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3>Tambah Rincian Anggaran APBDes</h3>
                            </div>
                            <div class="admin-card-body">
                                <form action="actions.php?action=add_finance" method="POST">
                                    <div class="form-group mb-4">
                                        <label for="fin_type">Tipe Anggaran</label>
                                        <select id="fin_type" name="type" required style="width:100%;">
                                            <option value="Pendapatan">Pendapatan Desa</option>
                                            <option value="Belanja">Belanja Desa</option>
                                            <option value="Pembiayaan">Pembiayaan Desa</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="fin_category">Uraian / Kategori</label>
                                        <input type="text" id="fin_category" name="category" required placeholder="Contoh: Dana Desa (DD), Bidang Pembangunan" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="fin_budget">Jumlah Anggaran (Rp)</label>
                                        <input type="number" id="fin_budget" name="budget" required min="0" placeholder="0" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="fin_realization">Jumlah Realisasi (Rp)</label>
                                        <input type="number" id="fin_realization" name="realization" required min="0" placeholder="0" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="fin_year">Tahun Anggaran</label>
                                        <input type="number" id="fin_year" name="year" value="2026" required style="width:100%;">
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                                        <i class="fa-solid fa-plus"></i> Tambah Anggaran
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- List table -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3>Rincian APBDes Terdaftar</h3>
                            </div>
                            <div class="admin-card-body">
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Tipe</th>
                                                <th>Uraian Kategori</th>
                                                <th>Anggaran</th>
                                                <th>Realisasi</th>
                                                <th>Tahun</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($finances_list)): ?>
                                                <tr><td colspan="6" class="text-center">Belum ada rincian anggaran terdaftar.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($finances_list as $fin): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge <?= $fin['type'] === 'Pendapatan' ? 'badge-success' : ($fin['type'] === 'Belanja' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($fin['type']) ?></span>
                                                        </td>
                                                        <td><strong><?= htmlspecialchars($fin['category']) ?></strong></td>
                                                        <td><?= format_rupiah($fin['budget']) ?></td>
                                                        <td><?= format_rupiah($fin['realization']) ?></td>
                                                        <td><?= $fin['year'] ?></td>
                                                        <td>
                                                            <button class="btn btn-warning btn-sm" onclick="openEditFinanceModal(<?= $fin['id'] ?>, '<?= $fin['type'] ?>', <?= htmlspecialchars(json_encode($fin['category'])) ?>, <?= $fin['budget'] ?>, <?= $fin['realization'] ?>, <?= $fin['year'] ?>)"><i class="fa-solid fa-pen-to-square"></i></button>
                                                            <a href="actions.php?action=delete_finance&id=<?= $fin['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data anggaran ini?')"><i class="fa-solid fa-trash"></i></a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5. NEWS & ANNOUNCEMENT PANE -->
                <div id="pane-news" class="admin-pane <?= $active_tab === 'news' ? 'active' : '' ?>">
                    <div style="display:grid; grid-template-columns: 0.8fr 1.2fr; gap:30px;">
                        
                        <!-- Add Form -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3><i class="fa-solid fa-plus-circle" style="color:var(--primary);"></i> Tambah Berita / Pengumuman</h3>
                            </div>
                            <div class="admin-card-body">
                                <form action="actions.php?action=add_news" method="POST" enctype="multipart/form-data" id="formAddNews">
                                    <div class="form-group mb-4">
                                        <label for="news_title">Judul Berita / Pengumuman</label>
                                        <input type="text" id="news_title" name="title" required placeholder="Masukkan judul utama" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="news_type">Kategori</label>
                                        <select id="news_type" name="type" required style="width:100%;">
                                            <option value="Berita">Berita Kegiatan</option>
                                            <option value="Pengumuman">Pengumuman Penting</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="news_content">Isi Konten</label>
                                        <textarea id="news_content" name="content" required placeholder="Tuliskan isi berita selengkapnya..." style="width:100%; min-height:150px;"></textarea>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label>Gambar Pendukung (JPG/PNG/GIF)</label>
                                        <div class="upload-drop-zone" id="newsImageDrop" onclick="document.getElementById('news_image').click()">
                                            <i class="fa-solid fa-image" style="font-size:2rem; color:var(--primary-light); margin-bottom:8px;"></i>
                                            <p>Klik atau seret gambar ke sini</p>
                                            <span id="newsImageName" style="font-size:0.8rem; color:var(--text-light);">Format: JPG, PNG, GIF (Maks. 5MB)</span>
                                        </div>
                                        <input type="file" id="news_image" name="image" accept="image/*" style="display:none;" onchange="previewUploadImage(this, 'newsImageDrop', 'newsImageName')">
                                        <div id="newsImagePreview" style="display:none; margin-top:10px; position:relative;">
                                            <img id="newsImagePreviewImg" src="" alt="Preview" style="width:100%; height:160px; object-fit:cover; border-radius:8px;">
                                            <button type="button" onclick="clearImagePreview('news_image','newsImagePreview','newsImageDrop')" style="position:absolute; top:6px; right:6px; background:#ef4444; color:white; border:none; border-radius:50%; width:24px; height:24px; cursor:pointer; display:flex; align-items:center; justify-content:center;"><i class="fa-solid fa-xmark"></i></button>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                                        <i class="fa-solid fa-paper-plane"></i> Publikasikan Konten
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- List table -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3>Daftar Berita & Pengumuman</h3>
                                <span class="badge badge-success"><?= count($news_list) ?> Total</span>
                            </div>
                            <div class="admin-card-body">
                                <!-- Filter Tabs -->
                                <div style="display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap;">
                                    <button class="tab-btn active" onclick="filterNewsTable('all', this)" style="padding:6px 14px; font-size:0.85rem;">Semua</button>
                                    <button class="tab-btn" onclick="filterNewsTable('Berita', this)" style="padding:6px 14px; font-size:0.85rem;">Berita</button>
                                    <button class="tab-btn" onclick="filterNewsTable('Pengumuman', this)" style="padding:6px 14px; font-size:0.85rem;">Pengumuman</button>
                                </div>
                                <div class="table-responsive">
                                    <table class="data-table" id="newsTable">
                                        <thead>
                                            <tr>
                                                <th>Gambar</th>
                                                <th>Judul & Isi</th>
                                                <th>Tipe</th>
                                                <th>Tanggal</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($news_list)): ?>
                                                <tr><td colspan="5" class="text-center" style="padding:30px;"><i class="fa-regular fa-newspaper" style="font-size:2rem; color:var(--text-light); display:block; margin-bottom:8px;"></i>Belum ada berita atau pengumuman dipublikasikan.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($news_list as $item): ?>
                                                    <tr data-type="<?= $item['type'] ?>">
                                                        <td>
                                                            <?php if (!empty($item['image']) && file_exists(UPLOAD_DIR . '/news/' . $item['image'])): ?>
                                                                <img src="uploads/news/<?= $item['image'] ?>" alt="" style="width:64px; height:48px; object-fit:cover; border-radius:6px; cursor:pointer;" onclick="openImageLightbox('uploads/news/<?= $item['image'] ?>')">
                                                            <?php else: ?>
                                                                <div class="flex-center" style="width:64px; height:48px; border-radius:6px; background:#e2e8f0; color:#475569;"><i class="fa-solid fa-newspaper"></i></div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <strong style="display:block;"><?= htmlspecialchars($item['title']) ?></strong>
                                                            <span style="font-size:0.75rem; color:var(--text-light); display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;"><?= htmlspecialchars(substr($item['content'], 0, 100)) ?>...</span>
                                                        </td>
                                                        <td>
                                                            <span class="badge <?= $item['type'] === 'Pengumuman' ? 'badge-warning' : 'badge-success' ?>"><?= htmlspecialchars($item['type']) ?></span>
                                                        </td>
                                                        <td style="white-space:nowrap;"><?= date('d M Y', strtotime($item['created_at'])) ?></td>
                                                        <td style="white-space:nowrap;">
                                                            <button class="btn btn-warning btn-sm" title="Edit" onclick="openEditNewsModal(<?= $item['id'] ?>, <?= htmlspecialchars(json_encode($item['title'])) ?>, '<?= $item['type'] ?>', <?= htmlspecialchars(json_encode($item['content'])) ?>, '<?= !empty($item['image']) ? 'uploads/news/'.$item['image'] : '' ?>')"><i class="fa-solid fa-pen-to-square"></i></button>
                                                            <a href="actions.php?action=delete_news&id=<?= $item['id'] ?>" class="btn btn-danger btn-sm" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus konten berita ini?')"><i class="fa-solid fa-trash"></i></a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6. GALLERY PANE -->
                <div id="pane-gallery" class="admin-pane <?= $active_tab === 'gallery' ? 'active' : '' ?>">
                    <div style="display:grid; grid-template-columns: 0.8fr 1.2fr; gap:30px;">
                        
                        <!-- Add Form -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3><i class="fa-solid fa-images" style="color:var(--primary);"></i> Unggah Foto Kegiatan</h3>
                            </div>
                            <div class="admin-card-body">
                                <form action="actions.php?action=add_gallery" method="POST" enctype="multipart/form-data" id="formAddGallery">
                                    <div class="form-group mb-4">
                                        <label for="gal_title">Judul / Keterangan Foto</label>
                                        <input type="text" id="gal_title" name="title" required placeholder="Contoh: Gotong Royong Dusun I" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label>File Foto Kegiatan (JPG/PNG/GIF)</label>
                                        <div class="upload-drop-zone" id="galImageDrop" onclick="document.getElementById('gal_image').click()">
                                            <i class="fa-solid fa-camera" style="font-size:2rem; color:var(--primary-light); margin-bottom:8px;"></i>
                                            <p>Klik atau seret foto ke sini</p>
                                            <span id="galImageName" style="font-size:0.8rem; color:var(--text-light);">Format: JPG, PNG, GIF (Maks. 5MB)</span>
                                        </div>
                                        <input type="file" id="gal_image" name="image" accept="image/*" required style="display:none;" onchange="previewUploadImage(this, 'galImageDrop', 'galImageName')">
                                        <div id="galImagePreview" style="display:none; margin-top:10px; position:relative;">
                                            <img id="galImagePreviewImg" src="" alt="Preview" style="width:100%; height:180px; object-fit:cover; border-radius:8px;">
                                            <button type="button" onclick="clearImagePreview('gal_image','galImagePreview','galImageDrop')" style="position:absolute; top:6px; right:6px; background:#ef4444; color:white; border:none; border-radius:50%; width:24px; height:24px; cursor:pointer; display:flex; align-items:center; justify-content:center;"><i class="fa-solid fa-xmark"></i></button>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                                        <i class="fa-solid fa-cloud-arrow-up"></i> Unggah ke Galeri
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Gallery items grid -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3>Koleksi Galeri Desa</h3>
                                <span class="badge badge-success"><?= count($gallery_list) ?> Foto</span>
                            </div>
                            <div class="admin-card-body">
                                <?php if (empty($gallery_list)): ?>
                                    <div class="text-center" style="padding:50px 20px; color:var(--text-light);">
                                        <i class="fa-regular fa-images" style="font-size:3rem; display:block; margin-bottom:12px;"></i>
                                        <p>Belum ada foto dalam galeri desa.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="gallery-grid" style="grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap:16px;">
                                        <?php foreach ($gallery_list as $gal): ?>
                                            <div class="gallery-admin-card">
                                                <div class="gallery-admin-img-wrap" onclick="openImageLightbox('uploads/gallery/<?= $gal['image'] ?>', <?= htmlspecialchars(json_encode($gal['title'])) ?>)">
                                                    <?php if (!empty($gal['image']) && file_exists(UPLOAD_DIR . '/gallery/' . $gal['image'])): ?>
                                                        <img src="uploads/gallery/<?= $gal['image'] ?>" alt="<?= htmlspecialchars($gal['title']) ?>">
                                                    <?php else: ?>
                                                        <div class="flex-center" style="height:100%; color:var(--text-light);"><i class="fa-solid fa-image" style="font-size:2rem;"></i></div>
                                                    <?php endif; ?>
                                                    <div class="gallery-admin-overlay"><i class="fa-solid fa-eye"></i></div>
                                                </div>
                                                <div class="gallery-admin-info">
                                                    <p class="gallery-admin-title"><?= htmlspecialchars($gal['title']) ?></p>
                                                    <span style="font-size:0.7rem; color:var(--text-light);"><?= date('d M Y', strtotime($gal['created_at'])) ?></span>
                                                    <div style="display:flex; gap:6px; margin-top:8px;">
                                                        <button class="btn btn-warning btn-sm" style="flex:1; justify-content:center;" title="Edit judul" onclick="openEditGalleryModal(<?= $gal['id'] ?>, <?= htmlspecialchars(json_encode($gal['title'])) ?>)"><i class="fa-solid fa-pen"></i></button>
                                                        <a href="actions.php?action=delete_gallery&id=<?= $gal['id'] ?>" class="btn btn-danger btn-sm" style="flex:1; justify-content:center;" title="Hapus" onclick="return confirm('Hapus foto ini dari galeri?')"><i class="fa-solid fa-trash"></i></a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 7. DOCUMENTS PANE -->
                <div id="pane-documents" class="admin-pane <?= $active_tab === 'documents' ? 'active' : '' ?>">
                    <div style="display:grid; grid-template-columns: 0.8fr 1.2fr; gap:30px;">
                        
                        <!-- Add Form -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3><i class="fa-solid fa-file-circle-plus" style="color:var(--primary);"></i> Unggah Dokumen Publik</h3>
                            </div>
                            <div class="admin-card-body">
                                <form action="actions.php?action=add_document" method="POST" enctype="multipart/form-data" id="formAddDocument">
                                    <div class="form-group mb-4">
                                        <label for="doc_title">Judul Dokumen</label>
                                        <input type="text" id="doc_title" name="title" required placeholder="Contoh: RKPDes Desa Way Ilahan 2026" style="width:100%;">
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="doc_category">Kategori Dokumen</label>
                                        <select id="doc_category" name="category" style="width:100%;">
                                            <option value="Peraturan Desa">Peraturan Desa</option>
                                            <option value="Laporan Keuangan">Laporan Keuangan</option>
                                            <option value="Program Kerja">Program Kerja (RKPDes)</option>
                                            <option value="Surat Edaran">Surat Edaran</option>
                                            <option value="Dokumen Lainnya">Dokumen Lainnya</option>
                                        </select>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label for="doc_desc">Deskripsi Singkat</label>
                                        <textarea id="doc_desc" name="description" placeholder="Keterangan singkat mengenai isi dokumen" style="width:100%; min-height:80px;"></textarea>
                                    </div>
                                    <div class="form-group mb-4">
                                        <label>File Dokumen (PDF, Word, Excel, ZIP)</label>
                                        <div class="upload-drop-zone" id="docFileDrop" onclick="document.getElementById('doc_file').click()">
                                            <i class="fa-solid fa-file-arrow-up" style="font-size:2rem; color:var(--primary-light); margin-bottom:8px;"></i>
                                            <p>Klik atau seret file ke sini</p>
                                            <span id="docFileName" style="font-size:0.8rem; color:var(--text-light);">Format: PDF, DOC, DOCX, XLS, XLSX, ZIP</span>
                                        </div>
                                        <input type="file" id="doc_file" name="document_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.zip" required style="display:none;" onchange="previewDocFile(this, 'docFileDrop', 'docFileName')">
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                                        <i class="fa-solid fa-file-arrow-up"></i> Unggah Dokumen
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- List table -->
                        <div class="admin-card">
                            <div class="admin-card-header">
                                <h3>Dokumen Publik Terdaftar</h3>
                                <span class="badge badge-success"><?= count($documents_list) ?> Dokumen</span>
                            </div>
                            <div class="admin-card-body">
                                <div class="table-responsive">
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th style="width:40px;">Tipe</th>
                                                <th>Nama Dokumen</th>
                                                <th>Kategori</th>
                                                <th>Keterangan</th>
                                                <th>Tanggal</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($documents_list)): ?>
                                                <tr><td colspan="6" class="text-center" style="padding:30px;"><i class="fa-regular fa-folder-open" style="font-size:2rem; color:var(--text-light); display:block; margin-bottom:8px;"></i>Belum ada dokumen yang diunggah.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($documents_list as $doc): ?>
                                                    <?php
                                                        $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
                                                        $icon_map = ['pdf' => 'fa-file-pdf', 'doc' => 'fa-file-word', 'docx' => 'fa-file-word', 'xls' => 'fa-file-excel', 'xlsx' => 'fa-file-excel', 'zip' => 'fa-file-zipper'];
                                                        $color_map = ['pdf' => '#ef4444', 'doc' => '#3b82f6', 'docx' => '#3b82f6', 'xls' => '#10b981', 'xlsx' => '#10b981', 'zip' => '#f59e0b'];
                                                        $doc_icon = $icon_map[$ext] ?? 'fa-file';
                                                        $doc_color = $color_map[$ext] ?? '#6b7280';
                                                        $cat = $doc['category'] ?? 'Dokumen Lainnya';
                                                    ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?= htmlspecialchars($doc['title']) ?></strong><br>
                                                            <span style="font-size:0.75rem; color:var(--text-light);"><i class="fa-regular fa-file"></i> <?= htmlspecialchars($doc['file_path']) ?></span>
                                                        </td>
                                                        <td><?= htmlspecialchars($doc['description']) ?></td>
                                                        <td><?= date('d M Y', strtotime($doc['created_at'])) ?></td>
                                                        <td>
                                                            <a href="actions.php?action=delete_document&id=<?= $doc['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus berkas dokumen ini?')"><i class="fa-solid fa-trash"></i></a>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 8. FEEDBACKS PANE -->
                <div id="pane-feedbacks" class="admin-pane <?= $active_tab === 'feedbacks' ? 'active' : '' ?>">
                    <!-- Summary Stats -->
                    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:24px;">
                        <?php
                            $fb_total = count($feedbacks_list);
                            $fb_unread = array_filter($feedbacks_list, fn($f) => $f['status'] === 'Belum Dibaca');
                            $fb_done = array_filter($feedbacks_list, fn($f) => $f['status'] !== 'Belum Dibaca');
                        ?>
                        <div class="admin-card" style="margin-bottom:0; padding:20px; text-align:center;">
                            <div style="font-size:2rem; font-weight:800; color:var(--primary-dark);"><?= $fb_total ?></div>
                            <div style="font-size:0.8rem; color:var(--text-light); text-transform:uppercase; font-weight:600;">Total Pengaduan</div>
                        </div>
                        <div class="admin-card" style="margin-bottom:0; padding:20px; text-align:center; border-left:4px solid var(--danger);">
                            <div style="font-size:2rem; font-weight:800; color:var(--danger);"><?= count($fb_unread) ?></div>
                            <div style="font-size:0.8rem; color:var(--text-light); text-transform:uppercase; font-weight:600;">Belum Dibaca</div>
                        </div>
                        <div class="admin-card" style="margin-bottom:0; padding:20px; text-align:center; border-left:4px solid var(--success);">
                            <div style="font-size:2rem; font-weight:800; color:var(--success);"><?= count($fb_done) ?></div>
                            <div style="font-size:0.8rem; color:var(--text-light); text-transform:uppercase; font-weight:600;">Selesai Ditinjau</div>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card-header">
                            <h3><i class="fa-solid fa-inbox" style="color:var(--primary);"></i> Kotak Aspirasi & Laporan Pengaduan Warga</h3>
                            <div style="display:flex; gap:8px;">
                                <button class="tab-btn active" onclick="filterFeedbackTable('all', this)" style="padding:6px 12px; font-size:0.8rem;">Semua</button>
                                <button class="tab-btn" onclick="filterFeedbackTable('Belum Dibaca', this)" style="padding:6px 12px; font-size:0.8rem;">Belum Dibaca</button>
                                <button class="tab-btn" onclick="filterFeedbackTable('Selesai', this)" style="padding:6px 12px; font-size:0.8rem;">Selesai</button>
                            </div>
                        </div>
                        <div class="admin-card-body">
                            <?php if (empty($feedbacks_list)): ?>
                                <div class="text-center" style="padding:60px 20px; color:var(--text-light);">
                                    <i class="fa-regular fa-envelope-open" style="font-size:3.5rem; display:block; margin-bottom:16px;"></i>
                                    <h3 style="color:var(--text-light); font-weight:500;">Kotak Pengaduan Kosong</h3>
                                    <p>Belum ada warga yang mengirim aspirasi atau pengaduan.</p>
                                </div>
                            <?php else: ?>
                                <div style="display:flex; flex-direction:column; gap:12px;" id="feedbackListContainer">
                                    <?php foreach ($feedbacks_list as $fb): ?>
                                        <div class="feedback-item-card" data-status="<?= $fb['status'] ?>">
                                            <div class="feedback-item-header">
                                                <div style="display:flex; align-items:center; gap:12px;">
                                                    <div class="feedback-avatar"><?= strtoupper(substr($fb['name'], 0, 2)) ?></div>
                                                    <div>
                                                        <strong style="color:var(--text-title); font-size:1rem;"><?= htmlspecialchars($fb['name']) ?></strong><br>
                                                        <span style="font-size:0.8rem; color:var(--text-light);"><i class="fa-regular fa-envelope"></i> <?= htmlspecialchars($fb['email']) ?> &bull; <i class="fa-regular fa-clock"></i> <?= date('d M Y, H:i', strtotime($fb['created_at'])) ?></span>
                                                    </div>
                                                </div>
                                                <div style="display:flex; align-items:center; gap:8px;">
                                                    <span class="badge <?= $fb['status'] === 'Belum Dibaca' ? 'badge-danger' : 'badge-success' ?>">
                                                        <i class="fa-solid <?= $fb['status'] === 'Belum Dibaca' ? 'fa-circle-exclamation' : 'fa-circle-check' ?>"></i> <?= htmlspecialchars($fb['status']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="feedback-item-subject">
                                                <i class="fa-solid fa-tag" style="color:var(--primary-light);"></i> <strong><?= htmlspecialchars($fb['subject']) ?></strong>
                                            </div>
                                            <div class="feedback-item-message">
                                                <?= nl2br(htmlspecialchars($fb['message'])) ?>
                                            </div>
                                            <div class="feedback-item-actions">
                                                <?php if ($fb['status'] === 'Belum Dibaca'): ?>
                                                    <a href="actions.php?action=update_feedback_status&id=<?= $fb['id'] ?>" class="btn btn-success btn-sm"><i class="fa-solid fa-check"></i> Tandai Selesai</a>
                                                <?php else: ?>
                                                    <span style="font-size:0.8rem; color:var(--success);"><i class="fa-solid fa-circle-check"></i> Sudah ditinjau</span>
                                                <?php endif; ?>
                                                <a href="mailto:<?= htmlspecialchars($fb['email']) ?>?subject=Re: <?= urlencode($fb['subject']) ?>" class="btn btn-info btn-sm"><i class="fa-solid fa-reply"></i> Balas via Email</a>
                                                <a href="actions.php?action=delete_feedback&id=<?= $fb['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data pengaduan ini?')"><i class="fa-solid fa-trash"></i> Hapus</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 9. SETTINGS PANE -->
                <div id="pane-settings" class="admin-pane <?= $active_tab === 'settings' ? 'active' : '' ?>">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:30px;">
                        
                        <!-- LEFT: Account Profile -->
                        <div style="display:flex; flex-direction:column; gap:24px;">
                            <!-- Profile Card -->
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h3><i class="fa-solid fa-circle-user" style="color:var(--primary);"></i> Profil Akun Administrator</h3>
                                </div>
                                <div class="admin-card-body">
                                    <!-- Avatar Display -->
                                    <div style="text-align:center; margin-bottom:24px;">
                                        <div id="avatarPreviewWrap" style="position:relative; display:inline-block;">
                                            <?php if (!empty($admin_profile['photo']) && file_exists(UPLOAD_DIR . '/admin/' . $admin_profile['photo'])): ?>
                                                <img id="adminAvatarImg" src="uploads/admin/<?= $admin_profile['photo'] ?>" style="width:100px; height:100px; border-radius:50%; object-fit:cover; border:4px solid var(--primary); box-shadow:var(--shadow-md);">
                                            <?php else: ?>
                                                <div id="adminAvatarText" class="admin-avatar" style="width:100px; height:100px; font-size:2rem; border:4px solid var(--primary); box-shadow:var(--shadow-md);"><?= strtoupper(substr($_SESSION['admin_username'], 0, 2)) ?></div>
                                                <img id="adminAvatarImg" src="" style="width:100px; height:100px; border-radius:50%; object-fit:cover; border:4px solid var(--primary); box-shadow:var(--shadow-md); display:none;">
                                            <?php endif; ?>
                                            <label for="admin_photo" style="position:absolute; bottom:0; right:0; width:30px; height:30px; background:var(--primary); color:white; border-radius:50%; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:var(--shadow-sm);" title="Ganti foto">
                                                <i class="fa-solid fa-camera" style="font-size:0.75rem;"></i>
                                            </label>
                                        </div>
                                        <p style="margin-top:10px; font-size:0.85rem; color:var(--text-light);">Klik ikon kamera untuk ganti foto profil</p>
                                    </div>

                                    <form action="actions.php?action=update_settings" method="POST" enctype="multipart/form-data">
                                        <input type="file" id="admin_photo" name="admin_photo" accept="image/*" style="display:none;" onchange="previewAdminAvatar(this)">
                                        <div class="form-group mb-4">
                                            <label for="set_fullname">Nama Lengkap Admin</label>
                                            <input type="text" id="set_fullname" name="fullname" value="<?= htmlspecialchars($admin_profile['fullname'] ?? '') ?>" placeholder="Masukkan nama lengkap" style="width:100%;">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label for="set_email">Email Administrator</label>
                                            <input type="email" id="set_email" name="email" value="<?= htmlspecialchars($admin_profile['email'] ?? '') ?>" placeholder="admin@desawayilahan.go.id" style="width:100%;">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label for="set_user">Username Login</label>
                                            <input type="text" id="set_user" name="username" value="<?= htmlspecialchars($_SESSION['admin_username']) ?>" required style="width:100%;">
                                        </div>
                                        <hr style="border:none; border-top:1px solid var(--border-color); margin:16px 0;">
                                        <p style="font-size:0.85rem; color:var(--text-light); margin-bottom:12px;"><i class="fa-solid fa-lock"></i> Ubah Password (kosongkan jika tidak ingin mengubah)</p>
                                        <div class="form-group mb-4">
                                            <label for="set_pw">Password Baru</label>
                                            <div style="position:relative;">
                                                <input type="password" id="set_pw" name="new_password" placeholder="Masukkan password baru" style="width:100%; padding-right:44px;">
                                                <button type="button" onclick="togglePasswordVis('set_pw','eyeIcon1')" style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-light); cursor:pointer;"><i id="eyeIcon1" class="fa-solid fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <div class="form-group mb-4">
                                            <label for="set_pw_conf">Konfirmasi Password Baru</label>
                                            <div style="position:relative;">
                                                <input type="password" id="set_pw_conf" name="confirm_password" placeholder="Ulangi password baru" style="width:100%; padding-right:44px;">
                                                <button type="button" onclick="togglePasswordVis('set_pw_conf','eyeIcon2')" style="position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:var(--text-light); cursor:pointer;"><i id="eyeIcon2" class="fa-solid fa-eye"></i></button>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-success" style="width:100%; justify-content:center; padding:12px;">
                                            <i class="fa-solid fa-floppy-disk"></i> Simpan Pengaturan Akun
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- RIGHT: Village Info & System Info -->
                        <div style="display:flex; flex-direction:column; gap:24px;">
                            <!-- Village Profile Settings -->
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h3><i class="fa-solid fa-house-flag" style="color:var(--primary);"></i> Pengaturan Profil Desa</h3>
                                </div>
                                <div class="admin-card-body">
                                    <form action="actions.php?action=update_village_settings" method="POST">
                                        <div class="form-group mb-4">
                                            <label>Nama Desa</label>
                                            <input type="text" name="village_name" value="Way Ilahan" style="width:100%;" placeholder="Nama desa">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label>Kecamatan</label>
                                            <input type="text" name="subdistrict" value="Bulok" style="width:100%;" placeholder="Nama kecamatan">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label>Kabupaten / Kota</label>
                                            <input type="text" name="regency" value="Tanggamus" style="width:100%;" placeholder="Nama kabupaten">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label>Provinsi</label>
                                            <input type="text" name="province" value="Lampung" style="width:100%;" placeholder="Nama provinsi">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label>Kode Pos</label>
                                            <input type="text" name="postal_code" value="35385" style="width:100%;" placeholder="Kode pos">
                                        </div>
                                        <div class="form-group mb-4">
                                            <label>Nomor Telepon Kantor Desa</label>
                                            <input type="text" name="phone" value="" style="width:100%;" placeholder="Contoh: (0722) 123456">
                                        </div>
                                        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">
                                            <i class="fa-solid fa-floppy-disk"></i> Simpan Profil Desa
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- System Info Card -->
                            <div class="admin-card">
                                <div class="admin-card-header">
                                    <h3><i class="fa-solid fa-circle-info" style="color:var(--primary);"></i> Informasi Sistem</h3>
                                </div>
                                <div class="admin-card-body">
                                    <div style="display:flex; flex-direction:column; gap:12px;">
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-solid fa-code-branch"></i> Versi Aplikasi</span>
                                            <strong style="font-size:0.85rem;">SIDATRA v2.0</strong>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-brands fa-php"></i> PHP Version</span>
                                            <strong style="font-size:0.85rem;"><?= phpversion() ?></strong>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-solid fa-database"></i> Database</span>
                                            <strong style="font-size:0.85rem;">SQLite 3</strong>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-solid fa-newspaper"></i> Total Berita</span>
                                            <strong style="font-size:0.85rem;"><?= $total_news ?> Konten</strong>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-solid fa-images"></i> Total Galeri</span>
                                            <strong style="font-size:0.85rem;"><?= $total_gallery ?> Foto</strong>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-solid fa-folder-open"></i> Total Dokumen</span>
                                            <strong style="font-size:0.85rem;"><?= $total_docs ?> File</strong>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-solid fa-comment-dots"></i> Total Pengaduan</span>
                                            <strong style="font-size:0.85rem;"><?= count($feedbacks_list) ?> Pesan</strong>
                                        </div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; padding:10px; background:var(--bg-main); border-radius:8px;">
                                            <span style="font-size:0.85rem; color:var(--text-light);"><i class="fa-regular fa-clock"></i> Terakhir Login</span>
                                            <strong style="font-size:0.85rem;"><?= !empty($admin_profile['last_login']) ? date('d M Y H:i', strtotime($admin_profile['last_login'])) : 'Baru saja' ?></strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </main>

        </div>

        <!-- --- EDIT MODALS --- -->

        <!-- A. Edit Apparatus Modal -->
        <div class="modal-overlay" id="editApparatusModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fa-solid fa-user-pen"></i> Ubah Data Aparatur Desa</h3>
                    <button class="close-modal" id="closeEditAppModal">&times;</button>
                </div>
                <div class="modal-body">
                    <form action="actions.php?action=edit_apparatus" method="POST" enctype="multipart/form-data">
                        <input type="hidden" id="edit_app_id" name="id">
                        <div class="form-group mb-4">
                            <label for="edit_app_name">Nama Lengkap</label>
                            <input type="text" id="edit_app_name" name="name" required style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_app_role">Jabatan</label>
                            <input type="text" id="edit_app_role" name="role" required style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_app_order">Urutan Tampilan</label>
                            <input type="number" id="edit_app_order" name="display_order" required style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_app_photo">Foto Baru (Kosongkan jika tidak diganti)</label>
                            <input type="file" id="edit_app_photo" name="photo" accept="image/*" style="width:100%;">
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%; justify-content:center;">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- B. Edit Finance Modal -->
        <div class="modal-overlay" id="editFinanceModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3><i class="fa-solid fa-pen-to-square"></i> Ubah Data Anggaran APBDes</h3>
                    <button class="close-modal" id="closeEditFinModal">&times;</button>
                </div>
                <div class="modal-body">
                    <form action="actions.php?action=edit_finance" method="POST">
                        <input type="hidden" id="edit_fin_id" name="id">
                        <div class="form-group mb-4">
                            <label for="edit_fin_type">Tipe Anggaran</label>
                            <select id="edit_fin_type" name="type" required style="width:100%;">
                                <option value="Pendapatan">Pendapatan Desa</option>
                                <option value="Belanja">Belanja Desa</option>
                                <option value="Pembiayaan">Pembiayaan Desa</option>
                            </select>
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_fin_category">Uraian / Kategori</label>
                            <input type="text" id="edit_fin_category" name="category" required style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_fin_budget">Anggaran (Rp)</label>
                            <input type="number" id="edit_fin_budget" name="budget" required min="0" style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_fin_realization">Realisasi (Rp)</label>
                            <input type="number" id="edit_fin_realization" name="realization" required min="0" style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_fin_year">Tahun Anggaran</label>
                            <input type="number" id="edit_fin_year" name="year" required style="width:100%;">
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%; justify-content:center;">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- C. Edit News Modal -->
        <div class="modal-overlay" id="editNewsModal">
            <div class="modal-content" style="max-width:680px;">
                <div class="modal-header">
                    <h3><i class="fa-solid fa-newspaper"></i> Ubah Data Berita / Pengumuman</h3>
                    <button class="close-modal" id="closeEditNewsModal">&times;</button>
                </div>
                <div class="modal-body">
                    <form action="actions.php?action=edit_news" method="POST" enctype="multipart/form-data">
                        <input type="hidden" id="edit_news_id" name="id">
                        <div class="form-group mb-4">
                            <label for="edit_news_title">Judul Utama</label>
                            <input type="text" id="edit_news_title" name="title" required style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_news_type">Kategori</label>
                            <select id="edit_news_type" name="type" required style="width:100%;">
                                <option value="Berita">Berita Kegiatan</option>
                                <option value="Pengumuman">Pengumuman Penting</option>
                            </select>
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_news_content">Isi Konten</label>
                            <textarea id="edit_news_content" name="content" required style="width:100%; min-height:150px;"></textarea>
                        </div>
                        <div class="form-group mb-4">
                            <label>Gambar (Kosongkan jika tidak diganti)</label>
                            <div id="editNewsCurrentImg" style="margin-bottom:10px; display:none;">
                                <img id="editNewsCurrentImgEl" src="" style="width:100%; height:120px; object-fit:cover; border-radius:8px;">
                                <p style="font-size:0.75rem; color:var(--text-light); margin-top:4px;">Gambar saat ini</p>
                            </div>
                            <input type="file" id="edit_news_image" name="image" accept="image/*" style="width:100%;">
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%; justify-content:center;">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- D. Edit Gallery Modal -->
        <div class="modal-overlay" id="editGalleryModal">
            <div class="modal-content" style="max-width:480px;">
                <div class="modal-header">
                    <h3><i class="fa-solid fa-image"></i> Edit Judul Foto Galeri</h3>
                    <button class="close-modal" id="closeEditGalleryModal">&times;</button>
                </div>
                <div class="modal-body">
                    <form action="actions.php?action=edit_gallery" method="POST">
                        <input type="hidden" id="edit_gal_id" name="id">
                        <div class="form-group mb-4">
                            <label for="edit_gal_title">Judul / Keterangan Foto</label>
                            <input type="text" id="edit_gal_title" name="title" required style="width:100%;">
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%; justify-content:center;">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- E. Edit Document Modal -->
        <div class="modal-overlay" id="editDocumentModal">
            <div class="modal-content" style="max-width:560px;">
                <div class="modal-header">
                    <h3><i class="fa-solid fa-file-pen"></i> Edit Informasi Dokumen</h3>
                    <button class="close-modal" id="closeEditDocumentModal">&times;</button>
                </div>
                <div class="modal-body">
                    <form action="actions.php?action=edit_document" method="POST">
                        <input type="hidden" id="edit_doc_id" name="id">
                        <div class="form-group mb-4">
                            <label for="edit_doc_title">Judul Dokumen</label>
                            <input type="text" id="edit_doc_title" name="title" required style="width:100%;">
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_doc_category">Kategori Dokumen</label>
                            <select id="edit_doc_category" name="category" style="width:100%;">
                                <option value="Peraturan Desa">Peraturan Desa</option>
                                <option value="Laporan Keuangan">Laporan Keuangan</option>
                                <option value="Program Kerja">Program Kerja (RKPDes)</option>
                                <option value="Surat Edaran">Surat Edaran</option>
                                <option value="Dokumen Lainnya">Dokumen Lainnya</option>
                            </select>
                        </div>
                        <div class="form-group mb-4">
                            <label for="edit_doc_desc">Deskripsi Dokumen</label>
                            <textarea id="edit_doc_desc" name="description" style="width:100%; min-height:80px;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success" style="width:100%; justify-content:center;">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- F. Image Lightbox Modal -->
        <div class="modal-overlay" id="imageLightboxModal" style="background:rgba(0,0,0,0.9);">
            <div style="position:relative; max-width:90vw; max-height:90vh; text-align:center;">
                <img id="lightboxImg" src="" alt="" style="max-width:100%; max-height:85vh; border-radius:12px; object-fit:contain; box-shadow:var(--shadow-xl);">
                <p id="lightboxCaption" style="color:white; margin-top:12px; font-size:1rem; font-weight:600;"></p>
                <button onclick="document.getElementById('imageLightboxModal').classList.remove('active')" style="position:absolute; top:-16px; right:-16px; background:#ef4444; color:white; border:none; border-radius:50%; width:36px; height:36px; cursor:pointer; font-size:1.1rem; display:flex; align-items:center; justify-content:center;"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>

    <?php endif; ?>

    <!-- Admin dashboard scripting -->
    <?php if ($is_logged_in): ?>
        <script src="js/admin.js"></script>
    <?php endif; ?>
    
</body>
</html>
