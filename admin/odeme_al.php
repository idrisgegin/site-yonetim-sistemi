<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece yönetici erişebilir
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

// URL'den daire ID'sini al (Eğer ID yoksa takip listesine geri at)
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: takip.php");
    exit;
}

$daire_id = intval($_GET['id']);
$mesaj = "";

// Form gönderildiyse ödemeyi kaydet
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tutar = floatval($_POST['tutar']);
    $aciklama = trim($_POST['aciklama']);
    $islem_tarihi = $_POST['islem_tarihi'];

    if($tutar > 0 && !empty($aciklama) && !empty($islem_tarihi)) {
        // İşlem türünü 'odeme' olarak kaydediyoruz. Sütun adı islem_tarihi değil, "tarih"
        $stmt = $db->prepare("INSERT INTO Transactions (daire_id, islem_tipi, tutar, aciklama, tarih) VALUES (?, 'odeme', ?, ?, ?)");
        
        if($stmt->execute([$daire_id, $tutar, $aciklama, $islem_tarihi])) {
            $mesaj = "<div class='alert alert-success d-flex align-items-center'>
                        <i class='fas fa-check-circle fs-4 me-2'></i> 
                        <div>Tahsilat başarıyla kaydedildi! Listeye yönlendiriliyorsunuz...</div>
                      </div>";
            header("refresh:2;url=takip.php"); // 2 saniye sonra geri dön
        } else {
            $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Kayıt sırasında bir hata oluştu.</div>";
        }
    } else {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-info-circle me-2'></i>Lütfen tüm alanları eksiksiz doldurun.</div>";
    }
}

// Formda göstermek için seçilen dairenin güncel borç durumunu çekelim
$sql = "SELECT 
            f.blok_adi, f.daire_no,
            COALESCE(SUM(CASE WHEN t.islem_tipi = 'borc' THEN t.tutar ELSE -t.tutar END), 0) as bakiye
        FROM Flats f
        LEFT JOIN Transactions t ON f.id = t.daire_id
        WHERE f.id = ?
        GROUP BY f.id";
$stmt = $db->prepare($sql);
$stmt->execute([$daire_id]);
$daire = $stmt->fetch();

if(!$daire) {
    die("Daire bulunamadı.");
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tahsilat Ekle - Site Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            
            <div class="mb-3 text-start">
                <a href="takip.php" class="text-decoration-none text-muted fw-bold">
                    <i class="fas fa-arrow-left me-1"></i> Listeye Dön
                </a>
            </div>

            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-hand-holding-usd text-success me-2"></i>Tahsilat / Ödeme Girişi</h5>
                </div>
                <div class="card-body p-4">
                    <?= $mesaj ?>
                    
                    <div class="alert bg-light border p-3 mb-4 rounded-3 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="d-block text-muted small fw-bold text-uppercase mb-1">Daire Bilgisi</span>
                            <span class="fs-5 fw-bold text-dark"><?= $daire['blok_adi'] ?> Blok - Daire <?= $daire['daire_no'] ?></span>
                        </div>
                        <div class="text-end">
                            <span class="d-block text-muted small fw-bold text-uppercase mb-1">Güncel Bakiye</span>
                            <?php if($daire['bakiye'] > 0): ?>
                                <span class="fs-5 text-danger fw-bold"><?= number_format($daire['bakiye'], 2, ',', '.') ?> ₺</span>
                            <?php elseif($daire['bakiye'] < 0): ?>
                                <span class="fs-5 text-info fw-bold"><?= number_format(abs($daire['bakiye']), 2, ',', '.') ?> ₺</span>
                            <?php else: ?>
                                <span class="fs-5 text-success fw-bold">0,00 ₺</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ödenen Tutar (TL)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-lira-sign text-muted"></i></span>
                                <!-- Yöneticinin işini hızlandırmak için güncel borcu otomatik input'a yazdırıyoruz -->
                                <input type="number" step="0.01" name="tutar" class="form-control" 
                                    value="<?= $daire['bakiye'] > 0 ? $daire['bakiye'] : '' ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">İşlem Tarihi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="far fa-calendar-alt text-muted"></i></span>
                                <input type="date" name="islem_tarihi" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Açıklama</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-pen text-muted"></i></span>
                                <input type="text" name="aciklama" class="form-control" placeholder="Örn: Elden Teslim veya EFT (Ahmet Yılmaz)" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-save me-2"></i>Ödemeyi Kaydet ve Kasaya İşle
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