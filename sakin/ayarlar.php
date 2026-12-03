<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece "sakin" rolündekiler girebilir
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'sakin') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$mesaj = "";

// Veritabanından mevcut durumu kontrol et
$stmt = $db->prepare("SELECT ilk_giris FROM Users WHERE id = ?");
$stmt->execute([$user_id]);
$ilk_giris_mi = $stmt->fetchColumn();

// Form gönderildiyse şifre güncelleme işlemini yap
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $yeni_sifre = trim($_POST['yeni_sifre']);
    $yeni_sifre_tekrar = trim($_POST['yeni_sifre_tekrar']);
    
    if(empty($yeni_sifre) || empty($yeni_sifre_tekrar)) {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Lütfen tüm alanları doldurun.</div>";
    } elseif(strlen($yeni_sifre) < 6) {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Yeni şifreniz en az 6 karakter olmalıdır.</div>";
    } elseif($yeni_sifre !== $yeni_sifre_tekrar) {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Girdiğiniz şifreler birbiriyle eşleşmiyor. Lütfen kontrol edin.</div>";
    } else {
        // Şifreyi güncelle ve ilk_giris kilidini kaldır (0 yap)
        $update = $db->prepare("UPDATE Users SET sifre = ?, ilk_giris = 0 WHERE id = ?");
        $update->execute([$yeni_sifre, $user_id]);
        
        $mesaj = "<div class='alert alert-success text-center'>
                    <i class='fas fa-check-circle fs-1 mb-3 d-block'></i>
                    <h4>Şifreniz Başarıyla Oluşturuldu!</h4>
                    <p>Güvenlik işlemleriniz tamamlandı. Artık hesap özetinizi görüntüleyebilirsiniz.</p>
                    <a href='index.php' class='btn btn-success px-4 mt-2'>Hesap Özetime Git</a>
                  </div>";
        
        $ilk_giris_mi = 0; // Menülerin kilidini açmak için değişkeni anlık güncelle
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Güvenlik Ayarları - Site Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .sakin-navbar { background: linear-gradient(to right, #2c3e50, #3498db); }
        /* Şifre başarılı olduğunda formu gizlemek için */
        .basarili-gizle { display: <?= ($mesaj != "" && strpos($mesaj, 'alert-success') !== false) ? 'none' : 'block' ?>; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sakin-navbar shadow-sm mb-5">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-home me-2"></i>Dairem</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sakinMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="sakinMenu">
            <ul class="navbar-nav me-auto">
                <?php if($ilk_giris_mi == 1): ?>
                    <!-- İlk girişte menüler kilitli (Tıklanamaz) -->
                    <li class="nav-item"><a class="nav-link text-muted" href="#" style="cursor:not-allowed;">Hesap Özeti <i class="fas fa-lock small"></i></a></li>
                    <li class="nav-item"><a class="nav-link text-muted" href="#" style="cursor:not-allowed;">Yönetime Yaz <i class="fas fa-lock small"></i></a></li>
                <?php else: ?>
                    <!-- Normal durumda menüler aktif -->
                    <li class="nav-item"><a class="nav-link" href="index.php">Hesap Özeti</a></li>
                    <li class="nav-item"><a class="nav-link" href="talepler.php">Yönetime Yaz</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link" href="anketler.php">Anketler</a></li>
                <li class="nav-item"><a class="nav-link active" href="ayarlar.php">Şifre & Güvenlik</a></li>
                
            </ul>
            <div class="d-flex align-items-center text-light">
                <span class="me-3"><i class="fas fa-user me-1"></i> <?= htmlspecialchars($_SESSION['ad_soyad'] ?? 'Sakin') ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Çıkış Yap</a>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            
            <?php if($ilk_giris_mi == 1 && empty($_POST)): ?>
                <div class="alert alert-warning shadow-sm border-0 mb-4">
                    <h5 class="alert-heading fw-bold"><i class="fas fa-shield-alt me-2"></i>Hesap Güvenliği</h5>
                    <p class="mb-0 small">Sisteme ilk kez giriş yaptığınız için yöneticinin size verdiği geçici şifreyi kendi belirleyeceğiniz <strong>yeni ve güvenli bir şifre</strong> ile değiştirmeniz zorunludur.</p>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-bottom text-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-key text-primary me-2"></i>Şifre İşlemleri</h5>
                </div>
                <div class="card-body p-4">
                    
                    <?= $mesaj ?>

                    <form method="POST" action="" class="basarili-gizle">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Yeni Şifreniz</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" name="yeni_sifre" class="form-control" placeholder="En az 6 karakter" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Yeni Şifreniz (Tekrar)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" name="yeni_sifre_tekrar" class="form-control" placeholder="Şifrenizi doğrulayın" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-save me-2"></i>Şifremi Kaydet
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