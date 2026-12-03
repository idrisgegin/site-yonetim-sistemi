<?php
session_start();
require_once '../includes/config.php';

// Güvenlik Duvarı
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

$mesaj = "";

// Form gönderildiyse gideri kaydet ve kasadan düş
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kategori = $_POST['kategori'];
    $aciklama = trim($_POST['aciklama']);
    $tutar = floatval($_POST['tutar']);
    $tarih = $_POST['tarih'];

    if($tutar > 0 && !empty($aciklama) && !empty($kategori)) {
        $stmt = $db->prepare("INSERT INTO Expenses (kategori, aciklama, tutar, tarih) VALUES (?, ?, ?, ?)");
        if($stmt->execute([$kategori, $aciklama, $tutar, $tarih])) {
            $mesaj = "<div class='alert alert-success d-flex align-items-center mb-4 shadow-sm'>
                        <i class='fas fa-check-circle fs-3 me-3'></i> 
                        <div><strong>$tutar TL</strong> tutarındaki gider başarıyla kasadan düşüldü!</div>
                      </div>";
        } else {
            $mesaj = "<div class='alert alert-danger'>Kayıt sırasında bir hata oluştu.</div>";
        }
    } else {
        $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Lütfen tüm alanları eksiksiz doldurun.</div>";
    }
}

// ---------------- KASA DURUMU HESAPLAMA ----------------
// 1. Toplam Tahsilat (Giren Para)
$tahsilat_sorgu = $db->query("SELECT COALESCE(SUM(tutar), 0) FROM Transactions WHERE islem_tipi = 'odeme'")->fetchColumn();
// 2. Toplam Gider (Çıkan Para)
$gider_sorgu = $db->query("SELECT COALESCE(SUM(tutar), 0) FROM Expenses")->fetchColumn();
// 3. Net Kasa
$net_kasa = $tahsilat_sorgu - $gider_sorgu;

// Geçmiş Giderleri Çek
$giderler = $db->query("SELECT * FROM Expenses ORDER BY tarih DESC, id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasa & Gider Yönetimi - Site Yönetimi</title>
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
                <li class="nav-item"><a class="nav-link rounded px-3 active bg-white bg-opacity-10 text-white" href="giderler.php"><i class="fas fa-minus-circle me-1"></i> Kasa & Giderler</a></li>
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

<div class="container-fluid px-4">
    
    <!-- KASA ÖZETİ KARTLARI -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white rounded-3 h-100 border-start border-4 border-success">
                <div class="card-body py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1 fw-bold text-uppercase small">Toplam Tahsilat (Giren)</h6>
                        <h3 class="mb-0 text-success fw-bold"><?= number_format($tahsilat_sorgu, 2, ',', '.') ?> ₺</h3>
                    </div>
                    <div class="text-success opacity-50"><i class="fas fa-hand-holding-usd fs-1"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-white rounded-3 h-100 border-start border-4 border-danger">
                <div class="card-body py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1 fw-bold text-uppercase small">Toplam Harcama (Çıkan)</h6>
                        <h3 class="mb-0 text-danger fw-bold"><?= number_format($gider_sorgu, 2, ',', '.') ?> ₺</h3>
                    </div>
                    <div class="text-danger opacity-50"><i class="fas fa-file-invoice fs-1"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-4 <?= $net_kasa >= 0 ? 'border-primary bg-white' : 'border-danger bg-light' ?>">
                <div class="card-body py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1 fw-bold text-uppercase small">Net Kasa Bakiyesi</h6>
                        <h3 class="mb-0 <?= $net_kasa >= 0 ? 'text-primary' : 'text-danger' ?> fw-bold">
                            <?= number_format($net_kasa, 2, ',', '.') ?> ₺
                        </h3>
                    </div>
                    <div class="<?= $net_kasa >= 0 ? 'text-primary' : 'text-danger' ?> opacity-50"><i class="fas fa-vault fs-1"></i></div>
                </div>
            </div>
        </div>
    </div>

    <?= $mesaj ?>

    <div class="row">
        <!-- SOL: YENİ GİDER EKLEME FORMU -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-minus-circle text-danger me-2"></i>Yeni Gider Çıkışı Yap</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Gider Kategorisi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-tags text-muted"></i></span>
                                <select name="kategori" class="form-select" required>
                                    <option value="" selected disabled>Seçiniz...</option>
                                    <option value="Elektrik Faturası">Elektrik Faturası</option>
                                    <option value="Su Faturası">Su Faturası</option>
                                    <option value="Asansör Bakım/Onarım">Asansör Bakım/Onarım</option>
                                    <option value="Personel Maaş/SGK">Personel Maaş/SGK</option>
                                    <option value="Temizlik Malzemesi">Temizlik Malzemesi</option>
                                    <option value="Peyzaj ve Bahçe">Peyzaj ve Bahçe</option>
                                    <option value="Demirbaş Alımı">Demirbaş Alımı</option>
                                    <option value="Diğer">Diğer</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tutar (TL)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-lira-sign text-muted"></i></span>
                                <input type="number" step="0.01" name="tutar" class="form-control" placeholder="Örn: 2500" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Fatura / İşlem Tarihi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="far fa-calendar-alt text-muted"></i></span>
                                <input type="date" name="tarih" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">Detaylı Açıklama</label>
                            <textarea name="aciklama" class="form-control" rows="2" placeholder="Örn: B Blok asansör aylık periyodik bakımı" required></textarea>
                        </div>

                        <button type="submit" class="btn btn-danger w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-receipt me-2"></i>Kasadan Düş
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- SAĞ: GİDER GEÇMİŞİ / FATURA LİSTESİ -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm border-0 rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-list text-secondary me-2"></i>Site Harcama / Gider Listesi</h6>
                    <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1"></i>Yazdır</button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 500px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0 text-center">
                            <thead class="table-light position-sticky top-0 shadow-sm">
                                <tr>
                                    <th class="ps-3 text-start">Tarih</th>
                                    <th>Kategori</th>
                                    <th class="text-start">Açıklama</th>
                                    <th class="text-end pe-4">Tutar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($giderler) == 0): ?>
                                    <tr><td colspan="4" class="text-muted py-5"><i class="fas fa-box-open fs-2 d-block mb-2 text-light"></i>Henüz bir gider kaydı bulunmuyor.</td></tr>
                                <?php else: ?>
                                    <?php foreach($giderler as $g): ?>
                                        <tr>
                                            <td class="ps-3 text-start text-muted small"><i class="far fa-calendar-alt me-1"></i> <?= date('d.m.Y', strtotime($g['tarih'])) ?></td>
                                            <td><span class="badge bg-secondary rounded-pill px-3"><?= htmlspecialchars($g['kategori']) ?></span></td>
                                            <td class="text-start"><?= htmlspecialchars($g['aciklama']) ?></td>
                                            <td class="text-end pe-4 text-danger fw-bold">-<?= number_format($g['tutar'], 2, ',', '.') ?> ₺</td>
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