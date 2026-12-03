<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece yöneticiler
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
    header("Location: ../sakin/login.php");
    exit;
}

$mesaj = "";

// Form gönderildiyse yeni anket oluştur
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    if(isset($_POST['soru']) && isset($_POST['secenekler'])) {
        $soru = trim($_POST['soru']);
        // Seçenekleri satır satır ayır ve boş olanları temizle
        $secenekler = array_filter(array_map('trim', explode("\n", $_POST['secenekler'])));

        if(!empty($soru) && count($secenekler) >= 2) {
            try {
                $db->beginTransaction();

                // 1. Anketi kaydet
                $stmt = $db->prepare("INSERT INTO Polls (soru, durum, tarih) VALUES (?, 'aktif', NOW())");
                $stmt->execute([$soru]);
                $poll_id = $db->lastInsertId();

                // 2. Seçenekleri kaydet
                $stmt_opt = $db->prepare("INSERT INTO PollOptions (poll_id, secenek) VALUES (?, ?)");
                foreach($secenekler as $secenek) {
                    $stmt_opt->execute([$poll_id, $secenek]);
                }

                $db->commit();
                $mesaj = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i>Anket başarıyla yayına alındı!</div>";
            } catch (Exception $e) {
                $db->rollBack();
                $mesaj = "<div class='alert alert-danger'>Hata oluştu: " . $e->getMessage() . "</div>";
            }
        } else {
            $mesaj = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle me-2'></i>Lütfen bir soru ve en az 2 şık giriniz.</div>";
        }
    }

    // Anket Silme
    if(isset($_POST['sil_id'])) {
        $sil_id = intval($_POST['sil_id']);
        $stmt_sil = $db->prepare("DELETE FROM Polls WHERE id = ?");
        $stmt_sil->execute([$sil_id]);
        $mesaj = "<div class='alert alert-success shadow-sm'><i class='fas fa-trash me-2'></i>Anket sistemden kaldırıldı.</div>";
    }
}

// Anketleri ve seçeneklerini çek
$anketler = $db->query("SELECT * FROM Polls ORDER BY tarih DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anket Yönetimi - Site Yönetimi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>body { background-color: #f1f5f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }</style>
</head>
<body>

<!-- Yönetici Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm mb-4" style="background-color: #0f172a; border-bottom: 1px solid rgba(255,255,255,0.05);">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
            <div class="bg-primary rounded p-1 me-2"><i class="fas fa-city text-white fs-6"></i></div>
            Sistem Yöneticisi
        </a>
        <div class="collapse navbar-collapse" id="adminMenu">
            <ul class="navbar-nav me-auto ms-lg-3 gap-1">
                <li class="nav-item"><a class="nav-link rounded px-3" href="index.php"><i class="fas fa-chart-pie me-1"></i> Özet</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="finans.php"><i class="fas fa-file-invoice-dollar me-1"></i> Finans</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="takip.php"><i class="fas fa-users me-1"></i> Cari Takip</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="giderler.php"><i class="fas fa-minus-circle me-1"></i> Kasa & Giderler</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="talepler.php"><i class="fas fa-headset me-1"></i> Destek</a></li>
                <li class="nav-item"><a class="nav-link rounded px-3" href="duyurular.php"><i class="fas fa-bullhorn me-1"></i> Duyurular</a></li> 
                <li class="nav-item"><a class="nav-link rounded px-3 active bg-white bg-opacity-10 text-white" href="anketler.php"><i class="fas fa-poll me-1"></i> Anketler</a></li> 
            </ul>
            <div class="d-flex align-items-center gap-3">
                <a href="kullanici_ekle.php" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm"><i class="fas fa-user-plus me-1"></i> Sakin Ekle</a>
                <a href="../sakin/logout.php" class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm"><i class="fas fa-sign-out-alt me-1"></i> Çıkış</a>
            </div>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 mb-5">
    <?= $mesaj ?>

    <div class="row">
        <!-- SOL: ANKET OLUŞTURMA FORMU -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-poll text-primary me-2"></i>Yeni Anket Başlat</h6>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Anket Sorusu</label>
                            <input type="text" name="soru" class="form-control" placeholder="Örn: Kamelya yenilensin mi?" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Seçenekler (Her satıra bir şık yazın)</label>
                            <textarea name="secenekler" class="form-control" rows="5" placeholder="Evet&#10;Hayır&#10;Kararsızım" required></textarea>
                            <div class="form-text small mt-1">Her satıra yeni bir şık gelecek şekilde en az 2 seçenek yazın.</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                            <i class="fas fa-paper-plane me-2"></i>Anketi Yayınla
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- SAĞ: ANKETLER VE SONUÇLARI -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm border-0 rounded-3">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-list text-secondary me-2"></i>Yürütülen Anketler ve Sonuçları</h6>
                </div>
                <div class="card-body p-4">
                    <?php if(count($anketler) == 0): ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-poll-h fs-1 d-block mb-2 text-light"></i>Sistemde kayıtlı anket bulunmuyor.
                        </div>
                    <?php else: ?>
                        <?php foreach($anketler as $a): ?>
                            <div class="border rounded-3 p-4 mb-4 bg-light bg-opacity-50 shadow-sm">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($a['soru']) ?></h5>
                                    <form method="POST" action="" onsubmit="return confirm('Bu anketi silmek istediğinize emin misiniz?');">
                                        <input type="hidden" name="sil_id" value="<?= $a['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                                <span class="text-muted small d-block mb-3"><i class="far fa-calendar-alt me-1"></i> Tarih: <?= date('d.m.Y H:i', strtotime($a['tarih'])) ?></span>

                                <!-- Seçenekler ve Oy Oranları -->
                                <?php 
                                    $secenekler = $db->prepare("SELECT * FROM PollOptions WHERE poll_id = ?");
                                    $secenekler->execute([$a['id']]);
                                    $opts = $secenekler->fetchAll();

                                    $toplam_oy = $db->prepare("SELECT COUNT(*) FROM PollVotes WHERE poll_id = ?");
                                    $toplam_oy->execute([$a['id']]);
                                    $t_oy = $toplam_oy->fetchColumn();
                                ?>
                                <div class="vstack gap-2">
                                    <?php foreach($opts as $opt): 
                                        $oy_sorgu = $db->prepare("SELECT COUNT(*) FROM PollVotes WHERE option_id = ?");
                                        $oy_sorgu->execute([$opt['id']]);
                                        $o_sayisi = $oy_sorgu->fetchColumn();

                                        $yuzde = $t_oy > 0 ? round(($o_sayisi / $t_oy) * 100) : 0;
                                    ?>
                                        <div>
                                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                                <span><?= htmlspecialchars($opt['secenek']) ?></span>
                                                <span class="text-muted"><?= $o_sayisi ?> oy (%<?= $yuzde ?>)</span>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $yuzde ?>%;"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-end mt-3 text-muted small fst-italic">Toplam Katılım: <strong><?= $t_oy ?></strong> oy</div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>