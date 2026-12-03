<?php
session_start();
require_once '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

$mesaj = "";

// Form gönderildiyse borçlandırma işlemini yap
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tutar = floatval($_POST['tutar']);
    $aciklama = trim($_POST['aciklama']); // Örn: Ekim 2026 Aidatı
    $hedef = $_POST['hedef']; // 'tumu' veya 'A', 'B' vb.

    if($tutar > 0 && !empty($aciklama)) {
        if($hedef == 'tumu') {
            $stmt = $db->query("SELECT id FROM Flats");
        } else {
            $stmt = $db->prepare("SELECT id FROM Flats WHERE blok_adi = ?");
            $stmt->execute([$hedef]);
        }
        
        $daireler = $stmt->fetchAll();
        $eklenen = 0;

        foreach($daireler as $d) {
            $ins = $db->prepare("INSERT INTO Transactions (daire_id, islem_tipi, tutar, aciklama, tarih) VALUES (?, 'borc', ?, ?, NOW())");
            $ins->execute([$d['id'], $tutar, $aciklama]);
            $eklenen++;
        }
        $mesaj = "<div class='alert alert-success d-flex align-items-center mb-4'>
                    <i class='fas fa-check-circle fs-3 me-3'></i>
                    <div><strong>$eklenen</strong> daireye <strong>$tutar TL</strong> borç ($aciklama) başarıyla yansıtıldı!</div>
                  </div>";
    } else {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Lütfen tutar ve açıklama alanlarını eksiksiz girin.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finans ve Tahakkuk - Site Yönetimi</title>
    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar-admin { background-color: #1e293b; }
    </style>
</head>
<body>

<!-- Ortak Yönetici Navbar'ı -->
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm mb-4" style="background-color: #0f172a; border-bottom: 1px solid rgba(255,255,255,0.05);">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
            <div class="bg-primary rounded p-1 me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-city text-white fs-6"></i>
            </div>
            Sistem Yöneticisi
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#adminMenu">
            <i class="fas fa-bars text-white fs-4"></i>
        </button>
        <div class="collapse navbar-collapse" id="adminMenu">
            <ul class="navbar-nav me-auto ms-lg-3 gap-1">
                <li class="nav-item"><a class="nav-link rounded px-3" href="index.php"><i class="fas fa-chart-pie me-1"></i> Özet</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3 active bg-white bg-opacity-10 text-white" href="finans.php"><i class="fas fa-file-invoice-dollar me-1"></i> Finans</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="takip.php"><i class="fas fa-users me-1"></i> Cari Takip</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="giderler.php"><i class="fas fa-minus-circle me-1"></i> Kasa & Giderler</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="talepler.php"><i class="fas fa-headset me-1"></i> Destek</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="anketler.php"><i class="fas fa-poll me-1"></i> Anketler</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="duyurular.php"><i class="fas fa-bullhorn me-1"></i> Duyurular</a></li> 
            </ul>
            
            <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
                <a href="kullanici_ekle.php" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm d-flex align-items-center">
                    <i class="fas fa-user-plus me-1"></i> Sakin Ekle
                </a>
                <div class="vr bg-light opacity-25 d-none d-lg-block" style="width: 2px; min-height: 30px;"></div>
                <div class="d-none d-lg-flex align-items-center text-white">
                    <div class="bg-white bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                        <i class="fas fa-user-tie fs-6 text-info"></i>
                    </div>
                    <div class="lh-1">
                        <span class="d-block text-muted" style="font-size: 0.65rem; text-transform: uppercase; letter-spacing: 1px;">Yetkili</span>
                        <span class="fw-medium small"><?= $_SESSION['ad_soyad'] ?? 'Yönetici' ?></span>
                    </div>
                </div>
                <a href="../sakin/logout.php" class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm d-flex align-items-center">
                    <i class="fas fa-sign-out-alt me-1"></i> Çıkış
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Toplu Borç / Aidat Yansıtma</h5>
                </div>
                <div class="card-body p-4">
                    <?= $mesaj ?>
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Uygulanacak Hedef (Blok veya Tümü)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-building text-muted"></i></span>
                                <select name="hedef" class="form-select" required>
                                    <option value="tumu">Tüm Site (212 Daire)</option>
                                    <option value="A">Sadece A Blok (40 Daire)</option>
                                    <option value="B">Sadece B Blok (40 Daire)</option>
                                    <option value="C">Sadece C Blok (44 Daire)</option>
                                    <option value="D">Sadece D Blok (44 Daire)</option>
                                    <option value="E">Sadece E Blok (44 Daire)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tutar (TL)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-lira-sign text-muted"></i></span>
                                <input type="number" step="0.01" name="tutar" class="form-control" placeholder="Örn: 1500" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">İşlem Açıklaması</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-pen text-muted"></i></span>
                                <input type="text" name="aciklama" class="form-control" placeholder="Örn: Ekim Ayı Aidatı" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-paper-plane me-2"></i>Borcu Yansıt
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>