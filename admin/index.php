<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece giriş yapmış yöneticiler
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

// --- İSTATİSTİKLERİ HESAPLA ---

// 1. Daire ve Sakin Sayıları
$toplam_daire = $db->query("SELECT COUNT(id) FROM Flats")->fetchColumn();
$dolu_daire = $db->query("SELECT COUNT(id) FROM Flats WHERE durum = 'dolu'")->fetchColumn();
$bos_daire = $toplam_daire - $dolu_daire;

// 2. Kasa ve Finans (Gelir / Gider)
$toplam_gelir = $db->query("SELECT COALESCE(SUM(tutar), 0) FROM Transactions WHERE islem_tipi = 'odeme'")->fetchColumn();
$toplam_gider = $db->query("SELECT COALESCE(SUM(tutar), 0) FROM Expenses")->fetchColumn();
$net_kasa = $toplam_gelir - $toplam_gider;

// Bekleyen Tahsilat (Ödenmemiş Borçlar Toplamı)
$toplam_borc_yazilan = $db->query("SELECT COALESCE(SUM(tutar), 0) FROM Transactions WHERE islem_tipi = 'borc'")->fetchColumn();
$bekleyen_tahsilat = $toplam_borc_yazilan - $toplam_gelir;
if($bekleyen_tahsilat < 0) $bekleyen_tahsilat = 0; // Fazla ödeme varsa eksiye düşmesin

// 3. Destek Talepleri
$acik_talep = $db->query("SELECT COUNT(id) FROM Tickets WHERE durum = 'acik'")->fetchColumn();
$kapali_talep = $db->query("SELECT COUNT(id) FROM Tickets WHERE durum = 'kapali'")->fetchColumn();

// Son 5 Finansal Hareket (UNION Hatasını önlemek için PHP ile birleştiriyoruz)
$tahsilatlar = $db->query("SELECT 'Tahsilat (Gelir)' as tur, aciklama, tutar, tarih FROM Transactions WHERE islem_tipi = 'odeme' ORDER BY tarih DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$giderler_liste = $db->query("SELECT 'Kasa Çıkışı (Gider)' as tur, aciklama, tutar, tarih FROM Expenses ORDER BY tarih DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// İki diziyi birleştir, tarihe göre yeniden eskiye sırala ve ilk 5'i al
$son_hareketler = array_merge($tahsilatlar, $giderler_liste);
usort($son_hareketler, function($a, $b) {
    return strtotime($b['tarih']) - strtotime($a['tarih']);
});
$son_hareketler = array_slice($son_hareketler, 0, 5);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yönetim Özeti - Site Yönetim Portalı</title>
    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card { border: none; border-radius: 12px; transition: transform 0.2s; }
        .card:hover { transform: translateY(-3px); }
        .icon-box { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
    </style>
</head>
<body>

<!-- Yönetici Navbar'ı -->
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
                <li class="nav-item"><a class="nav-link rounded px-3 active bg-white bg-opacity-10 text-white" href="index.php"><i class="fas fa-chart-pie me-1"></i> Özet</a></li>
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
                        <span class="fw-medium small"><?= htmlspecialchars($_SESSION['ad_soyad'] ?? 'Yönetici') ?></span>
                    </div>
                </div>
                
                <a href="../sakin/logout.php" class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm d-flex align-items-center">
                    <i class="fas fa-sign-out-alt me-1"></i> Çıkış
                </a>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 mb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0">Yönetim Özeti (Dashboard)</h4>
        <span class="text-muted small"><i class="far fa-calendar-alt me-1"></i> <?= date('d.m.Y') ?></span>
    </div>

    <!-- ÜST KARTLAR (ÖZET RAKAMLAR) -->
    <div class="row g-4 mb-4">
        <!-- Kasa Kartı -->
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-muted fw-bold text-uppercase small mb-0">Net Kasa Bakiyesi</h6>
                        <div class="icon-box bg-success bg-opacity-10 text-success"><i class="fas fa-vault"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-1"><?= number_format($net_kasa, 2, ',', '.') ?> ₺</h3>
                    <span class="text-success small fw-medium"><i class="fas fa-arrow-up me-1"></i>Toplam Gelir: <?= number_format($toplam_gelir, 2, ',', '.') ?> ₺</span>
                </div>
            </div>
        </div>
        
        <!-- Bekleyen Tahsilat -->
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-muted fw-bold text-uppercase small mb-0">Bekleyen Tahsilat</h6>
                        <div class="icon-box bg-warning bg-opacity-10 text-warning"><i class="fas fa-hand-holding-usd"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-1"><?= number_format($bekleyen_tahsilat, 2, ',', '.') ?> ₺</h3>
                    <span class="text-muted small fw-medium">Sakinlerden toplanacak bakiye</span>
                </div>
            </div>
        </div>

        <!-- Daire Durumu -->
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-muted fw-bold text-uppercase small mb-0">Doluluk Oranı</h6>
                        <div class="icon-box bg-primary bg-opacity-10 text-primary"><i class="fas fa-home"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-1"><?= $dolu_daire ?> / <?= $toplam_daire ?></h3>
                    <span class="text-primary small fw-medium"><?= $bos_daire ?> daire şu an boş</span>
                </div>
            </div>
        </div>

        <!-- Bekleyen Talepler -->
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100 bg-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="text-muted fw-bold text-uppercase small mb-0">Açık Talepler</h6>
                        <div class="icon-box bg-danger bg-opacity-10 text-danger"><i class="fas fa-tools"></i></div>
                    </div>
                    <h3 class="fw-bold text-dark mb-1"><?= $acik_talep ?></h3>
                    <span class="text-danger small fw-medium"><i class="fas fa-exclamation-circle me-1"></i>Müdahale bekliyor</span>
                </div>
            </div>
        </div>
    </div>

    <!-- GRAFİKLER VE SON HAREKETLER -->
    <div class="row g-4">
        <!-- Sol: Gelir Gider Grafiği -->
        <div class="col-lg-7">
            <div class="card shadow-sm h-100 bg-white">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-bar text-primary me-2"></i>Finansal Durum Analizi</h6>
                </div>
                <div class="card-body p-4 d-flex align-items-center justify-content-center">
                    <canvas id="finansGrafik" style="max-height: 300px;"></canvas>
                </div>
            </div>
        </div>

        <!-- Sağ: Destek Talepleri Pasta Grafiği & Son Hareketler -->
        <div class="col-lg-5">
            <div class="card shadow-sm mb-4 bg-white">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-chart-pie text-warning me-2"></i>Destek Talepleri Dağılımı</h6>
                </div>
                <div class="card-body p-3 d-flex align-items-center justify-content-center">
                    <canvas id="talepGrafik" style="max-height: 200px;"></canvas>
                </div>
            </div>
            
            <div class="card shadow-sm bg-white">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0 text-dark"><i class="fas fa-history text-secondary me-2"></i>Son Finansal Hareketler</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php if(count($son_hareketler) == 0): ?>
                            <div class="p-4 text-center text-muted small">Henüz işlem bulunmuyor.</div>
                        <?php else: ?>
                            <?php foreach($son_hareketler as $islem): ?>
                                <div class="list-group-item px-4 py-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold text-dark small"><?= htmlspecialchars($islem['aciklama']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            <i class="far fa-calendar-alt me-1"></i> <?= date('d.m.Y', strtotime($islem['tarih'])) ?> | 
                                            <span class="<?= $islem['tur'] == 'Tahsilat (Gelir)' ? 'text-success' : 'text-danger' ?>"><?= htmlspecialchars($islem['tur']) ?></span>
                                        </div>
                                    </div>
                                    <div class="fw-bold <?= $islem['tur'] == 'Tahsilat (Gelir)' ? 'text-success' : 'text-danger' ?>">
                                        <?= $islem['tur'] == 'Tahsilat (Gelir)' ? '+' : '-' ?><?= number_format($islem['tutar'], 2, ',', '.') ?> ₺
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // 1. Gelir - Gider Çubuk Grafiği
    const ctxFinans = document.getElementById('finansGrafik').getContext('2d');
    new Chart(ctxFinans, {
        type: 'bar',
        data: {
            labels: ['Toplam Gelir (Tahsilat)', 'Toplam Gider (Harcama)'],
            datasets: [{
                label: 'Tutar (₺)',
                data: [<?= $toplam_gelir ?>, <?= $toplam_gider ?>],
                backgroundColor: [
                    'rgba(16, 185, 129, 0.8)', // Yeşil (Gelir)
                    'rgba(239, 68, 68, 0.8)'   // Kırmızı (Gider)
                ],
                borderColor: [
                    'rgba(16, 185, 129, 1)',
                    'rgba(239, 68, 68, 1)'
                ],
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // 2. Destek Talepleri Pasta Grafiği
    const ctxTalep = document.getElementById('talepGrafik').getContext('2d');
    new Chart(ctxTalep, {
        type: 'doughnut',
        data: {
            labels: ['Çözülen Talepler', 'Bekleyen (Açık) Talepler'],
            datasets: [{
                data: [<?= $kapali_talep ?>, <?= $acik_talep ?>],
                backgroundColor: [
                    'rgba(59, 130, 246, 0.8)', // Mavi (Çözülen)
                    'rgba(245, 158, 11, 0.8)'  // Turuncu (Bekleyen)
                ],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            cutout: '65%',
            plugins: {
                legend: { position: 'right' }
            }
        }
    });
</script>
</body>
</html>