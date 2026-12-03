<?php
session_start();
require_once '../includes/config.php';

// Güvenlik Kontrolü
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

$mesaj_bildirim = "";

// Yeni Sakin Kaydetme ve Daireye Atama İşlemi (POST)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['daire_id'])) {
    $tc_kimlik = trim($_POST['tc_kimlik']);
    $ad_soyad = trim($_POST['ad_soyad']);
    $telefon = trim($_POST['telefon']);
    $sifre = trim($_POST['sifre']);
    $daire_id = intval($_POST['daire_id']);

    try {
        // 1. Yeni kullanıcıyı Users tablosuna ekle
        $stmt_user = $db->prepare("INSERT INTO Users (tc_kimlik, ad_soyad, telefon, sifre, rol) VALUES (?, ?, ?, ?, 'sakin')");
        if($stmt_user->execute([$tc_kimlik, $ad_soyad, $telefon, $sifre])) {
            $yeni_kullanici_id = $db->lastInsertId();
            
            // 2. Bu kullanıcıyı seçilen Daireye (Flats tablosuna) ata
            $stmt_flat = $db->prepare("UPDATE Flats SET kullanici_id = ?, durum = 'dolu' WHERE id = ?");
            $stmt_flat->execute([$yeni_kullanici_id, $daire_id]);
            
            $mesaj_bildirim = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> <strong>$ad_soyad</strong> sisteme başarıyla kaydedildi ve daireye atandı!</div>";
        }
    } catch(PDOException $e) {
        $mesaj_bildirim = "<div class='alert alert-danger shadow-sm'><i class='fas fa-exclamation-triangle me-2'></i> Kayıt Hatası: Bu TC Kimlik numarası zaten sistemde kayıtlı olabilir.</div>";
    }
}

// Tüm Daireleri ve İçinde Oturanları Çek (LEFT JOIN ile boş olanları da alıyoruz)
$sql = "SELECT f.id as daire_id, f.blok_adi, f.daire_no, f.durum, u.ad_soyad, u.telefon, u.tc_kimlik 
        FROM Flats f 
        LEFT JOIN Users u ON f.kullanici_id = u.id 
        ORDER BY f.blok_adi ASC, f.daire_no ASC";
$daireler = $db->query($sql)->fetchAll();

// İstatistikler
$toplam_daire = count($daireler);
$dolu_daire = $db->query("SELECT COUNT(*) FROM Flats WHERE kullanici_id IS NOT NULL")->fetchColumn();
$bos_daire = $toplam_daire - $dolu_daire;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daire ve Sakin Yönetimi - Yönetici Paneli</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar-admin { background-color: #1e293b; }
        .kpi-card { border: none; border-radius: 12px; transition: transform 0.2s; }
        .kpi-card:hover { transform: translateY(-3px); }
        .table-card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .badge-bos { background-color: #e2e8f0; color: #475569; }
        .badge-dolu { background-color: #dcfce7; color: #166534; }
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
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card kpi-card shadow-sm border-start border-primary border-4 h-100">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold">Toplam Daire</h6>
                    <h3 class="mb-0 fw-bold text-dark"><?= $toplam_daire ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kpi-card shadow-sm border-start border-success border-4 h-100">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold">Dolu Daire (Aktif Sakin)</h6>
                    <h3 class="mb-0 fw-bold text-success"><?= $dolu_daire ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card kpi-card shadow-sm border-start border-secondary border-4 h-100">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small fw-bold">Boş Daire</h6>
                    <h3 class="mb-0 fw-bold text-secondary"><?= $bos_daire ?></h3>
                </div>
            </div>
        </div>
    </div>

    <?= $mesaj_bildirim ?>

    <div class="card table-card">
        <div class="card-header bg-white pt-4 pb-3 border-0 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold mb-0"><i class="fas fa-building text-primary me-2"></i>Tüm Daireler ve Sakin Listesi</h5>
            <div class="input-group" style="width: 250px;">
                <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                <input type="text" id="aramaKutusu" class="form-control border-start-0 bg-light" placeholder="Daire veya İsim Ara...">
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                <table class="table table-hover align-middle mb-0 text-center" id="daireTablosu">
                    <thead class="table-light position-sticky top-0 z-1">
                        <tr>
                            <th>Blok</th>
                            <th>Daire No</th>
                            <th>Durum</th>
                            <th>Sakin Adı Soyadı</th>
                            <th>Telefon</th>
                            <th>İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($daireler as $d): ?>
                            <tr>
                                <td class="fw-bold fs-5 text-secondary"><?= $d['blok_adi'] ?></td>
                                <td class="fw-bold fs-5"><?= $d['daire_no'] ?></td>
                                <td>
                                    <?php if($d['ad_soyad']): ?>
                                        <span class="badge badge-dolu px-3 py-2 rounded-pill"><i class="fas fa-user-check me-1"></i> Dolu</span>
                                    <?php else: ?>
                                        <span class="badge badge-bos px-3 py-2 rounded-pill"><i class="fas fa-door-open me-1"></i> Boş</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold text-dark"><?= $d['ad_soyad'] ?: '<span class="text-muted fst-italic">Kayıt Yok</span>' ?></td>
                                <td class="text-muted"><?= $d['telefon'] ?: '-' ?></td>
                                <td>
                                    <?php if(!$d['ad_soyad']): ?>
                                        <!-- Boş daireye sakin ekleme butonu (Modal tetikler) -->
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#sakinEkleModal" data-id="<?= $d['daire_id'] ?>" data-blok="<?= $d['blok_adi'] ?>" data-no="<?= $d['daire_no'] ?>">
                                            <i class="fas fa-plus me-1"></i> Sakin Ekle
                                        </button>
                                    <?php else: ?>
                                        <!-- Dolu daire için inceleme butonu -->
                                        <a href="takip.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3"><i class="fas fa-wallet me-1"></i> Cari Durum</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Sakin Ekleme Modalı (Popup) -->
<div class="modal fade" id="sakinEkleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i>Yeni Sakin Kaydı</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body bg-light">
                    <div class="alert alert-info py-2 mb-4">
                        <i class="fas fa-info-circle me-2"></i> Seçili Daire: <strong id="modalDaireBilgi"></strong>
                    </div>
                    <input type="hidden" name="daire_id" id="modalDaireId">
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">TC Kimlik No</label>
                        <input type="text" name="tc_kimlik" class="form-control" maxlength="11" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Ad Soyad</label>
                        <input type="text" name="ad_soyad" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Telefon Numarası</label>
                        <input type="text" name="telefon" class="form-control" placeholder="05XX..." required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-muted">Panele Giriş Şifresi</label>
                        <input type="text" name="sifre" class="form-control" value="123456" required>
                        <div class="form-text">Varsayılan şifre 123456 olarak ayarlanmıştır.</div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Kaydet ve Ata</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Arama Kutusu ve Modal JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Tablo Arama Filtresi
    document.getElementById('aramaKutusu').addEventListener('keyup', function() {
        let value = this.value.toLowerCase();
        let rows = document.querySelectorAll('#daireTablosu tbody tr');
        rows.forEach(row => {
            let text = row.innerText.toLowerCase();
            row.style.display = text.includes(value) ? '' : 'none';
        });
    });

    // Modala Daire Bilgilerini Aktarma
    var sakinEkleModal = document.getElementById('sakinEkleModal');
    sakinEkleModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        var daireId = button.getAttribute('data-id');
        var blok = button.getAttribute('data-blok');
        var no = button.getAttribute('data-no');
        
        document.getElementById('modalDaireId').value = daireId;
        document.getElementById('modalDaireBilgi').textContent = blok + ' Blok - Daire ' + no;
    });
</script>
</body>
</html>