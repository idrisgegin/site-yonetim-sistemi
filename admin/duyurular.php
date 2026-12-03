<?php
session_start();
require_once '../includes/config.php';

// Güvenlik Duvarı
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

$mesaj = "";

// Form POST edildiyse işlemleri kontrol et (Ekleme veya Silme)
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // 1. Duyuru Silme İşlemi
    if(isset($_POST['sil_id'])) {
        $sil_id = intval($_POST['sil_id']);
        $stmt_sil = $db->prepare("DELETE FROM Announcements WHERE id = ?");
        if($stmt_sil->execute([$sil_id])) {
            $mesaj = "<div class='alert alert-success d-flex align-items-center mb-4 shadow-sm'>
                        <i class='fas fa-trash-alt fs-4 me-3'></i> 
                        <div>Duyuru sistemden ve ana sayfadan başarıyla kaldırıldı.</div>
                      </div>";
        }
    } 
    // 2. Yeni Duyuru Ekleme İşlemi
    elseif(isset($_POST['baslik']) && isset($_POST['icerik'])) {
        $baslik = trim($_POST['baslik']);
        $icerik = trim($_POST['icerik']);

        if(!empty($baslik) && !empty($icerik)) {
            $stmt_ekle = $db->prepare("INSERT INTO Announcements (baslik, icerik, tarih) VALUES (?, ?, NOW())");
            if($stmt_ekle->execute([$baslik, $icerik])) {
                $mesaj = "<div class='alert alert-success d-flex align-items-center mb-4 shadow-sm'>
                            <i class='fas fa-bullhorn fs-3 me-3'></i> 
                            <div><strong>'$baslik'</strong> başlıklı duyuru anında ana sayfada yayına alındı!</div>
                          </div>";
            } else {
                $mesaj = "<div class='alert alert-danger'>Kayıt sırasında bir hata oluştu.</div>";
            }
        } else {
            $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Lütfen başlık ve içerik alanlarını boş bırakmayın.</div>";
        }
    }
}

// Tüm Duyuruları Çek
$duyurular = $db->query("SELECT * FROM Announcements ORDER BY tarih DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Duyuru Yönetimi - Site Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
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
                <li class="nav-item"><a class="nav-link rounded px-3" href="talepler.php"><i class="fas fa-headset me-1"></i> Destek</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="anketler.php"><i class="fas fa-poll me-1"></i> Anketler</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3 active bg-white bg-opacity-10 text-white " href="duyurular.php"><i class="fas fa-bullhorn me-1"></i> Duyurular</a></li> 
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

<div class="container-fluid px-4">
    
    <?= $mesaj ?>

    <div class="row">
        <!-- SOL: YENİ DUYURU EKLEME FORMU -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center me-2" style="width: 35px; height: 35px;">
                        <i class="fas fa-pen"></i>
                    </div>
                    <h6 class="mb-0 fw-bold">Yeni Duyuru Yayınla</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Duyuru Başlığı</label>
                            <input type="text" name="baslik" class="form-control" placeholder="Örn: Açık Otopark Çizgi Çalışması" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Duyuru İçeriği</label>
                            <textarea name="icerik" class="form-control" rows="6" placeholder="Sakinlere iletmek istediğiniz mesajın detaylarını buraya yazın..." required></textarea>
                            <div class="form-text mt-2"><i class="fas fa-info-circle me-1"></i>Eklediğiniz duyuru anında sistemin ana sayfasında yayınlanacaktır.</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-paper-plane me-2"></i>Yayınla
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- SAĞ: YAYINDAKİ DUYURULAR LİSTESİ -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-bullhorn text-warning me-2"></i>Yayındaki Tüm Duyurular</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light position-sticky top-0 shadow-sm">
                                <tr>
                                    <th class="ps-4">Tarih</th>
                                    <th>Başlık</th>
                                    <th>İçerik Özeti</th>
                                    <th class="text-end pe-4">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($duyurular) == 0): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="far fa-newspaper fs-1 d-block mb-3 text-light"></i>
                                            Sistemde yayında olan herhangi bir duyuru bulunmuyor.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach($duyurular as $d): ?>
                                        <tr>
                                            <td class="ps-4 text-muted small" style="white-space: nowrap;">
                                                <i class="far fa-calendar-alt me-1"></i> <?= date('d.m.Y', strtotime($d['tarih'])) ?><br>
                                                <i class="far fa-clock me-1"></i> <?= date('H:i', strtotime($d['tarih'])) ?>
                                            </td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($d['baslik']) ?></td>
                                            <td class="text-muted small" style="max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                <?= htmlspecialchars($d['icerik']) ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <form method="POST" action="" onsubmit="return confirm('Bu duyuruyu silmek istediğinize emin misiniz?');">
                                                    <input type="hidden" name="sil_id" value="<?= $d['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="fas fa-trash-alt me-1"></i>Sil
                                                    </button>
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
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>