<?php
session_start();
require_once "../includes/database.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'president') {
    header("Location: ../connexion/president_login.php");
    exit();
}

$success = $error = "";

// مسار التخزين ديال الملفات
$uploadDir = "../uploads/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// ================== IMPORTER LE FICHIER ==================
if (isset($_POST['importer']) && isset($_FILES['fichier'])) {
    $file = $_FILES['fichier'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $fileName = time() . "_" . basename($file['name']);
        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            $stmt = $pdo->prepare("INSERT INTO rapports_reservations (id_president, nom_fichier, statut) VALUES (?, ?, 'en_attente')");
            $stmt->execute([$_SESSION['user_id'], $fileName]);
            $success = "✅Fichier importé avec succès, en attente de validation par l'administrateur";
        } else {
            $error = "❌Erreur lors du chargement du fichier.";
        }
    } else {
        $error = "❌Aucun fichier valide n'a été sélectionné.";
    }
}

// ================== LISTE DES RAPPORTS DU PRESIDENT ==================
$stmt = $pdo->prepare("SELECT * FROM rapports_reservations WHERE id_president=? ORDER BY date_upload DESC");
$stmt->execute([$_SESSION['user_id']]);
$rapports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importer un rapport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-green: #253925ff;
            --white: #ffffff;
            --light-gray: #f8fafc;
            --medium-gray: #e2e8f0;
            --dark-gray: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f0f9ff;
            color: #1e293b;
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, var(--primary-green), #2d4a2d);
            color: var(--white);
            padding: 25px 30px;
            border-radius: var(--radius-lg);
            margin-bottom: 30px;
            box-shadow: var(--shadow-lg);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-icon {
            background: rgba(255, 255, 255, 0.2);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .header-content h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }

        .header-content p {
            opacity: 0.9;
            font-size: 0.95rem;
        }

        /* Alerts */
        .alert {
            padding: 16px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background-color: rgba(16, 185, 129, 0.15);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-error {
            background-color: rgba(239, 68, 68, 0.15);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Upload Card */
        .upload-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 30px;
            border: 1px solid var(--medium-gray);
        }

        .upload-card h2 {
            color: var(--primary-green);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        .upload-area {
            border: 3px dashed var(--medium-gray);
            border-radius: var(--radius-md);
            padding: 40px 20px;
            text-align: center;
            background: var(--light-gray);
            transition: var(--transition);
            cursor: pointer;
            position: relative;
        }

        .upload-area:hover {
            border-color: var(--primary-green);
            background: rgba(37, 57, 37, 0.05);
        }

        .upload-area i {
            font-size: 48px;
            color: var(--primary-green);
            margin-bottom: 15px;
            opacity: 0.8;
        }

        .upload-area p {
            color: var(--dark-gray);
            margin-bottom: 5px;
        }

        .upload-area small {
            color: var(--dark-gray);
            opacity: 0.7;
        }

        #fileInput {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            opacity: 0;
            cursor: pointer;
        }

        .file-name {
            margin-top: 15px;
            padding: 10px;
            background: var(--light-gray);
            border-radius: var(--radius-sm);
            color: var(--dark-gray);
            font-size: 14px;
            display: none;
        }

        .upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 28px;
            background: linear-gradient(135deg, var(--primary-green), #2d4a2d);
            color: var(--white);
            border: none;
            border-radius: var(--radius-md);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 20px;
            box-shadow: var(--shadow-md);
        }

        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: linear-gradient(135deg, #1e2e1e, var(--primary-green));
        }

        .upload-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Table Card */
        .table-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            margin-bottom: 40px;
            border: 1px solid var(--medium-gray);
        }

        .table-card h2 {
            color: var(--primary-green);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        .table-container {
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--medium-gray);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        thead {
            background: var(--primary-green);
        }

        th {
            padding: 16px;
            text-align: left;
            color: var(--white);
            font-weight: 600;
            font-size: 14px;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }

        th:last-child {
            border-right: none;
        }

        tbody tr {
            border-bottom: 1px solid var(--medium-gray);
            transition: var(--transition);
        }

        tbody tr:hover {
            background-color: rgba(37, 57, 37, 0.03);
        }

        td {
            padding: 14px 16px;
            color: #1e293b;
            font-size: 14px;
        }

        /* Status Badges */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .status-en_attente {
            background-color: rgba(245, 158, 11, 0.15);
            color: var(--warning);
        }

        .status-en_attente i {
            color: var(--warning);
        }

        .status-accepte {
            background-color: rgba(16, 185, 129, 0.15);
            color: var(--success);
        }

        .status-accepte i {
            color: var(--success);
        }

        .status-refuse {
            background-color: rgba(239, 68, 68, 0.15);
            color: var(--danger);
        }

        .status-refuse i {
            color: var(--danger);
        }

        /* Action Buttons */
        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: var(--primary-green);
            color: var(--white);
            border: none;
            border-radius: var(--radius-sm);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }

        .action-btn:hover {
            background: #1e2e1e;
            transform: translateY(-2px);
        }

        .action-btn i {
            font-size: 14px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--dark-gray);
        }

        .empty-state i {
            font-size: 48px;
            color: var(--medium-gray);
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--dark-gray);
        }

        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--white);
            color: var(--primary-green);
            text-decoration: none;
            border-radius: var(--radius-md);
            font-weight: 600;
            transition: var(--transition);
            border: 2px solid var(--primary-green);
            box-shadow: var(--shadow-sm);
        }

        .back-btn:hover {
            background: var(--primary-green);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Stats */
        .stats {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .stat-item {
            flex: 1;
            min-width: 120px;
            background: var(--white);
            padding: 15px;
            border-radius: var(--radius-md);
            border: 1px solid var(--medium-gray);
            text-align: center;
        }

        .stat-item .number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-green);
            margin-bottom: 5px;
        }

        .stat-item .label {
            font-size: 12px;
            color: var(--dark-gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header {
                padding: 20px;
                flex-direction: column;
                text-align: center;
            }
            
            .header-icon {
                margin-bottom: 10px;
            }
            
            .upload-card, .table-card {
                padding: 20px;
            }
            
            .upload-area {
                padding: 30px 15px;
            }
            
            .stats {
                flex-direction: column;
            }
            
            .stat-item {
                min-width: 100%;
            }
            
            table {
                min-width: 500px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .upload-btn {
                width: 100%;
                justify-content: center;
            }
            
            .back-btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* File Types */
        .file-types {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
            justify-content: center;
        }

        .file-type {
            padding: 4px 10px;
            background: rgba(37, 57, 37, 0.1);
            color: var(--primary-green);
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-icon">
                <i class="fas fa-file-upload"></i>
            </div>
            <div class="header-content">
                <h1>Importer des rapports et des fichiers</h1>
                <p>Télécharger des rapports et des fichiers pour examen et Annonces</p>
            </div>
        </div>

        <!-- Alerts -->
        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats">
            <div class="stat-item">
                <div class="number"><?php echo count($rapports); ?></div>
                <div class="label">Total des fichiers</div>
            </div>
            <div class="stat-item">
                <div class="number">
                    <?php 
                        $en_attente = array_filter($rapports, function($r) {
                            return $r['statut'] == 'en_attente';
                        });
                        echo count($en_attente);
                    ?>
                </div>
                <div class="label">en attente</div>
            </div>
            <div class="stat-item">
                <div class="number">
                    <?php 
                        $accepte = array_filter($rapports, function($r) {
                            return $r['statut'] == 'accepte';
                        });
                        echo count($accepte);
                    ?>
                </div>
                <div class="label">acceptee</div>
            </div>
            <div class="stat-item">
                <div class="number">
                    <?php 
                        $refuse = array_filter($rapports, function($r) {
                            return $r['statut'] == 'refuse';
                        });
                        echo count($refuse);
                    ?>
                </div>
                <div class="label">refusee</div>
            </div>
        </div>

        <!-- Upload Form -->
        <div class="upload-card">
            <h2><i class="fas fa-cloud-upload-alt"></i> telecharger un nouveau fichier </h2>
            
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="upload-area" onclick="document.getElementById('fichier').click()">
                    <i class="fas fa-file-alt"></i>
                    <p>Cliquez ou glissez-déposez le fichier ici</p>
                    <p>Taille maximale : 10 Mo</p>
                    
                    <div class="file-types">
                        <span class="file-type">PDF</span>
                        <span class="file-type">DOC</span>
                        <span class="file-type">DOCX</span>
                        <span class="file-type">XLS</span>
                        <span class="file-type">XLSX</span>
                        <span class="file-type">PNG</span>
                        <span class="file-type">JPG</span>
                    </div>
                    
                    <div id="fileName" class="file-name"></div>
                    
                    <input type="file" id="fichier" name="fichier" required 
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg"
                           style="display: none;"
                           onchange="updateFileName(this)">
                </div>
                
                <button type="submit" name="importer" class="upload-btn" id="uploadBtn" disabled>
                    <i class="fas fa-upload"></i>Téléchargez et envoyez le fichier
                </button>
            </form>
        </div>

        <!-- Table of Reports -->
        <div class="table-card">
            <h2><i class="fas fa-history"></i>Fichiers précédemment téléchargésً</h2>
            
            <?php if(empty($rapports)): ?>
                <div class="empty-state">
                    <i class="far fa-folder-open"></i>
                    <h3>Aucun fichier pour l'instant</h3>
                    <p>Commencez par téléverser votre premier fichier à l'aide du formulaire ci-dessus</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Nom du fichier</th>
                                <th>Date de chargement</th>
                                <th>statut</th>
                                <th>Procédures</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($rapports as $index => $r): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <?php
                                                $extension = pathinfo($r['nom_fichier'], PATHINFO_EXTENSION);
                                                $icon = getFileIcon($extension);
                                            ?>
                                            <i class="fas fa-<?php echo $icon; ?>" 
                                               style="color: var(--primary-green);"></i>
                                            <span style="font-weight: 500;">
                                                <?php echo htmlspecialchars(substr($r['nom_fichier'], strpos($r['nom_fichier'], '_') + 1)); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($r['date_upload'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $r['statut']; ?>">
                                            <?php
                                                $statusIcon = $r['statut'] == 'en_attente' ? 'clock' : 
                                                            ($r['statut'] == 'accepte' ? 'check-circle' : 'times-circle');
                                            ?>
                                            <i class="fas fa-<?php echo $statusIcon; ?>"></i>
                                            <?php
                                                $statusText = [
                                                    'en_attente' => 'en attente',
                                                    'accepte' => 'accepte',
                                                    'refuse' => 'resuse'
                                                ];
                                                echo $statusText[$r['statut']] ?? $r['statut'];
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="../uploads/<?php echo htmlspecialchars($r['nom_fichier']); ?>" 
                                           target="_blank" 
                                           class="action-btn">
                                            <i class="fas fa-eye"></i> Voir
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Back Button -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="../DASHBOARD/president_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour au DASHBOARD
        </div>
    </div>

    <script>
        // Update file name display
        function updateFileName(input) {
            const fileNameDiv = document.getElementById('fileName');
            const uploadBtn = document.getElementById('uploadBtn');
            
            if (input.files.length > 0) {
                const file = input.files[0];
                fileNameDiv.textContent ='Fichier sélectionné: ' + file.name;
                fileNameDiv.style.display = 'block';
                uploadBtn.disabled = false;
                
                // Validate file size (10MB max)
                const maxSize = 10 * 1024 * 1024; // 10MB
                if (file.size > maxSize) {
                    alert('La taille du fichier est trop importante ! La taille maximale autorisée est de 10 Mo.');
                    input.value = '';
                    fileNameDiv.style.display = 'none';
                    uploadBtn.disabled = true;
                    return;
                }
                
                // Validate file type
                const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'];
                const fileExtension = file.name.split('.').pop().toLowerCase();
                
                if (!allowedExtensions.includes(fileExtension)) {
                    alert('Type de fichier non autorisé ! Veuillez sélectionner un fichier parmi les types autorisés.');
                    input.value = '';
                    fileNameDiv.style.display = 'none';
                    uploadBtn.disabled = true;
                }
            } else {
                fileNameDiv.style.display = 'none';
                uploadBtn.disabled = true;
            }
        }

        // Drag and drop functionality
        const uploadArea = document.querySelector('.upload-area');
        const fileInput = document.getElementById('fichier');

        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--primary-green)';
            uploadArea.style.background = 'rgba(37, 57, 37, 0.05)';
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = 'var(--medium-gray)';
            uploadArea.style.background = 'var(--light-gray)';
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--medium-gray)';
            uploadArea.style.background = 'var(--light-gray)';
            
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                updateFileName(fileInput);
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => {
                    if (alert.parentNode) alert.remove();
                }, 500);
            });
        }, 5000);

        // Add loading state to form submission
        document.getElementById('uploadForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Chargement en cours...';
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>

<?php
// Helper function to get icon based on file extension
function getFileIcon($extension) {
    $extension = strtolower($extension);
    
    $icons = [
        'pdf' => 'file-pdf',
        'doc' => 'file-word',
        'docx' => 'file-word',
        'xls' => 'file-excel',
        'xlsx' => 'file-excel',
        'png' => 'file-image',
        'jpg' => 'file-image',
        'jpeg' => 'file-image',
        'txt' => 'file-alt',
        'zip' => 'file-archive',
        'rar' => 'file-archive'
    ];
    
    return $icons[$extension] ?? 'file';
}
?>