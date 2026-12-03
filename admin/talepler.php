<?php
session_start();
require_once '../includes/config.php';

// Güvenlik Duvarı
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

$mesaj = "";

// Talep Kapatma / Açma İşlemi (POST)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['talep_id'])) {
    $talep_id = intval($_POST['talep_id']);
    $yeni_durum = ($_POST['islem'] == 'kapat') ? 'kapali' : 'acik';
    
    $guncelle = $db->prepare("UPDATE Tickets SET durum = ? WHERE id = ?");
    if($guncelle->execute([$yeni_durum, $talep_id])) {
        $durum_yazi = $yeni_durum == 'kapali' ? 'kapatıldı' : 'yeniden açıldı';
        $mesaj = "<div class='alert alert-success d-flex align-items-center mb-4'>
                    <i class='fas fa-check-circle fs-4 me-2'></i> 
                    <div>Talep başarıyla $durum_yazi!</div>
                  </div>";
    }
}

// Tüm Talepleri Çek (Önce Açık olanlar, sonra tarihe göre en yeniler)
$sql = "SELECT tk.*, f.blok_adi, f.daire_no, u.ad_soyad, u.telefon 
        FROM Tickets tk 
        JOIN Flats f ON tk.daire_id = f.id 
        LEFT JOIN Users u ON f.kullanici_id = u.id
        ORDER BY tk.durum ASC, tk.tarih DESC";
$talepler = $db->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Destek Merkezi - Site Yönetimi</title>
    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar-admin { background-color: #1e293b; }
        .table-custom th { background-color: #f1f5f9; color: #475569; font-weight: 600; }
        .table-custom td { vertical-align: middle; }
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
                <li class="nav-item"><a class="nav-link rounded px-3" href="finans.php"><i class="fas fa-file-invoice-dollar me-1"></i> Finans</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="takip.php"><i class="fas fa-users me-1"></i> Cari Takip</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="giderler.php"><i class="fas fa-minus-circle me-1"></i> Kasa & Giderler</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3 active bg-white bg-opacity-10 text-white" href="talepler.php"><i class="fas fa-headset me-1"></i> Destek</a></li>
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
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0"><i class="fas fa-headset text-warning me-2"></i>Destek Merkezi & Talepler</h4>
    </div>

    <?= $mesaj ?>

    <div class="card shadow-sm border-0 rounded-3 mb-5">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="mb-0 fw-bold"><i class="fas fa-inbox text-primary me-2"></i>Gelen Tüm Talepler</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-custom mb-0 text-center">
                    <thead class="shadow-sm">
                        <tr>
                            <th class="ps-4 text-start">Sakin / Daire</th>
                            <th class="text-start">Konu / İçerik</th>
                            <th>Tarih</th>
                            <th>Durum</th>
                            <th class="pe-4 text-end">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($talepler) == 0): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-clipboard-check fs-1 d-block mb-3 text-light"></i>
                                    Harika! Bekleyen hiçbir talep veya şikayet bulunmuyor.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($talepler as $t): ?>
                                <tr class="<?= $t['durum'] == 'kapali' ? 'bg-light opacity-75' : '' ?>">
                                    <td class="ps-4 text-start">
                                        <div class="fw-bold text-dark"><?= $t['ad_soyad'] ?? 'Bilinmeyen Sakin' ?></div>
                                        <div class="text-muted small">
                                            <span class="badge bg-secondary me-1"><?= $t['blok_adi'] ?>-<?= $t['daire_no'] ?></span>
                                            <?= $t['telefon'] ?? '' ?>
                                        </div>
                                    </td>
                                    <td class="text-start">
                                        <div class="fw-bold text-dark mb-1"><?= htmlspecialchars($t['konu']) ?></div>
                                        <?php if(isset($t['mesaj'])): ?>
                                            <div class="text-muted small" style="max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                <?= htmlspecialchars($t['mesaj']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted small">
                                        <?= date('d.m.Y H:i', strtotime($t['tarih'])) ?>
                                    </td>
                                    <td>
                                        <?php if($t['durum'] == 'acik'): ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-3"><i class="fas fa-clock me-1"></i>Bekliyor</span>
                                        <?php else: ?>
                                            <span class="badge bg-success rounded-pill px-3"><i class="fas fa-check me-1"></i>Çözüldü</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <form method="POST" action="">
                                            <input type="hidden" name="talep_id" value="<?= $t['id'] ?>">
                                            <?php if($t['durum'] == 'acik'): ?>
                                                <input type="hidden" name="islem" value="kapat">
                                                <button type="submit" class="btn btn-sm btn-success shadow-sm text-nowrap">
                                                    <i class="fas fa-check-circle me-1"></i>Çözüldü İşaretle
                                                </button>
                                            <?php else: ?>
                                                <input type="hidden" name="islem" value="ac">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">
                                                    <i class="fas fa-redo me-1"></i>Tekrar Aç
                                                </button>
                                            <?php endif; ?>
                                        </form>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>