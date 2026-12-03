<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece giriş yapmış olan ve yönetici olmayanlar görebilir
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'sakin') {
    header("Location: login.php");
    exit;
}

// Zorunlu Şifre Değiştirme Kontrolü
$user_id = $_SESSION['user_id'];
$ilk_giris_kontrol = $db->prepare("SELECT ilk_giris FROM Users WHERE id = ?");
$ilk_giris_kontrol->execute([$user_id]);
if($ilk_giris_kontrol->fetchColumn() == 1) {
    // Eğer ilk girişse, hesap özetini göstermeden şifre değiştirme ekranına zorla
    header("Location: ayarlar.php?zorunlu=1");
    exit;
}

$kullanici_id = $_SESSION['user_id'];

// Kullanıcının üzerine kayıtlı daireyi (veya daireleri) ve güncel bakiyesini bul
$sql = "SELECT f.id as daire_id, f.blok_adi, f.daire_no,
            COALESCE(SUM(CASE WHEN t.islem_tipi = 'borc' THEN t.tutar ELSE -t.tutar END), 0) as bakiye
        FROM Flats f
        LEFT JOIN Transactions t ON f.id = t.daire_id
        WHERE f.kullanici_id = ?
        GROUP BY f.id";
$stmt = $db->prepare($sql);
$stmt->execute([$kullanici_id]);
$daireler = $stmt->fetchAll();

// Eğer kullanıcının üzerine daire varsa, bu dairelerin hesap hareketlerini çek
$hareketler = [];
if(count($daireler) > 0) {
    // Kullanıcının birden fazla dairesi olabilir (Örn: A-1 ve A-2 onda olabilir), hepsinin ID'sini alıyoruz
    $daire_id_list = array_column($daireler, 'daire_id');
    $in  = str_repeat('?,', count($daire_id_list) - 1) . '?';
    
    $sql_hareket = "SELECT t.*, f.blok_adi, f.daire_no 
                    FROM Transactions t
                    JOIN Flats f ON t.daire_id = f.id
                    WHERE t.daire_id IN ($in)
                    ORDER BY t.tarih DESC, t.id DESC LIMIT 10";
    $stmt_hareket = $db->prepare($sql_hareket);
    $stmt_hareket->execute($daire_id_list);
    $hareketler = $stmt_hareket->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sakin Paneli - Site Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .sakin-navbar { background: linear-gradient(to right, #2c3e50, #3498db); }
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
                
                <li class="nav-item"><a class="nav-link active" href="index.php">Hesap Özeti</a></li>
                <li class="nav-item"><a class="nav-link" href="talepler.php">Yönetime Yaz</a></li>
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
    <div class="row">
        <!-- Sol Taraf: Güncel Borç Durumu -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-wallet text-secondary me-2"></i>Güncel Durumunuz</h6>
                </div>
                <div class="card-body">
                    <?php if(count($daireler) == 0): ?>
                        <div class="alert alert-warning text-center shadow-sm">
                            <i class="fas fa-exclamation-triangle fs-4 mb-2 d-block"></i>
                            Üzerinize kayıtlı bir daire bulunamadı. Lütfen yönetici ile iletişime geçin.
                        </div>
                    <?php else: ?>
                        <?php foreach($daireler as $d): ?>
                            <div class="p-3 border rounded mb-3 text-center bg-light">
                                <h6 class="text-muted text-uppercase mb-3"><?= $d['blok_adi'] ?> Blok - Daire <?= $d['daire_no'] ?></h6>
                                <?php if($d['bakiye'] > 0): ?>
                                    <h2 class="text-danger fw-bold mb-2"><?= number_format($d['bakiye'], 2, ',', '.') ?> ₺</h2>
                                    <span class="badge bg-danger rounded-pill px-3 py-2">Ödenmemiş Borcunuz Var</span>
                                <?php elseif($d['bakiye'] < 0): ?>
                                    <h2 class="text-success fw-bold mb-2"><?= number_format(abs($d['bakiye']), 2, ',', '.') ?> ₺</h2>
                                    <span class="badge bg-info rounded-pill px-3 py-2">Fazla Ödemeniz Var</span>
                                <?php else: ?>
                                    <h2 class="text-success fw-bold mb-2">0,00 ₺</h2>
                                    <span class="badge bg-success rounded-pill px-3 py-2"><i class="fas fa-check-circle me-1"></i>Borcunuz Yok</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="mt-4 p-3 bg-white border rounded">
                            <h6 class="fw-bold mb-2"><i class="fas fa-building text-primary me-2"></i>Banka Hesap Bilgilerimiz</h6>
                            <p class="small text-muted mb-1 font-monospace fw-bold">TR00 0000 0000 0000 0000 0000 00</p>
                            <p class="small text-muted mb-0"><i class="fas fa-info-circle me-1"></i>Açıklamaya mutlaka Blok ve Daire numaranızı yazınız.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sağ Taraf: Hesap Hareketleri Dökümü -->
        <div class="col-md-8 mb-4">
            <div class="card shadow-sm h-100 border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-list text-secondary me-2"></i>Hesap Hareketleri (Ekstre)</h6>
                    <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1"></i>Yazdır</button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Tarih</th>
                                    <th>Daire</th>
                                    <th>Açıklama</th>
                                    <th>İşlem</th>
                                    <th class="text-end pe-3">Tutar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($hareketler) == 0): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-5"><i class="fas fa-receipt fs-4 d-block mb-2 text-light"></i>Henüz bir hesap hareketi bulunmuyor.</td></tr>
                                <?php else: ?>
                                    <?php foreach($hareketler as $h): ?>
                                        <tr>
                                            <td class="ps-3 text-muted small"><?= date('d.m.Y', strtotime($h['tarih'])) ?></td>
                                            <td class="fw-bold"><?= $h['blok_adi'] ?>-<?= $h['daire_no'] ?></td>
                                            <td class="text-start"><?= htmlspecialchars($h['aciklama']) ?></td>
                                            <td>
                                                <?php if($h['islem_tipi'] == 'borc'): ?>
                                                    <span class="badge bg-danger rounded-pill px-2">Aidat/Gider</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success rounded-pill px-2">Ödemeniz</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-3">
                                                <strong class="<?= $h['islem_tipi'] == 'borc' ? 'text-danger' : 'text-success' ?>">
                                                    <?= $h['islem_tipi'] == 'borc' ? '-' : '+' ?><?= number_format($h['tutar'], 2, ',', '.') ?> ₺
                                                </strong>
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