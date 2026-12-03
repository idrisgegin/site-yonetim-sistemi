<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece giriş yapmış olan ve "sakin" rolündekiler görebilir
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'sakin') {
    header("Location: login.php");
    exit;
}

$kullanici_id = $_SESSION['user_id'];
$mesaj_bildirim = "";

// Sakinin daire ID'sini bul (Talep oluştururken yöneticiye hangi daireden geldiğini göstermek için şart)
$daire_bul = $db->prepare("SELECT id FROM Flats WHERE kullanici_id = ?");
$daire_bul->execute([$kullanici_id]);
$daire_id = $daire_bul->fetchColumn();

// Form gönderildiyse yeni talep oluştur
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $konu = trim($_POST['konu']);
    $mesaj = trim($_POST['mesaj']);

    // Sakinin üzerine kayıtlı bir daire varsa işlemi yap
    if(!empty($konu) && !empty($mesaj) && $daire_id) {
        // HATA DÜZELTİLDİ: 'kullanici_id' tabloda olmadığı için sadece 'daire_id' ile kayıt yapıyoruz
        $stmt = $db->prepare("INSERT INTO Tickets (daire_id, konu, mesaj, durum, tarih) VALUES (?, ?, ?, 'acik', NOW())");
        if($stmt->execute([$daire_id, $konu, $mesaj])) {
            $mesaj_bildirim = "<div class='alert alert-success alert-dismissible fade show shadow-sm' role='alert'>
                                <i class='fas fa-check-circle me-2'></i> Talebiniz yönetime başarıyla iletildi!
                                <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                               </div>";
        }
    } elseif(!$daire_id) {
        $mesaj_bildirim = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Üzerinize kayıtlı bir daire bulunmadığı için talep oluşturamazsınız.</div>";
    }
}

// Kullanıcının geçmiş taleplerini çek (HATA DÜZELTİLDİ: kullanici_id yerine daire_id ile filtreliyoruz)
$talepler = [];
if($daire_id) {
    $stmt_b = $db->prepare("SELECT * FROM Tickets WHERE daire_id = ? ORDER BY tarih DESC");
    $stmt_b->execute([$daire_id]);
    $talepler = $stmt_b->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetime Yaz - Sakin Paneli</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome İkonları -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .sakin-navbar { background: linear-gradient(to right, #2c3e50, #3498db); }
        .card { border: none; border-radius: 12px; transition: all 0.3s ease; }
        .card:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.08) !important; }
        .form-control:focus, .form-select:focus { box-shadow: none; border-color: #3498db; }
        .btn-gradient { background: linear-gradient(135deg, #3b82f6, #2563eb); color: white; border: none; }
        .btn-gradient:hover { background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; }
        .badge-custom { font-size: 0.85em; padding: 0.5em 0.8em; border-radius: 20px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sakin-navbar shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-home me-2"></i>Dairem</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sakinMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="sakinMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Hesap Özeti</a></li>
                <li class="nav-item"><a class="nav-link active" href="talepler.php">Yönetime Yaz</a></li>
                <li class="nav-item"><a class="nav-link" href="anketler.php">Anketler</a></li>
                <li class="nav-item"><a class="nav-link" href="ayarlar.php">Şifre & Güvenlik</a></li>
            </ul>
            <div class="d-flex align-items-center text-light">
                <span class="me-3"><i class="fas fa-user me-1"></i> <?= htmlspecialchars($_SESSION['ad_soyad'] ?? 'Sakin') ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Çıkış Yap</a>
            </div>
        </div>
    </div>
</nav>

<div class="container">
    <?= $mesaj_bildirim ?>
    <div class="row">
        
        <!-- Yeni Talep Oluşturma Formu -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white border-0 pt-4 pb-0 text-center">
                    <div class="d-inline-block bg-light text-primary rounded-circle mb-3 shadow-sm" style="width: 60px; height: 60px; line-height: 60px; font-size: 24px;">
                        <i class="fas fa-paper-plane"></i>
                    </div>
                    <h5 class="fw-bold">Yeni Talep Oluştur</h5>
                    <p class="text-muted small">Yönetime arıza, şikayet veya önerilerinizi iletin.</p>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="form-floating mb-3">
                            <select class="form-select" id="konu" name="konu" required>
                                <option value="" selected disabled>Seçiniz...</option>
                                <option value="Asansör Arızası">Asansör Arızası</option>
                                <option value="Temizlik Şikayeti">Temizlik Şikayeti</option>
                                <option value="Aidat / Finans İşlemi">Aidat / Finans İşlemi</option>
                                <option value="Gürültü Bildirimi">Gürültü Bildirimi</option>
                                <option value="Peyzaj ve Bahçe">Peyzaj ve Bahçe</option>
                                <option value="Diğer">Diğer</option>
                            </select>
                            <label for="konu"><i class="fas fa-tag me-1 text-primary"></i> Konu Başlığı</label>
                        </div>
                        <div class="form-floating mb-4">
                            <textarea class="form-control" placeholder="Mesajınız" id="mesaj" name="mesaj" style="height: 120px" required></textarea>
                            <label for="mesaj"><i class="fas fa-comment-dots me-1 text-primary"></i> Detaylı Açıklama</label>
                        </div>
                        <button type="submit" class="btn btn-gradient w-100 rounded-pill py-2 fw-bold shadow-sm <?= !$daire_id ? 'disabled' : '' ?>">
                            <i class="fas fa-paper-plane me-2"></i> Talebi Gönder
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Geçmiş Talepler Listesi -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="fas fa-history text-secondary me-2"></i>Geçmiş Taleplerim</h6>
                </div>
                <div class="card-body p-0">
                    <?php if(count($talepler) == 0): ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-inbox fa-3x mb-3 text-light"></i>
                            <p>Henüz oluşturduğunuz bir destek talebi bulunmuyor.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Tarih</th>
                                        <th>Konu</th>
                                        <th>Mesaj</th>
                                        <th class="text-end pe-4">Durum</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($talepler as $t): ?>
                                        <tr>
                                            <td class="text-muted small ps-4">
                                                <i class="far fa-calendar-alt me-1"></i> <?= date('d.m.Y', strtotime($t['tarih'])) ?><br>
                                                <i class="far fa-clock me-1"></i> <?= date('H:i', strtotime($t['tarih'])) ?>
                                            </td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($t['konu']) ?></td>
                                            <td class="text-muted" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                <?= htmlspecialchars($t['mesaj']) ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <?php if($t['durum'] == 'acik'): ?>
                                                    <span class="badge bg-warning text-dark badge-custom shadow-sm"><i class="fas fa-spinner fa-spin me-1"></i> Bekliyor</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success badge-custom shadow-sm"><i class="fas fa-check-double me-1"></i> Çözüldü</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>