<?php 
require_once 'includes/config.php'; 

// Veritabanından son 3 duyuruyu çekiyoruz
$stmt_duyurular = $db->query("SELECT * FROM Announcements ORDER BY tarih DESC LIMIT 3");
$guncel_duyurular = $stmt_duyurular->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akıllı Site Yönetim Portalı</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome İkonları -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8fafc; color: #334155; }
        
        /* Navbar */
        .navbar-custom { background-color: #0f172a !important; padding: 15px 0; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .navbar-brand { font-weight: 700; font-size: 1.4rem; color: #ffffff !important; }
        .nav-link { color: #cbd5e1 !important; font-weight: 500; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1px; transition: color 0.3s; }
        .nav-link:hover { color: #60a5fa !important; }
        
        /* Tek ve Şık Giriş Butonu */
        .btn-portal-giris { 
            background: linear-gradient(135deg, #3b82f6, #2563eb); 
            color: #fff; 
            padding: 10px 24px; 
            border-radius: 8px; 
            font-weight: 600; 
            border: none; 
            transition: all 0.3s; 
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
        }
        .btn-portal-giris:hover { 
            background: linear-gradient(135deg, #2563eb, #1d4ed8); 
            color: #fff; 
            transform: translateY(-2px); 
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6);
        }
        
        /* Karşılama Alanı (Hero) */
        .hero-section {
            background-color: #0f172a; 
            background-image: linear-gradient(to right, rgba(15, 23, 42, 0.95), rgba(15, 23, 42, 0.7)), url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?q=80&w=2070&auto=format&fit=crop');
            background-size: cover; background-position: center; 
            padding: 200px 0 160px;
            color: #ffffff;
        }
        .hero-title { font-size: 3.5rem; font-weight: 800; line-height: 1.2; margin-bottom: 20px; }
        .hero-subtitle { font-size: 1.1rem; font-weight: 300; color: #e2e8f0; max-width: 600px; line-height: 1.6; }

        .btn-outline-custom { background-color: transparent; color: #fff; border: 2px solid #cbd5e1; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: all 0.3s; font-size: 1rem;}
        .btn-outline-custom:hover { background-color: #ffffff; color: #0f172a; border-color: #ffffff; }

        /* İstatistikler ve Kartlar */
        .stats-wrapper { margin-top: -60px; position: relative; z-index: 10; }
        .stat-card { background: #ffffff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); padding: 35px 25px; border: 1px solid #f1f5f9; text-align: center; transition: transform 0.3s ease; }
        .stat-card:hover { transform: translateY(-10px); }
        .stat-icon-box { width: 70px; height: 70px; background: #eff6ff; color: #3b82f6; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 15px; }
        
        .news-card { border: none; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: all 0.3s; background: #fff; }
        .news-card:hover { box-shadow: 0 15px 30px rgba(0,0,0,0.1); transform: translateY(-5px); }
        .news-date { background: #eff6ff; color: #3b82f6; padding: 5px 15px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-block; }
        
        /* Footer */
        .footer { background-color: #0f172a; color: #94a3b8; padding: 60px 0 25px; border-top: 5px solid #3b82f6; }
        .footer-title { color: #ffffff; font-weight: 700; margin-bottom: 20px; font-size: 1.1rem; }
        .footer a { color: #94a3b8; transition: color 0.3s; text-decoration: none; }
        .footer a:hover { color: #3b82f6; }
    </style>
</head>
<body>

    <!-- Sabit Üst Menü -->
    <nav class="navbar navbar-expand-xl navbar-custom fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="index.php">
                <i class="fas fa-layer-group text-primary me-2"></i>SİTE YÖNETİMİ
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="fas fa-bars text-white fs-4"></i>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto ms-4">
                    <li class="nav-item"><a class="nav-link px-3" href="#hakkimizda">Kurumsal</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#duyurular">Duyurular</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#iletisim">İletişim</a></li>
                </ul>
                <!-- Sağ Taraf: Tek ve Şık Portal Girişi Butonu -->
                <div class="d-flex mt-3 mt-xl-0">
                    <a class="btn btn-portal-giris d-flex align-items-center" href="sakin/login.php">
                        <i class="fas fa-sign-in-alt me-2"></i>Sisteme Giriş
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Karşılama Alanı -->
    <section class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 text-center text-lg-start">
                    <span class="badge bg-primary bg-opacity-25 text-info px-3 py-2 rounded-pill mb-4 border border-primary fw-semibold tracking-wider">
                        <i class="fas fa-star me-1 text-warning"></i> Yeni Nesil Yaşam Alanı
                    </span>
                    <h1 class="hero-title">Akıllı Sitenize<br><span class="text-primary">Hoş Geldiniz.</span></h1>
                    <p class="hero-subtitle mb-4">212 dairelik büyük ailemiz için; şeffaf finans yönetimi, anlık duyurular ve dijital destek sistemi artık tek bir ekranda.</p>
                    
                    <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3 mt-3">
                        <a href="#duyurular" class="btn-outline-custom text-decoration-none d-inline-flex align-items-center">
                            <i class="fas fa-bullhorn me-2"></i> Güncel Duyurulara Göz At
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- İstatistik Kartları -->
    <section class="container stats-wrapper" id="hakkimizda">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="stat-card h-100">
                    <div class="stat-icon-box"><i class="fas fa-city"></i></div>
                    <h4 class="fw-bold text-dark mb-2">5 Blok</h4>
                    <p class="text-muted mb-0 small">A, B, C, D ve E bloklarından oluşan güvenli yerleşim planı.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="stat-card h-100">
                    <div class="stat-icon-box"><i class="fas fa-door-open"></i></div>
                    <h4 class="fw-bold text-dark mb-2">212 Daire</h4>
                    <p class="text-muted mb-0 small">Toplam 212 bağımsız bölümlük büyük, güçlü ve huzurlu bir aile.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="stat-card h-100">
                    <div class="stat-icon-box"><i class="fas fa-mobile-screen-button"></i></div>
                    <h4 class="fw-bold text-dark mb-2">%100 Dijital</h4>
                    <p class="text-muted mb-0 small">Aidat takibi, arıza bildirimi ve resmi evraklar anında cebinizde.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- DİNAMİK Duyurular Alanı -->
    <section class="py-5 mt-3" id="duyurular">
        <div class="container py-4">
            <div class="text-center mb-5">
                <span class="text-primary fw-bold text-uppercase" style="letter-spacing: 2px; font-size: 0.85rem;">Haberler & Bilgilendirmeler</span>
                <h2 class="fw-bold text-dark mt-2">Güncel Duyurular</h2>
            </div>
            
            <div class="row justify-content-center">
                <?php if(count($guncel_duyurular) == 0): ?>
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-info-circle fa-3x text-muted opacity-50 mb-3"></i>
                        <h5 class="text-muted">Şu an için aktif bir duyuru bulunmamaktadır.</h5>
                    </div>
                <?php else: ?>
                    <?php foreach($guncel_duyurular as $duyuru): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="news-card h-100">
                                <div class="card-body p-4 p-lg-4">
                                    <span class="news-date mb-3">
                                        <i class="far fa-calendar-alt me-1"></i> <?= date('d.m.Y', strtotime($duyuru['tarih'])) ?>
                                    </span>
                                    <h5 class="fw-bold text-dark mb-3"><?= htmlspecialchars($duyuru['baslik']) ?></h5>
                                    <p class="text-muted small mb-0" style="display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden;">
                                        <?= nl2br(htmlspecialchars($duyuru['icerik'])) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer" id="iletisim">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h5 class="footer-title"><i class="fas fa-layer-group text-primary me-2"></i>SİTE YÖNETİMİ</h5>
                    <p class="pe-lg-4 small">Daha güvenli, şeffaf ve huzurlu bir yaşam alanı için 7/24 çalışıyoruz. Dijital portalımız ile yönetim süreçleri artık çok daha erişilebilir.</p>
                </div>
                <div class="col-lg-4 mb-4 mb-lg-0 ps-lg-5">
                    <h5 class="footer-title">Hızlı Bağlantılar</h5>
                    <ul class="list-unstyled small">
                        <!-- Footer'daki link de tekli hale getirildi -->
                        <li class="mb-2"><a href="sakin/login.php"><i class="fas fa-chevron-right me-2 text-primary"></i>Portal Girişi</a></li>
                        <li class="mb-2"><a href="#duyurular"><i class="fas fa-chevron-right me-2 text-primary"></i>Son Duyurular</a></li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h5 class="footer-title">İletişim Bilgileri</h5>
                    <ul class="list-unstyled small">
                        <li class="mb-2 d-flex"><i class="fas fa-map-marker-alt text-primary mt-1 me-3 fs-6"></i> <span>Özalper Mahallesi, Site Bulvarı No:1<br>Yeşilyurt / Malatya</span></li>
                        <li class="mb-2 d-flex align-items-center"><i class="fas fa-phone-alt text-primary me-3 fs-6"></i> 0 (555) 000 00 00</li>
                        <li class="mb-2 d-flex align-items-center"><i class="fas fa-envelope text-primary me-3 fs-6"></i> yonetim@sitesiadi.com</li>
                    </ul>
                </div>
            </div>
            <div class="border-top border-secondary mt-4 pt-3 text-center small" style="opacity: 0.6;">
                &copy; <?= date('Y') ?> Akıllı Site Yönetim Portalı. Tüm Hakları Saklıdır.
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>