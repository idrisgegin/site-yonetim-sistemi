<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece giriş yapmış yöneticiler
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

// ---------------------------------------------------------
// EXCEL DIŞA AKTARMA İŞLEMİ
// ---------------------------------------------------------
if(isset($_GET['export']) && $_GET['export'] == 'excel') {
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=Site_Cari_Durum_Raporu_" . date('d_m_Y') . ".xls");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "\xEF\xBB\xBF"; // Türkçe karakter (UTF-8) uyumluluğu için BOM

    echo "<table border='1'>";
    echo "<tr>
            <th style='background-color:#1e293b; color:#fff;'>Blok / Daire</th>
            <th style='background-color:#1e293b; color:#fff;'>Sakin Ad Soyad</th>
            <th style='background-color:#1e293b; color:#fff;'>Telefon</th>
            <th style='background-color:#1e293b; color:#fff;'>Toplam Tahakkuk (Borç)</th>
            <th style='background-color:#1e293b; color:#fff;'>Toplam Tahsilat (Odenen)</th>
            <th style='background-color:#1e293b; color:#fff;'>Kalan Bakiye</th>
          </tr>";

    $sql_excel = "SELECT f.blok_adi, f.daire_no, u.ad_soyad, u.telefon,
            (SELECT COALESCE(SUM(tutar), 0) FROM Transactions WHERE daire_id = f.id AND islem_tipi = 'borc') as toplam_borc,
            (SELECT COALESCE(SUM(tutar), 0) FROM Transactions WHERE daire_id = f.id AND islem_tipi = 'odeme') as toplam_odeme
            FROM Flats f
            LEFT JOIN Users u ON f.kullanici_id = u.id
            ORDER BY f.blok_adi, f.daire_no";
    $rapor_daireler = $db->query($sql_excel)->fetchAll();

    foreach($rapor_daireler as $d) {
        $bakiye = $d['toplam_borc'] - $d['toplam_odeme'];
        $bakiye_durum = $bakiye > 0 ? $bakiye . " TL (Borclu)" : "Borcu Yok";
        $ad_soyad = $d['ad_soyad'] ? $d['ad_soyad'] : "Bos Daire";
        $telefon = $d['telefon'] ? $d['telefon'] : "-";
        
        echo "<tr>
                <td>{$d['blok_adi']}-{$d['daire_no']}</td>
                <td>{$ad_soyad}</td>
                <td>{$telefon}</td>
                <td>{$d['toplam_borc']} TL</td>
                <td>{$d['toplam_odeme']} TL</td>
                <td><b>{$bakiye_durum}</b></td>
              </tr>";
    }
    echo "</table>";
    exit;
}

// ---------------------------------------------------------
// NORMAL SAYFA YÜKLENMESİ
// ---------------------------------------------------------
$mesaj = "";

// Manuel Tahsilat İşlemi
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['daire_id'])) {
    $daire_id = intval($_POST['daire_id']);
    $tutar = floatval($_POST['tutar']);
    $aciklama = trim($_POST['aciklama']);

    if($tutar > 0 && !empty($aciklama)) {
        $stmt = $db->prepare("INSERT INTO Transactions (daire_id, islem_tipi, tutar, aciklama, tarih) VALUES (?, 'odeme', ?, ?, NOW())");
        if($stmt->execute([$daire_id, $tutar, $aciklama])) {
            $mesaj = "<div class='alert alert-success d-flex align-items-center mb-4 shadow-sm'>
                        <i class='fas fa-check-circle fs-3 me-3'></i> 
                        <div>Tahsilat başarıyla kaydedildi ve kasa bakiyesine eklendi!</div>
                      </div>";
        }
    } else {
        $mesaj = "<div class='alert alert-danger'>Lütfen tutar ve açıklama giriniz.</div>";
    }
}

// Cari Durumları Çek
$sql = "SELECT f.id as daire_id, f.blok_adi, f.daire_no, u.ad_soyad, u.telefon,
        (SELECT COALESCE(SUM(tutar), 0) FROM Transactions WHERE daire_id = f.id AND islem_tipi = 'borc') as toplam_borc,
        (SELECT COALESCE(SUM(tutar), 0) FROM Transactions WHERE daire_id = f.id AND islem_tipi = 'odeme') as toplam_odeme
        FROM Flats f
        LEFT JOIN Users u ON f.kullanici_id = u.id
        ORDER BY f.blok_adi, f.daire_no";
$daireler = $db->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Takip ve Raporlama - Site Yönetimi</title>
    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        @media print {
            .no-print { display: none !important; }
            .card { border: none !important; box-shadow: none !important; }
            body { background-color: #fff; }
        }
    </style>
</head>
<body>

<!-- Menüyü Doğrudan Gömüyoruz (Yazdırıldığında gizlenmesi için no-print sınıfı içinde) -->
<div class="no-print">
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
                    <!-- Bulunduğumuz Sayfa: Cari Takip -->
                    <li class="nav-item"><a class="nav-link rounded px-3 active bg-white bg-opacity-10 text-white" href="takip.php"><i class="fas fa-users me-1"></i> Cari Takip</a></li>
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
</div>

<div class="container-fluid px-4 mb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-dark mb-0"><i class="fas fa-users text-primary me-2"></i>Cari Takip ve Tahsilat</h4>
        
        <!-- RAPORLAMA BUTONLARI -->
        <div class="d-flex gap-2 no-print">
            <button onclick="window.print()" class="btn btn-outline-secondary shadow-sm d-flex align-items-center">
                <i class="fas fa-file-pdf me-2"></i> PDF / Yazdır
            </button>
            <a href="?export=excel" class="btn btn-success shadow-sm d-flex align-items-center">
                <i class="fas fa-file-excel me-2"></i> Excel'e Aktar
            </a>
        </div>
    </div>

    <?= $mesaj ?>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center">
                    <thead class="table-light shadow-sm">
                        <tr>
                            <th class="ps-4 text-start">Blok / Daire</th>
                            <th class="text-start">Sakin Bilgisi</th>
                            <th>Toplam Tahakkuk</th>
                            <th>Toplam Tahsilat</th>
                            <th>Kalan Bakiye</th>
                            <th class="pe-4 text-end no-print">Hızlı İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($daireler as $d): ?>
                            <?php 
                                $bakiye = $d['toplam_borc'] - $d['toplam_odeme'];
                                $durum_class = $bakiye > 0 ? 'text-danger' : 'text-success';
                            ?>
                            <tr>
                                <td class="ps-4 text-start">
                                    <span class="badge bg-dark fs-6"><?= $d['blok_adi'] ?>-<?= $d['daire_no'] ?></span>
                                </td>
                                <td class="text-start">
                                    <div class="fw-bold text-dark"><?= $d['ad_soyad'] ?? '<span class="text-muted fst-italic">Boş Daire</span>' ?></div>
                                    <div class="text-muted small"><?= $d['telefon'] ?? '-' ?></div>
                                </td>
                                <td class="fw-medium"><?= number_format($d['toplam_borc'], 2, ',', '.') ?> ₺</td>
                                <td class="fw-medium text-success"><?= number_format($d['toplam_odeme'], 2, ',', '.') ?> ₺</td>
                                <td class="fw-bold <?= $durum_class ?>">
                                    <?= number_format($bakiye, 2, ',', '.') ?> ₺
                                </td>
                                <td class="pe-4 text-end no-print">
                                    <button type="button" class="btn btn-sm btn-primary <?= !$d['ad_soyad'] ? 'disabled' : '' ?>" data-bs-toggle="modal" data-bs-target="#tahsilatModal<?= $d['daire_id'] ?>">
                                        <i class="fas fa-hand-holding-usd me-1"></i> Ödeme Al
                                    </button>

                                    <div class="modal fade text-start" id="tahsilatModal<?= $d['daire_id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header bg-light">
                                                    <h5 class="modal-title fw-bold"><i class="fas fa-receipt text-primary me-2"></i>Tahsilat Ekranı</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="">
                                                    <div class="modal-body p-4">
                                                        <div class="alert alert-warning small mb-4">
                                                            <strong><?= $d['blok_adi'] ?>-<?= $d['daire_no'] ?></strong> (<?= $d['ad_soyad'] ?>) için tahsilat yapıyorsunuz. Güncel borç: <strong><?= number_format($bakiye, 2, ',', '.') ?> ₺</strong>
                                                        </div>
                                                        <input type="hidden" name="daire_id" value="<?= $d['daire_id'] ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">Alınan Tutar (TL)</label>
                                                            <input type="number" step="0.01" name="tutar" class="form-control" value="<?= $bakiye > 0 ? $bakiye : '' ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">İşlem Açıklaması</label>
                                                            <input type="text" name="aciklama" class="form-control" placeholder="Örn: Elden aidat tahsilatı" required>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                                                        <button type="submit" class="btn btn-success fw-bold"><i class="fas fa-save me-2"></i>Tahsilatı Kaydet</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>