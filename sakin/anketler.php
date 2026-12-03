<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Sadece sakinler
if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'sakin') {
    header("Location: login.php");
    exit;
}

$kullanici_id = $_SESSION['user_id'];
$mesaj = "";

// Oy verme işlemi yapıldıysa
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['poll_id']) && isset($_POST['option_id'])) {
    $poll_id = intval($_POST['poll_id']);
    $option_id = intval($_POST['option_id']);

    // Kullanıcı bu ankete daha önce oy vermiş mi kontrol et
    $kontrol = $db->prepare("SELECT id FROM PollVotes WHERE poll_id = ? AND kullanici_id = ?");
    $kontrol->execute([$poll_id, $kullanici_id]);

    if($kontrol->rowCount() > 0) {
        $mesaj = "<div class='alert alert-warning shadow-sm'><i class='fas fa-exclamation-circle me-2'></i>Bu ankete zaten oy verdiniz!</div>";
    } else {
        $oy_kaydet = $db->prepare("INSERT INTO PollVotes (poll_id, option_id, kullanici_id) VALUES (?, ?, ?)");
        if($oy_kaydet->execute([$poll_id, $option_id, $kullanici_id])) {
            $mesaj = "<div class='alert alert-success shadow-sm'><i class='fas fa-check-circle me-2'></i> Oyunuz başarıyla kaydedildi, teşekkür ederiz!</div>";
        }
    }
}

// Aktif anketleri çek
$anketler = $db->query("SELECT * FROM Polls WHERE durum = 'aktif' ORDER BY tarih DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anketler ve Oylama - Sakin Paneli</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sakin-navbar { background: linear-gradient(to right, #2c3e50, #3498db); }
        .card { border: none; border-radius: 12px; }
    </style>
</head>
<body>

<!-- Sakin Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark sakin-navbar shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php"><i class="fas fa-home me-2"></i>Dairem</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sakinMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="sakinMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Hesap Özeti</a></li>
                <li class="nav-item"><a class="nav-link" href="talepler.php">Yönetime Yaz</a></li>
                <li class="nav-item"><a class="nav-link active" href="anketler.php">Anketler</a></li>
                <li class="nav-item"><a class="nav-link" href="ayarlar.php">Şifre & Güvenlik</a></li>
            </ul>
            <div class="d-flex align-items-center text-light">
                <span class="me-3"><i class="fas fa-user me-1"></i> <?= htmlspecialchars($_SESSION['ad_soyad'] ?? 'Sakin') ?></span>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill px-3">Çıkış Yap</a>
            </div>
        </div>
    </div>
</nav>

<div class="container mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            
            <div class="mb-4">
                <h4 class="fw-bold text-dark"><i class="fas fa-poll text-primary me-2"></i>Aktif Site Anketleri</h4>
                <p class="text-muted small">Yönetimin aldığı kararlara katılmak ve fikir belirtmek için aktif oylamalara göz atın.</p>
            </div>

            <?= $mesaj ?>

            <?php if(count($anketler) == 0): ?>
                <div class="card shadow-sm text-center py-5">
                    <div class="card-body">
                        <i class="fas fa-inbox fs-1 text-muted opacity-50 mb-3"></i>
                        <h5 class="text-muted">Şu an aktif bir anket bulunmuyor.</h5>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach($anketler as $a): 
                    // Kullanıcı bu ankete oy vermiş mi kontrol et
                    $oy_kontrol = $db->prepare("SELECT option_id FROM PollVotes WHERE poll_id = ? AND kullanici_id = ?");
                    $oy_kontrol->execute([$a['id'], $kullanici_id]);
                    $verilen_oy = $oy_kontrol->fetchColumn(); // Oy verdiyse seçtiği option_id döner, vermediyse false

                    // Şıkları ve toplam oyları çek
                    $secenekler = $db->prepare("SELECT * FROM PollOptions WHERE poll_id = ?");
                    $secenekler->execute([$a['id']]);
                    $opts = $secenekler->fetchAll();

                    $toplam_oy = $db->prepare("SELECT COUNT(*) FROM PollVotes WHERE poll_id = ?");
                    $toplam_oy->execute([$a['id']]);
                    $t_oy = $toplam_oy->fetchColumn();
                ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-body p-4">
                            <h5 class="fw-bold text-dark mb-3"><i class="fas fa-question-circle text-primary me-2"></i><?= htmlspecialchars($a['soru']) ?></h5>
                            <span class="text-muted small d-block mb-4"><i class="far fa-calendar-alt me-1"></i> Yayın Tarihi: <?= date('d.m.Y H:i', strtotime($a['tarih'])) ?></span>

                            <?php if($verilen_oy !== false): ?>
                                <!-- KULLANICI OY VERMİŞSE SONUÇLARI GÖSTER -->
                                <div class="alert alert-info py-2 small mb-3"><i class="fas fa-info-circle me-1"></i> Bu ankete daha önce oy kullandınız. Sonuçlar aşağıdadır:</div>
                                <div class="vstack gap-3">
                                    <?php foreach($opts as $opt): 
                                        $o_sorgu = $db->prepare("SELECT COUNT(*) FROM PollVotes WHERE option_id = ?");
                                        $o_sorgu->execute([$opt['id']]);
                                        $o_sayisi = $o_sorgu->fetchColumn();
                                        $yuzde = $t_oy > 0 ? round(($o_sayisi / $t_oy) * 100) : 0;
                                        
                                        // Kullanıcının kendi seçtiği şıkkı vurgula
                                        $is_mine = ($verilen_oy == $opt['id']);
                                    ?>
                                        <div class="p-3 border rounded-3 <?= $is_mine ? 'border-primary bg-primary bg-opacity-10' : 'bg-light' ?>">
                                            <div class="d-flex justify-content-between small fw-semibold mb-1">
                                                <span>
                                                    <?= htmlspecialchars($opt['secenek']) ?>
                                                    <?php if($is_mine): ?><span class="badge bg-primary ms-2">Oyunuz</span><?php endif; ?>
                                                </span>
                                                <span class="text-muted"><?= $o_sayisi ?> oy (%<?= $yuzde ?>)</span>
                                            </div>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar <?= $is_mine ? 'bg-primary' : 'bg-secondary' ?>" role="progressbar" style="width: <?= $yuzde ?>%;"></div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-end mt-3 text-muted small">Toplam Katılım: <strong><?= $t_oy ?></strong> daire</div>

                            <?php else: ?>
                                <!-- KULLANICI OY VERMEMİŞSE OY VERME FORMUNU GÖSTER -->
                                <form method="POST" action="">
                                    <input type="hidden" name="poll_id" value="<?= $a['id'] ?>">
                                    <div class="vstack gap-2 mb-4">
                                        <?php foreach($opts as $opt): ?>
                                            <div class="form-check p-3 border rounded-3 bg-light">
                                                <input class="form-check-input ms-1" type="radio" name="option_id" id="opt<?= $opt['id'] ?>" value="<?= $opt['id'] ?>" required>
                                                <label class="form-check-label fw-medium ms-2 w-100 stretched-link" for="opt<?= $opt['id'] ?>">
                                                    <?= htmlspecialchars($opt['secenek']) ?>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <button type="submit" class="btn btn-primary px-4 py-2 fw-bold shadow-sm">
                                        <i class="fas fa-check-circle me-2"></i>Oyumu Kullan
                                    </button>
                                </form>
                            <?php endif; ?>

                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>