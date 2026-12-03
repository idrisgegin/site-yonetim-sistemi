<?php
session_start();
require_once '../includes/config.php';

// Güvenlik Duvarı
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

$mesaj = "";

// Form gönderildiyse kayıt işlemini başlat
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tc_kimlik = trim($_POST['tc_kimlik']);
    $ad_soyad  = trim($_POST['ad_soyad']);
    $telefon   = trim($_POST['telefon']);
    $daire_id  = intval($_POST['daire_id']);
    
    // Basit Validasyon
    if(strlen($tc_kimlik) != 11) {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>TC Kimlik numarası 11 haneli olmalıdır.</div>";
    } elseif(empty($ad_soyad) || empty($daire_id)) {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Lütfen gerekli tüm alanları doldurun.</div>";
    } else {
        // TC Kimlik kayıtlı mı kontrol et
        $tc_kontrol = $db->prepare("SELECT id FROM Users WHERE tc_kimlik = ?");
        $tc_kontrol->execute([$tc_kimlik]);
        
        if($tc_kontrol->rowCount() > 0) {
            $mesaj = "<div class='alert alert-warning'><i class='fas fa-info-circle me-2'></i>Bu TC Kimlik numarasıyla sisteme zaten kayıtlı bir kişi var.</div>";
        } else {
            try {
                // İşlemi güvenli başlat
                if(!$db->inTransaction()) {
                    $db->beginTransaction(); 
                }

                // 1. Yeni Sakini Sisteme Ekle (Dinamik Şifre: 1234 + Blok + Daire)
                $daire_bilgi = $db->prepare("SELECT blok_adi, daire_no FROM Flats WHERE id = ?");
                $daire_bilgi->execute([$daire_id]);
                $d_bilgi = $daire_bilgi->fetch();
                
                if(!$d_bilgi) {
                    throw new Exception("Seçilen daire bulunamadı.");
                }

                $dinamik_sifre = "1234" . $d_bilgi['blok_adi'] . $d_bilgi['daire_no']; // Örn: 1234A12

                // ilk_giris varsayılan olarak veritabanında 1 eklenecek
                $stmt_user = $db->prepare("INSERT INTO Users (tc_kimlik, ad_soyad, telefon, sifre, rol) VALUES (?, ?, ?, ?, 'sakin')");
                $stmt_user->execute([$tc_kimlik, $ad_soyad, $telefon, $dinamik_sifre]);
                
                // Eklenen kullanıcının ID'sini al
                $yeni_kullanici_id = $db->lastInsertId();

                // 2. Daireyi Bu Kullanıcıya Zimmetle ve Durumunu 'dolu' Yap
                $stmt_flat = $db->prepare("UPDATE Flats SET kullanici_id = ?, durum = 'dolu' WHERE id = ?");
                $stmt_flat->execute([$yeni_kullanici_id, $daire_id]);

                $db->commit(); // İşlemleri onayla

                $mesaj = "<div class='alert alert-success d-flex align-items-center mb-4'>
                            <i class='fas fa-check-circle fs-1 me-3'></i> 
                            <div>
                                <strong>$ad_soyad</strong> sisteme eklendi ve daire zimmetlendi!<br>
                                <span class='mt-1 d-block'><b>Geçici Şifresi:</b> <span class='badge bg-dark fs-6 ms-1'>$dinamik_sifre</span></span>
                            </div>
                          </div>";
            } catch (Exception $e) {
                // Hata olursa ve aktif bir transaction varsa geri al (Çökme sorununu çözen satır)
                if($db->inTransaction()) {
                    $db->rollBack(); 
                }
                $mesaj = "<div class='alert alert-danger'><i class='fas fa-times-circle me-2'></i>Kayıt sırasında bir hata oluştu: " . $e->getMessage() . "</div>";
            }
        }
    }
}

// Sadece boş daireleri listelemek için çek
$bos_daireler = $db->query("SELECT id, blok_adi, daire_no FROM Flats WHERE durum = 'bos' ORDER BY blok_adi, daire_no")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sakin Ekle - Site Yönetimi</title>
    <!-- Bootstrap 5 & FontAwesome -->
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
            <div class="card shadow-sm border-0 rounded-3 mb-5">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-user-plus text-primary me-2"></i>Yeni Sakin Kaydı ve Daire Atama</h5>
                </div>
                <div class="card-body p-4">
                    <?= $mesaj ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">TC Kimlik No (11 Hane)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-id-card text-muted"></i></span>
                                <input type="text" name="tc_kimlik" class="form-control" maxlength="11" placeholder="Örn: 12345678901" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ad Soyad</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" name="ad_soyad" class="form-control" placeholder="Örn: Ahmet Yılmaz" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Telefon Numarası</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-phone text-muted"></i></span>
                                <input type="text" name="telefon" class="form-control" placeholder="Örn: 0555 123 45 67">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Tahsis Edilecek Daire</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-home text-muted"></i></span>
                                <select name="daire_id" class="form-select" required>
                                    <option value="" selected disabled>-- Boş Daire Seçiniz --</option>
                                    <?php if(count($bos_daireler) == 0): ?>
                                        <option value="" disabled>Tüm daireler dolu.</option>
                                    <?php else: ?>
                                        <?php foreach($bos_daireler as $d): ?>
                                            <option value="<?= $d['id'] ?>"><?= $d['blok_adi'] ?> Blok - Daire <?= $d['daire_no'] ?></option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-save me-2"></i>Kaydet ve Daireyi Ata
                        </button>
                    </form>
                    
                    <div class="mt-4 alert alert-info py-2 small border-0">
                        <i class="fas fa-info-circle me-1"></i> Yeni sakinlerin ilk giriş şifresi otomatik olarak <strong>1234 + Blok Adı + Daire No</strong> (Örn: 1234A5) olarak belirlenir. Sakinler sisteme ilk girdiklerinde bu şifreyi değiştirmeye zorlanacaktır.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>