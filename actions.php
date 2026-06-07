<?php
// actions.php - Controller handling authentication, feedback submissions, and administrative CRUD actions

session_start();
require_once __DIR__ . '/config.php';

// Helper: Secure file uploader
function upload_file($file, $subfolder, $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif']) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $filename = basename($file['name']);
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($file_ext, $allowed_extensions)) {
        return false;
    }

    // Secure name generation
    $new_filename = uniqid('file_', true) . '.' . $file_ext;
    $target_dir = UPLOAD_DIR . '/' . $subfolder;
    
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $target_path = $target_dir . '/' . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $new_filename;
    }
    
    return false;
}

// Ensure admin upload directory exists
$admin_upload_dir = UPLOAD_DIR . '/admin';
if (!file_exists($admin_upload_dir)) {
    mkdir($admin_upload_dir, 0777, true);
}

// Action dispatcher
$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. PUBLIC ACTIONS
if ($action === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        header('Location: admin.php?error=empty');
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $user['username'];
        $_SESSION['admin_id'] = $user['id'];
        
        // Update last login
        $db->prepare("UPDATE users SET last_login = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $user['id']]);
        
        header('Location: admin.php');
        exit;
    } else {
        header('Location: admin.php?error=invalid');
        exit;
    }
}

if ($action === 'logout') {
    session_destroy();
    header('Location: admin.php');
    exit;
}

if ($action === 'submit_feedback') {
    $name = sanitize_input($_POST['name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $subject = sanitize_input($_POST['subject'] ?? '');
    $message = sanitize_input($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        header('Location: index.php?feedback_error=empty#contact');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: index.php?feedback_error=email#contact');
        exit;
    }

    try {
        $stmt = $db->prepare("INSERT INTO feedbacks (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message, date('Y-m-d H:i:s')]);
        header('Location: index.php?feedback_success=1#contact');
        exit;
    } catch (PDOException $e) {
        header('Location: index.php?feedback_error=db#contact');
        exit;
    }
}

// Helper: Sanitize input strings
function sanitize_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

// 2. ADMIN AUTHENTICATION GUARD
// All actions below this point require the user to be logged in as admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('HTTP/1.1 403 Forbidden');
    echo "Akses ditolak. Silakan login terlebih dahulu.";
    exit;
}

// 3. ADMIN ACTIONS (CRUD)

// --- APPARATUS MANAGEMENT ---
if ($action === 'add_apparatus') {
    $name = sanitize_input($_POST['name'] ?? '');
    $role = sanitize_input($_POST['role'] ?? '');
    $order = intval($_POST['display_order'] ?? 0);
    $photo = '';

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploaded = upload_file($_FILES['photo'], 'apparatus');
        if ($uploaded) {
            $photo = $uploaded;
        }
    }

    if (!empty($name) && !empty($role)) {
        $stmt = $db->prepare("INSERT INTO apparatus (name, role, photo, display_order) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $role, $photo, $order]);
    }
    header('Location: admin.php?tab=apparatus&msg=added');
    exit;
}

if ($action === 'edit_apparatus') {
    $id = intval($_POST['id'] ?? 0);
    $name = sanitize_input($_POST['name'] ?? '');
    $role = sanitize_input($_POST['role'] ?? '');
    $order = intval($_POST['display_order'] ?? 0);

    // Fetch existing apparatus to retain photo if not replaced
    $stmt = $db->prepare("SELECT photo FROM apparatus WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    $photo = $current['photo'] ?? '';

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploaded = upload_file($_FILES['photo'], 'apparatus');
        if ($uploaded) {
            // Delete old photo if exists
            if (!empty($photo) && file_exists(UPLOAD_DIR . '/apparatus/' . $photo)) {
                unlink(UPLOAD_DIR . '/apparatus/' . $photo);
            }
            $photo = $uploaded;
        }
    }

    if ($id > 0 && !empty($name) && !empty($role)) {
        $stmt = $db->prepare("UPDATE apparatus SET name = ?, role = ?, photo = ?, display_order = ? WHERE id = ?");
        $stmt->execute([$name, $role, $photo, $order, $id]);
    }
    header('Location: admin.php?tab=apparatus&msg=updated');
    exit;
}

if ($action === 'delete_apparatus') {
    $id = intval($_GET['id'] ?? 0);
    
    $stmt = $db->prepare("SELECT photo FROM apparatus WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if ($current) {
        if (!empty($current['photo']) && file_exists(UPLOAD_DIR . '/apparatus/' . $current['photo'])) {
            unlink(UPLOAD_DIR . '/apparatus/' . $current['photo']);
        }
        $db->prepare("DELETE FROM apparatus WHERE id = ?")->execute([$id]);
    }
    header('Location: admin.php?tab=apparatus&msg=deleted');
    exit;
}

// --- DEMOGRAPHICS MANAGEMENT ---
if ($action === 'update_demographics') {
    $counts = $_POST['counts'] ?? []; // format: category:label => count
    
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("UPDATE demographics SET count = ? WHERE category = ? AND label = ?");
        foreach ($counts as $key => $count) {
            $parts = explode(':', $key);
            if (count($parts) === 2) {
                $category = $parts[0];
                $label = $parts[1];
                $stmt->execute([intval($count), $category, $label]);
            }
        }
        $db->commit();
        header('Location: admin.php?tab=demographics&msg=updated');
    } catch (Exception $e) {
        $db->rollBack();
        header('Location: admin.php?tab=demographics&msg=error');
    }
    exit;
}

// --- FINANCES MANAGEMENT ---
if ($action === 'add_finance') {
    $type = sanitize_input($_POST['type'] ?? '');
    $category = sanitize_input($_POST['category'] ?? '');
    $budget = intval($_POST['budget'] ?? 0);
    $realization = intval($_POST['realization'] ?? 0);
    $year = intval($_POST['year'] ?? date('Y'));

    if (!empty($type) && !empty($category) && $year > 0) {
        $stmt = $db->prepare("INSERT INTO finances (type, category, budget, realization, year) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$type, $category, $budget, $realization, $year]);
    }
    header('Location: admin.php?tab=finances&msg=added');
    exit;
}

if ($action === 'edit_finance') {
    $id = intval($_POST['id'] ?? 0);
    $type = sanitize_input($_POST['type'] ?? '');
    $category = sanitize_input($_POST['category'] ?? '');
    $budget = intval($_POST['budget'] ?? 0);
    $realization = intval($_POST['realization'] ?? 0);
    $year = intval($_POST['year'] ?? date('Y'));

    if ($id > 0 && !empty($type) && !empty($category) && $year > 0) {
        $stmt = $db->prepare("UPDATE finances SET type = ?, category = ?, budget = ?, realization = ?, year = ? WHERE id = ?");
        $stmt->execute([$type, $category, $budget, $realization, $year, $id]);
    }
    header('Location: admin.php?tab=finances&msg=updated');
    exit;
}

if ($action === 'delete_finance') {
    $id = intval($_GET['id'] ?? 0);
    $db->prepare("DELETE FROM finances WHERE id = ?")->execute([$id]);
    header('Location: admin.php?tab=finances&msg=deleted');
    exit;
}

// --- NEWS & ANNOUNCEMENTS MANAGEMENT ---
if ($action === 'add_news') {
    $title = sanitize_input($_POST['title'] ?? '');
    $content = sanitize_input($_POST['content'] ?? '');
    $type = sanitize_input($_POST['type'] ?? 'Berita');
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploaded = upload_file($_FILES['image'], 'news');
        if ($uploaded) {
            $image = $uploaded;
        }
    }

    if (!empty($title) && !empty($content)) {
        $stmt = $db->prepare("INSERT INTO news (title, content, image, type, created_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $content, $image, $type, date('Y-m-d H:i:s')]);
    }
    header('Location: admin.php?tab=news&msg=added');
    exit;
}

if ($action === 'edit_news') {
    $id = intval($_POST['id'] ?? 0);
    $title = sanitize_input($_POST['title'] ?? '');
    $content = sanitize_input($_POST['content'] ?? '');
    $type = sanitize_input($_POST['type'] ?? 'Berita');

    $stmt = $db->prepare("SELECT image FROM news WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    $image = $current['image'] ?? '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploaded = upload_file($_FILES['image'], 'news');
        if ($uploaded) {
            if (!empty($image) && file_exists(UPLOAD_DIR . '/news/' . $image)) {
                unlink(UPLOAD_DIR . '/news/' . $image);
            }
            $image = $uploaded;
        }
    }

    if ($id > 0 && !empty($title) && !empty($content)) {
        $stmt = $db->prepare("UPDATE news SET title = ?, content = ?, image = ?, type = ? WHERE id = ?");
        $stmt->execute([$title, $content, $image, $type, $id]);
    }
    header('Location: admin.php?tab=news&msg=updated');
    exit;
}

if ($action === 'delete_news') {
    $id = intval($_GET['id'] ?? 0);
    
    $stmt = $db->prepare("SELECT image FROM news WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if ($current) {
        if (!empty($current['image']) && file_exists(UPLOAD_DIR . '/news/' . $current['image'])) {
            unlink(UPLOAD_DIR . '/news/' . $current['image']);
        }
        $db->prepare("DELETE FROM news WHERE id = ?")->execute([$id]);
    }
    header('Location: admin.php?tab=news&msg=deleted');
    exit;
}

// --- GALLERY MANAGEMENT ---
if ($action === 'add_gallery') {
    $title = sanitize_input($_POST['title'] ?? '');
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploaded = upload_file($_FILES['image'], 'gallery');
        if ($uploaded) {
            $image = $uploaded;
        }
    }

    if (!empty($title) && !empty($image)) {
        $stmt = $db->prepare("INSERT INTO gallery (title, image, created_at) VALUES (?, ?, ?)");
        $stmt->execute([$title, $image, date('Y-m-d H:i:s')]);
        header('Location: admin.php?tab=gallery&msg=added');
    } else {
        header('Location: admin.php?tab=gallery&msg=error');
    }
    exit;
}

if ($action === 'delete_gallery') {
    $id = intval($_GET['id'] ?? 0);
    
    $stmt = $db->prepare("SELECT image FROM gallery WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if ($current) {
        if (!empty($current['image']) && file_exists(UPLOAD_DIR . '/gallery/' . $current['image'])) {
            unlink(UPLOAD_DIR . '/gallery/' . $current['image']);
        }
        $db->prepare("DELETE FROM gallery WHERE id = ?")->execute([$id]);
    }
    header('Location: admin.php?tab=gallery&msg=deleted');
    exit;
}

// Edit gallery title
if ($action === 'edit_gallery') {
    $id = intval($_POST['id'] ?? 0);
    $title = sanitize_input($_POST['title'] ?? '');

    if ($id > 0 && !empty($title)) {
        $stmt = $db->prepare("UPDATE gallery SET title = ? WHERE id = ?");
        $stmt->execute([$title, $id]);
    }
    header('Location: admin.php?tab=gallery&msg=updated');
    exit;
}

// --- DOCUMENTS MANAGEMENT ---
if ($action === 'add_document') {
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $category = sanitize_input($_POST['category'] ?? 'Dokumen Lainnya');
    $file_path = '';

    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
        // Allow pdf, doc, docx, xls, xlsx, zip
        $uploaded = upload_file($_FILES['document_file'], 'documents', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip']);
        if ($uploaded) {
            $file_path = $uploaded;
        }
    }

    if (!empty($title) && !empty($file_path)) {
        $stmt = $db->prepare("INSERT INTO documents (title, file_path, description, category, created_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $file_path, $description, $category, date('Y-m-d H:i:s')]);
        header('Location: admin.php?tab=documents&msg=added');
    } else {
        header('Location: admin.php?tab=documents&msg=error');
    }
    exit;
}

if ($action === 'delete_document') {
    $id = intval($_GET['id'] ?? 0);
    
    $stmt = $db->prepare("SELECT file_path FROM documents WHERE id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();
    
    if ($current) {
        if (!empty($current['file_path']) && file_exists(UPLOAD_DIR . '/documents/' . $current['file_path'])) {
            unlink(UPLOAD_DIR . '/documents/' . $current['file_path']);
        }
        $db->prepare("DELETE FROM documents WHERE id = ?")->execute([$id]);
    }
    header('Location: admin.php?tab=documents&msg=deleted');
    exit;
}

// Edit document metadata (no file replacement, only title/description/category)
if ($action === 'edit_document') {
    $id = intval($_POST['id'] ?? 0);
    $title = sanitize_input($_POST['title'] ?? '');
    $description = sanitize_input($_POST['description'] ?? '');
    $category = sanitize_input($_POST['category'] ?? 'Dokumen Lainnya');

    if ($id > 0 && !empty($title)) {
        $stmt = $db->prepare("UPDATE documents SET title = ?, description = ?, category = ? WHERE id = ?");
        $stmt->execute([$title, $description, $category, $id]);
    }
    header('Location: admin.php?tab=documents&msg=updated');
    exit;
}

// --- FEEDBACKS MANAGEMENT ---
if ($action === 'update_feedback_status') {
    $id = intval($_GET['id'] ?? 0);
    $status = sanitize_input($_GET['status'] ?? 'Selesai');
    
    if ($id > 0) {
        $db->prepare("UPDATE feedbacks SET status = ? WHERE id = ?")->execute([$status, $id]);
    }
    header('Location: admin.php?tab=feedbacks&msg=updated');
    exit;
}

if ($action === 'delete_feedback') {
    $id = intval($_GET['id'] ?? 0);
    if ($id > 0) {
        $db->prepare("DELETE FROM feedbacks WHERE id = ?")->execute([$id]);
    }
    header('Location: admin.php?tab=feedbacks&msg=deleted');
    exit;
}

// --- SETTINGS MANAGEMENT ---
if ($action === 'update_settings') {
    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($username)) {
        header('Location: admin.php?tab=settings&msg=empty_user');
        exit;
    }

    // Update username check (ensure uniqueness)
    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
    $stmt->execute([$username, $_SESSION['admin_id']]);
    if ($stmt->fetchColumn() > 0) {
        header('Location: admin.php?tab=settings&msg=user_exists');
        exit;
    }

    // Handle admin profile photo upload
    $photo_filename = null;
    if (isset($_FILES['admin_photo']) && $_FILES['admin_photo']['error'] === UPLOAD_ERR_OK) {
        $uploaded_photo = upload_file($_FILES['admin_photo'], 'admin', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
        if ($uploaded_photo) {
            // Remove old photo
            $old_stmt = $db->prepare("SELECT photo FROM users WHERE id = ?");
            $old_stmt->execute([$_SESSION['admin_id']]);
            $old_user = $old_stmt->fetch();
            if (!empty($old_user['photo']) && file_exists(UPLOAD_DIR . '/admin/' . $old_user['photo'])) {
                unlink(UPLOAD_DIR . '/admin/' . $old_user['photo']);
            }
            $photo_filename = $uploaded_photo;
        }
    }

    try {
        if (!empty($new_password)) {
            if ($new_password !== $confirm_password) {
                header('Location: admin.php?tab=settings&msg=pw_mismatch');
                exit;
            }
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            if ($photo_filename) {
                $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, fullname = ?, email = ?, photo = ? WHERE id = ?");
                $stmt->execute([$username, $hashed, $fullname, $email, $photo_filename, $_SESSION['admin_id']]);
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, password = ?, fullname = ?, email = ? WHERE id = ?");
                $stmt->execute([$username, $hashed, $fullname, $email, $_SESSION['admin_id']]);
            }
        } else {
            if ($photo_filename) {
                $stmt = $db->prepare("UPDATE users SET username = ?, fullname = ?, email = ?, photo = ? WHERE id = ?");
                $stmt->execute([$username, $fullname, $email, $photo_filename, $_SESSION['admin_id']]);
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, fullname = ?, email = ? WHERE id = ?");
                $stmt->execute([$username, $fullname, $email, $_SESSION['admin_id']]);
            }
        }
        $_SESSION['admin_username'] = $username;
        header('Location: admin.php?tab=settings&msg=updated');
    } catch (PDOException $e) {
        header('Location: admin.php?tab=settings&msg=error');
    }
    exit;
}

// Village settings (just a placeholder since it's in config)
if ($action === 'update_village_settings') {
    // In a real scenario, these would be stored in a settings table
    // For now, just redirect back with success message
    header('Location: admin.php?tab=settings&msg=updated');
    exit;
}

// Fallback for unrecognized action
header('Location: index.php');
exit;
?>
