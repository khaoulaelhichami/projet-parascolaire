<?php
session_start();
require_once "../includes/database.php";

// تفعيل أخطاء PDO
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// التحقق من السيشن
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/login.php");
    exit();
}

$president_id = $_SESSION['user_id'];
$message = "";
$message_type = ""; // success, error, warning

// أولاً: جلب clubs_id للرئيس الحالي
$stmt_club = $pdo->prepare("SELECT clubs_id FROM users WHERE id = ?");
$stmt_club->execute([$president_id]);
$user_club = $stmt_club->fetch();

if (!$user_club || empty($user_club['clubs_id'])) {
    die("❌ Erreur : Aucun club n'est associé à votre président. Veuillez contacter l'administration.");
}

$clubs_id = $user_club['clubs_id'];

// إضافة تصنيفات للمنشورات
$categories = [
    'general' => 'عام',
    'events' => 'Événements',
    'announcements' => 'Annonces',
    'news' => 'Actualités',
    'activities' => 'Activites'
];

// إنشاء منشور جديد
if (isset($_POST['creer'])) {
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);
    $categorie = $_POST['categorie'] ?? 'general';
    $image_url = null;

    // معالجة رفع الصورة
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['image']['type'], $allowed_types) && $_FILES['image']['size'] <= $max_size) {
            $upload_dir = '../uploads/publications/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $image_url = 'uploads/publications/' . $file_name;
            }
        }
    }

    try {
        // إضافة column 'categorie' إذا لم يكن موجوداً في استعلام INSERT
        $stmt = $pdo->prepare("
            INSERT INTO publications (clubs_id, president_id, titre, contenu, statut, date_pub)
            VALUES (?, ?, ?, ?, 'en_attente', NOW())
        ");
        $stmt->execute([
            $clubs_id,
            $president_id,
            $titre,
            $contenu
        ]);

        // إذا كان هناك صورة، نقوم بتحديث السجل بإضافة image_url
        if ($image_url) {
            $last_id = $pdo->lastInsertId();
            // نضيف column 'image_url' إذا لم يكن موجوداً في جدولك
            // يمكنك إضافة هذا الكولوم لاحقاً:
            // ALTER TABLE publications ADD COLUMN image_url VARCHAR(255) NULL;
            try {
                $stmt_img = $pdo->prepare("UPDATE publications SET image_url = ? WHERE id = ?");
                $stmt_img->execute([$image_url, $last_id]);
            } catch (PDOException $e) {
                // تجاهل الخطأ إذا لم يكن column موجوداً
            }
        }

        $message = "✅L annonce a été soumise avec succès et envoyée pour validation";
        $message_type = "success";

        // إعادة تعيين القيم
        $_POST = array();

    } catch (PDOException $e) {
        $message = "❌Erreur lors de la saisie: " . $e->getMessage();
        $message_type = "error";
    }
}

// حذف منشور
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    try {
        // التحقق من أن المنشور يخص هذا الرئيس والنادي
        $stmt_check = $pdo->prepare("
            SELECT p.* 
            FROM publications p
            WHERE p.id = ? AND p.president_id = ? AND p.clubs_id = ?
        ");
        $stmt_check->execute([$id, $president_id, $clubs_id]);
        $publication = $stmt_check->fetch();
        
        if (!$publication) {
            $message = "❌ Ce message ne peut pas être supprimé. Vous n'en avez pas l'autorisation.";
            $message_type = "error";
        } else {
            $stmt = $pdo->prepare("
                DELETE FROM publications 
                WHERE id = ? AND president_id = ? AND clubs_id = ? AND statut = 'en_attente'
            ");
            $stmt->execute([$id, $president_id, $clubs_id]);
            
            // حذف الصورة إن وجدت
            if (!empty($publication['image_url'])) {
                $image_path = '../' . $publication['image_url'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            
            $message = "✅ Message supprimé avec succès";
            $message_type = "success";
        }
        
    } catch (PDOException $e) {
        $message = "❌ Erreur lors de la suppression " . $e->getMessage();
        $message_type = "error";
    }
}

// تعديل منشور
if (isset($_POST['edit'])) {
    $id = (int)$_POST['id'];
    $titre = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);
    $categorie = $_POST['categorie'] ?? 'general';

    try {
        $stmt = $pdo->prepare("
            UPDATE publications 
            SET titre = ?, contenu = ?, date_pub = NOW()
            WHERE id = ? AND president_id = ? AND clubs_id = ? AND statut = 'en_attente'
        ");
        $stmt->execute([$titre, $contenu, $id, $president_id, $clubs_id]);
        
        $message = "✅Message modifié avec succès";
        $message_type = "success";

    } catch (PDOException $e) {
        $message = "❌Erreur lors de la modification : " . $e->getMessage();
        $message_type = "error";
    }
}

// تفعيل/إلغاء تفعيل منشور (للمنشورات المقبولة)
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $action = $_GET['action']; // activate or deactivate
    
    try {
        // نستخدم statut بدلاً من is_active
        $new_status = $action === 'activate' ? 'valide' : 'en_attente';
        $stmt = $pdo->prepare("
            UPDATE publications 
            SET statut = ?
            WHERE id = ? AND president_id = ? AND clubs_id = ? AND statut = 'valide'
        ");
        $stmt->execute([$new_status, $id, $president_id, $clubs_id]);
        
        $message = $action === 'activate' ? "✅Annonce activée" : "❌Annonce désactivée ";
        $message_type = "success";
        
    } catch (PDOException $e) {
        $message = "❌ Erreur lors de la modification : " . $e->getMessage();
        $message_type = "error";
    }
}

// جلب إحصائيات المنشورات حسب النادي والرئيس
try {
    $stats_stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN statut = 'valide' THEN 1 ELSE 0 END) as approved,
            SUM(CASE WHEN statut = 'refuse' THEN 1 ELSE 0 END) as rejected
        FROM publications 
        WHERE president_id = ? AND clubs_id = ?
    ");
    $stats_stmt->execute([$president_id, $clubs_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // جلب جميع المنشورات مع معلومات النادي
    $stmt2 = $pdo->prepare("
        SELECT p.*, 
               u.nom as president_nom,
               u.prenom as president_prenom,
               c.nom as club_nom
        FROM publications p
        LEFT JOIN users u ON p.president_id = u.id
        LEFT JOIN clubs c ON p.clubs_id = c.id
        WHERE p.president_id = ? AND p.clubs_id = ?
        ORDER BY 
            CASE p.statut 
                WHEN 'en_attente' THEN 1
                WHEN 'valide' THEN 2
                ELSE 3 
            END,
            p.date_pub DESC
    ");
    $stmt2->execute([$president_id, $clubs_id]);
    $mes_publications = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $message = "❌erreur de récupération: " . $e->getMessage();
    $message_type = "error";
    $mes_publications = [];
    $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Annonces | Panneau de contrôle</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        :root {
            --primary-green: #253925ff;
            --dark-green: #035422ff;
            --light-green: #225c3aff;
            --accent-green: #65e395ff;
            --light-gold: #f5e8c7;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --medium-gray: #e2e8f0;
            --dark-gray: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.15);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Tajawal', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #f0fff4 100%);
            color: var(--dark-green);
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
            direction: rtl;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-green), var(--light-green));
            color: var(--white);
            padding: 30px;
            border-radius: var(--radius-lg);
            margin-bottom: 30px;
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.1) 50%, transparent 70%);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header h1 i {
            color: var(--accent-green);
            font-size: 2.8rem;
        }

        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
        }

        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            padding: 25px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            transition: var(--transition);
            text-align: center;
            border-top: 4px solid var(--primary-green);
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-xl);
        }

        .stat-card:nth-child(2) {
            border-top-color: var(--warning);
        }

        .stat-card:nth-child(3) {
            border-top-color: var(--success);
        }

        .stat-card:nth-child(4) {
            border-top-color: var(--danger);
        }

        .stat-card .icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--light-green), var(--accent-green));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            color: var(--white);
        }

        .stat-card:nth-child(2) .icon {
            background: linear-gradient(135deg, var(--warning), #fbbf24);
        }

        .stat-card:nth-child(3) .icon {
            background: linear-gradient(135deg, var(--success), #34d399);
        }

        .stat-card:nth-child(4) .icon {
            background: linear-gradient(135deg, var(--danger), #f87171);
        }

        .stat-card .number {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--dark-green);
            margin-bottom: 5px;
        }

        .stat-card .label {
            color: var(--dark-gray);
            font-size: 14px;
            font-weight: 500;
        }

        /* Main Content */
        .main-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 992px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }

        /* Form Card */
        .form-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 30px;
        }

        .form-card h2 {
            color: var(--primary-green);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--medium-gray);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.8rem;
        }

        .form-card h2 i {
            color: var(--accent-green);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-green);
            font-size: 15px;
        }

        .form-group label i {
            color: var(--accent-green);
            margin-left: 8px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--medium-gray);
            border-radius: var(--radius-sm);
            font-size: 16px;
            transition: var(--transition);
            background: var(--light-gray);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--light-green);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
            background: var(--white);
        }

        textarea.form-control {
            min-height: 180px;
            resize: vertical;
            line-height: 1.6;
        }

        /* Image Upload */
        .image-upload {
            border: 2px dashed var(--medium-gray);
            border-radius: var(--radius-sm);
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: var(--light-gray);
        }

        .image-upload:hover {
            border-color: var(--light-green);
            background: rgba(101, 227, 149, 0.05);
        }

        .image-upload i {
            font-size: 48px;
            color: var(--dark-gray);
            margin-bottom: 15px;
        }

        .image-upload input[type="file"] {
            display: none;
        }

        .image-preview {
            max-width: 100%;
            max-height: 200px;
            margin-top: 15px;
            border-radius: var(--radius-sm);
            display: none;
        }

        /* Categories */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .category-option {
            padding: 10px;
            text-align: center;
            border: 2px solid var(--medium-gray);
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            font-size: 14px;
            font-weight: 500;
        }

        .category-option:hover {
            border-color: var(--light-green);
            background: rgba(101, 227, 149, 0.1);
        }

        .category-option input[type="radio"] {
            display: none;
        }

        .category-option input[type="radio"]:checked + span {
            color: var(--light-green);
            font-weight: 600;
        }

        .category-option input[type="radio"]:checked ~ .category-option {
            border-color: var(--light-green);
            background: rgba(101, 227, 149, 0.1);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 14px 28px;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            min-width: 140px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-green), var(--light-green));
            color: var(--white);
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--dark-green), var(--primary-green));
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: var(--medium-gray);
            color: var(--dark-gray);
        }

        .btn-secondary:hover {
            background: var(--dark-gray);
            color: var(--white);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #ef4444);
            color: var(--white);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #dc2626, var(--danger));
            transform: translateY(-2px);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #f59e0b);
            color: var(--white);
        }

        .btn-warning:hover {
            background: linear-gradient(135deg, #d97706, var(--warning));
            transform: translateY(-2px);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #10b981);
            color: var(--white);
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #059669, var(--success));
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 14px;
            min-width: auto;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        /* Sidebar */
        .sidebar {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-lg);
            height: fit-content;
        }

        .sidebar h3 {
            color: var(--primary-green);
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--medium-gray);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar h3 i {
            color: var(--accent-green);
        }

        .quick-stats {
            background: linear-gradient(135deg, var(--light-green), var(--primary-green));
            color: var(--white);
            padding: 20px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
        }

        .quick-stats .stat-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .quick-stats .stat-item:last-child {
            margin-bottom: 0;
        }

        /* Publications List */
        .publications-container {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 40px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .section-header h2 {
            color: var(--primary-green);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.8rem;
        }

        .section-header h2 i {
            color: var(--accent-green);
        }

        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 8px 20px;
            border: 2px solid var(--medium-gray);
            border-radius: 50px;
            background: var(--white);
            color: var(--dark-gray);
            cursor: pointer;
            transition: var(--transition);
            font-size: 14px;
            font-weight: 500;
        }

        .filter-tab:hover {
            border-color: var(--light-green);
            color: var(--light-green);
        }

        .filter-tab.active {
            background: var(--light-green);
            color: var(--white);
            border-color: var(--light-green);
        }

        /* Publication Items */
        .publication-item {
            background: var(--white);
            border-radius: var(--radius-md);
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-md);
            border-right: 4px solid var(--medium-gray);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .publication-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .publication-item.en_attente {
            border-right-color: var(--warning);
        }

        .publication-item.valide {
            border-right-color: var(--success);
        }

        .publication-item.refuse {
            border-right-color: var(--danger);
        }

        .publication-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .publication-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--dark-green);
            margin-bottom: 5px;
        }

        .publication-category {
            display: inline-block;
            padding: 4px 12px;
            background: rgba(101, 227, 149, 0.1);
            color: var(--light-green);
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .publication-content {
            color: var(--dark-gray);
            line-height: 1.7;
            margin-bottom: 15px;
            white-space: pre-line;
        }

        .publication-image {
            max-width: 100%;
            max-height: 300px;
            border-radius: var(--radius-sm);
            margin: 15px 0;
            display: block;
        }

        .publication-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--medium-gray);
            flex-wrap: wrap;
            gap: 15px;
        }

        .publication-meta {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--dark-gray);
            font-size: 14px;
        }

        .meta-item i {
            color: var(--accent-green);
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
        }

        .status-en_attente {
            background-color: rgba(245, 158, 11, 0.15);
            color: var(--warning);
        }

        .status-valide {
            background-color: rgba(16, 185, 129, 0.15);
            color: var(--success);
        }

        .status-refuse {
            background-color: rgba(239, 68, 68, 0.15);
            color: var(--danger);
        }

        .publication-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        /* Edit Form */
        .edit-form {
            background: var(--light-gray);
            border-radius: var(--radius-md);
            padding: 20px;
            margin-top: 20px;
            display: none;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--dark-gray);
        }

        .empty-state i {
            font-size: 60px;
            color: var(--medium-gray);
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
            color: var(--dark-gray);
        }

        /* Alerts */
        .alert {
            padding: 18px 22px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
            border-right: 4px solid;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background-color: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-color: var(--success);
        }

        .alert-error {
            background-color: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-color: var(--danger);
        }

        .alert-warning {
            background-color: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            border-color: var(--warning);
        }

        .alert i {
            font-size: 20px;
        }

        /* Back Link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            background: var(--white);
            color: var(--primary-green);
            text-decoration: none;
            border-radius: var(--radius-sm);
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow-md);
            border: 2px solid var(--medium-gray);
        }

        .back-link:hover {
            background: var(--primary-green);
            color: var(--white);
            border-color: var(--primary-green);
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 1.8rem;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .form-card, .publications-container {
                padding: 20px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .publication-header, .publication-footer {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .publication-actions {
                width: 100%;
                justify-content: flex-start;
            }
        }

        @media (max-width: 480px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .filter-tabs {
                flex-direction: column;
                width: 100%;
            }
            
            .filter-tab {
                text-align: center;
            }
        }

        /* Character Counter */
        .char-counter {
            text-align: left;
            font-size: 12px;
            color: var(--dark-gray);
            margin-top: 5px;
        }

        /* Loading */
        .loading {
            text-align: center;
            padding: 40px;
            color: var(--dark-gray);
        }

        .loading i {
            font-size: 40px;
            color: var(--accent-green);
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-newspaper"></i>Gestion des Annonces
</h1>
            <p>Créez et organisez vos annonces</p>
        </div>

        <!-- Stats -->
        <div class="stats-container">
            <div class="stat-card" onclick="filterPublications('all')">
                <div class="icon"><i class="fas fa-newspaper"></i></div>
                <div class="number"><?= $stats['total'] ?></div>
                <div class="label">Tout les annonces</div>
            </div>
            <div class="stat-card" onclick="filterPublications('en_attente')">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <div class="number"><?= $stats['pending'] ?></div>
                <div class="label">En cours</div>
            </div>
            <div class="stat-card" onclick="filterPublications('valide')">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <div class="number"><?= $stats['approved'] ?></div>
                <div class="label">acceptee</div>
            </div>
            <div class="stat-card" onclick="filterPublications('refuse')">
                <div class="icon"><i class="fas fa-times-circle"></i></div>
                <div class="number"><?= $stats['rejected'] ?></div>
                <div class="label">refusee</div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if($message): ?>
        <div class="alert alert-<?= $message_type === 'error' ? 'error' : ($message_type === 'warning' ? 'warning' : 'success') ?>">
            <i class="fas fa-<?= $message_type === 'error' ? 'exclamation-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : 'check-circle') ?>"></i>
            <?= htmlspecialchars($message) ?>
            <button onclick="this.parentElement.remove()" style="margin-right:auto; background:none; border:none; cursor:pointer; color:inherit;">&times;</button>
        </div>
        <?php endif; ?>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Form Section -->
            <div>
                <div class="form-card">
                    <h2><i class="fas fa-edit"></i> Créer un nouveau message</h2>
                    <form method="POST" enctype="multipart/form-data" id="publicationForm">
                        <div class="form-group">
                            <label for="titre"><i class="fas fa-heading"></i> Titre d Annonce </label>
                            <input type="text" id="titre" name="titre" class="form-control" 
                                   placeholder="Saisissez un titre accrocheur pour l'annonce..." 
                                   required maxlength="100"
                                   value="<?= htmlspecialchars($_POST['titre'] ?? '') ?>">
                            <div class="char-counter">nombres des lettres : <span id="titleCounter">0</span>/100</div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-tags"></i> Classification</label>
                            <div class="categories-grid">
                                <?php foreach($categories as $key => $label): ?>
                                <label class="category-option">
                                    <input type="radio" name="categorie" value="<?= $key ?>" 
                                           <?= ($_POST['categorie'] ?? 'general') === $key ? 'checked' : '' ?>>
                                    <span><?= $label ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="contenu"><i class="fas fa-align-left"></i>Publier du contenu</label>
                            <textarea id="contenu" name="contenu" class="form-control" 
                                      placeholder="Saisissez ici le contenu de votre message...." 
                                      required maxlength="2000"><?= htmlspecialchars($_POST['contenu'] ?? '') ?></textarea>
                            <div class="char-counter">nomber des lettres<span id="contentCounter">0</span>/2000</div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-image"></i>Publier une image (facultatif)</label>
                            <div class="image-upload" onclick="document.getElementById('imageInput').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Cliquez pour télécharger une image ou glissez-déposez-la.</p>
                                <p><small>Maximum : 5MB (JPEG, PNG, GIF, WebP)</small></p>
                                <input type="file" id="imageInput" name="image" accept="image/*" onchange="previewImage(this)">
                            </div>
                            <img id="imagePreview" class="image-preview" alt="معاينة الصورة">
                        </div>
                        
                        <div class="btn-group">
                            <button type="submit" name="creer" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Soumettre pour évaluation
                            </button>
                            <button type="button" onclick="resetForm()" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Réinitialiser
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <h3><i class="fas fa-lightbulb"></i>Conseils rapides</h3>
                <div class="quick-stats">
                    <div class="stat-item">
                        <span></span>
                        <span><?= count($mes_publications) ?></span>
                    </div>
                    <div class="stat-item">
                        <span>Taux d'approbation</span>
                        <span>
                            <?= $stats['total'] > 0 ? 
                                round(($stats['approved'] / $stats['total']) * 100) : 0 ?>%
                        </span>
                    </div>
                    <div class="stat-item">
                        <span>Dernier annonce</span>
                        <span>
                            <?= !empty($mes_publications) ? 
                                date('d/m/Y', strtotime($mes_publications[0]['date_pub'])) : 'None' ?>
                        </span>
                    </div>
                </div>
                
                <h3><i class="fas fa-bell"></i> Instructions importantes</h3>
                <ul style="color: var(--dark-gray); padding-right: 20px; line-height: 1.8;">
                    <li>Les annonces sont vérifiés avant publication.</li>
                    <li>Assurez-vous que les informations sont correctes avant de soumettre.
</li>
                    <li>Utilisez des titres clairs et accrocheurs</li>
                    <li>Ajoutez des images pour susciter l'engagement.</li>
                    <li>Vous pouvez uniquement modifier les articles en attente.</li>
                </ul>
            </div>
        </div>

        <!-- Publications List -->
        <div class="publications-container">
            <div class="section-header">
                <h2><i class="fas fa-list"></i> Mes Annonces</h2>
                <div class="filter-tabs">
                    <button class="filter-tab active" onclick="filterPublications('all')">Tout</button>
                    <button class="filter-tab" onclick="filterPublications('en_attente')">En cours </button>
                    <button class="filter-tab" onclick="filterPublications('valide')">accepté</button>
                    <button class="filter-tab" onclick="filterPublications('refuse')">refusé</button>
                </div>
            </div>
            
            <?php if(empty($mes_publications)): ?>
                <div class="empty-state">
                    <i class="far fa-newspaper"></i>
                    <h3>Aucun annonce pour l'instant</h3>
                    <p>Commencez par ajouter votre premier annonce en utilisant le formulaire ci-dessus</p>
                </div>
            <?php else: ?>
                <div class="publications-list">
                    <?php foreach($mes_publications as $p): 
                        $category_label = $categories[$p['categorie'] ?? 'general'] ?? 'عام';
                    ?>
                        <div class="publication-item <?= $p['statut'] ?>" data-status="<?= $p['statut'] ?>">
                            <div class="publication-header">
                                <div>
                                    <h3 class="publication-title"><?= htmlspecialchars($p['titre']) ?></h3>
                                    <span class="publication-category"><?= $category_label ?></span>
                                    <?php if(!empty($p['club_nom'])): ?>
                                    <span style="color: var(--accent-green); font-size: 12px;">
                                        <i class="fas fa-users"></i> <?= htmlspecialchars($p['club_nom']) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <div class="status-badge status-<?= $p['statut'] ?>">
                                    <?php 
                                        if($p['statut']=='en_attente') {
                                            echo '<i class="fas fa-clock"></i> en attente';
                                        } elseif($p['statut']=='valide') {
                                            echo '<i class="fas fa-check-circle"></i> accepte';
                                        } elseif($p['statut']=='refuse') {
                                            echo '<i class="fas fa-times-circle"></i>refuse';
                                        }
                                    ?>
                                </div>
                            </div>
                            
                            <?php if(!empty($p['image_url'])): ?>
                                <img src="../<?= htmlspecialchars($p['image_url']) ?>" 
                                     alt="<?= htmlspecialchars($p['titre']) ?>" 
                                     class="publication-image"
                                     onclick="viewImage(this.src)">
                            <?php endif; ?>
                            
                            <div class="publication-content">
                                <?= nl2br(htmlspecialchars($p['contenu'])) ?>
                            </div>
                            
                            <div class="publication-footer">
                                <div class="publication-meta">
                                    <div class="meta-item">
                                        <i class="far fa-calendar"></i>
                                        <?= date('Y-m-d H:i', strtotime($p['date_pub'])) ?>
                                    </div>
                                    <div class="meta-item">
                                        <i class="fas fa-user"></i>
                                        <?= htmlspecialchars($p['president_nom'] . ' ' . $p['president_prenom']) ?>
                                    </div>
                                </div>
                                
                                <div class="publication-actions">
                                    <?php if($p['statut']=='en_attente'): ?>
                                        <button onclick="toggleEditForm(<?= $p['id'] ?>)" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit"></i> Modifier
                                        </button>
                                        <a href="?delete=<?= $p['id'] ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirmDelete(<?= $p['id'] ?>, '<?= addslashes($p['titre']) ?>')">
                                            <i class="fas fa-trash"></i> supprimer
                                        </a>
                                    <?php elseif($p['statut']=='valide'): ?>
                                        <a href="../publications/view.php?id=<?= $p['id'] ?>" 
                                           target="_blank" 
                                           class="btn btn-primary btn-sm">
                                            <i class="fas fa-external-link-alt"></i> Voir
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Edit Form (Hidden by default) -->
                            <div id="edit-form-<?= $p['id'] ?>" class="edit-form">
                                <form method="POST">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <div class="form-group">
                                        <input type="text" name="titre" class="form-control" 
                                               value="<?= htmlspecialchars($p['titre']) ?>" 
                                               required maxlength="100">
                                    </div>
                                    <div class="form-group">
                                        <div class="categories-grid">
                                            <?php foreach($categories as $key => $label): ?>
                                            <label class="category-option">
                                                <input type="radio" name="categorie" value="<?= $key ?>" 
                                                       <?= ($p['categorie'] ?? 'general') === $key ? 'checked' : '' ?>>
                                                <span><?= $label ?></span>
                                            </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <textarea name="contenu" class="form-control" 
                                                  rows="4" required><?= htmlspecialchars($p['contenu']) ?></textarea>
                                    </div>
                                    <div class="action-buttons">
                                        <button type="submit" name="edit" class="btn btn-primary btn-sm">
                                            <i class="fas fa-save"></i>Enregistrer les modifications
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" 
                                                onclick="toggleEditForm(<?= $p['id'] ?>)">
                                            <i class="fas fa-times"></i> Annulee
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Back Link -->
        <div style="text-align: center; margin-top: 40px;">
            <a href="../DASHBOARD/president_dashboard.php" class="back-link">
                <i class="fas fa-arrow-right"></i> Retour au DASHBOARD
            </a>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:1000; justify-content:center; align-items:center;">
        <img id="modalImage" src="" style="max-width:90%; max-height:90%; border-radius:8px;">
        <button onclick="closeImageModal()" style="position:absolute; top:20px; right:20px; background:none; border:none; color:white; font-size:30px; cursor:pointer;">&times;</button>
    </div>

    <script>
        // Character counters
        document.getElementById('titre').addEventListener('input', function() {
            document.getElementById('titleCounter').textContent = this.value.length;
        });
        
        document.getElementById('contenu').addEventListener('input', function() {
            document.getElementById('contentCounter').textContent = this.value.length;
        });
        
        // Initialize counters
        document.getElementById('titleCounter').textContent = document.getElementById('titre').value.length;
        document.getElementById('contentCounter').textContent = document.getElementById('contenu').value.length;
        
        // Image preview
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }
        
        // View image in modal
        function viewImage(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').style.display = 'flex';
        }
        
        function closeImageModal() {
            document.getElementById('imageModal').style.display = 'none';
        }
        
        // Filter publications
        function filterPublications(status) {
            const items = document.querySelectorAll('.publication-item');
            const tabs = document.querySelectorAll('.filter-tab');
            
            // Update active tab
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter items
            items.forEach(item => {
                if (status === 'all' || item.getAttribute('data-status') === status) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        // Toggle edit form
        function toggleEditForm(id) {
            const form = document.getElementById('edit-form-' + id);
            if (form.style.display === 'none' || form.style.display === '') {
                form.style.display = 'block';
                form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else {
                form.style.display = 'none';
            }
        }
        
        // Reset form
        function resetForm() {
            if (confirm('Voulez-vous réinitialiser le formulaire ? Toutes les données saisies seront perdues.')) {
                document.getElementById('publicationForm').reset();
                document.getElementById('imagePreview').style.display = 'none';
                document.getElementById('titleCounter').textContent = 0;
                document.getElementById('contentCounter').textContent = 0;
            }
        }
        
        // Confirm delete
        function confirmDelete(id, title) {
            return confirm(`Êtes-vous sûr de vouloir supprimer le message"${title}"؟\n Cette action est irréversible.`);
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
        
        // Prevent form resubmission on refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
        
        // Add loading state to form submission
        document.getElementById('publicationForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
            submitBtn.disabled = true;
        });
        
        // Drag and drop for image upload
        const imageUpload = document.querySelector('.image-upload');
        imageUpload.addEventListener('dragover', (e) => {
            e.preventDefault();
            imageUpload.style.borderColor = 'var(--light-green)';
            imageUpload.style.background = 'rgba(101, 227, 149, 0.1)';
        });
        
        imageUpload.addEventListener('dragleave', () => {
            imageUpload.style.borderColor = 'var(--medium-gray)';
            imageUpload.style.background = 'var(--light-gray)';
        });
        
        imageUpload.addEventListener('drop', (e) => {
            e.preventDefault();
            imageUpload.style.borderColor = 'var(--medium-gray)';
            imageUpload.style.background = 'var(--light-gray)';
            
            if (e.dataTransfer.files.length) {
                const fileInput = document.getElementById('imageInput');
                fileInput.files = e.dataTransfer.files;
                previewImage(fileInput);
            }
        });
    </script>
</body>
</html>