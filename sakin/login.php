<?php
session_start();
require_once '../includes/config.php';

// Eğer kullanıcı zaten giriş yapmışsa, paneline yönlendir
if(isset($_SESSION['user_id'])) {
    if($_SESSION['rol'] == 'yonetici') {
        header("Location: ../admin/index.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

$hata = "";

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tc_kimlik = trim($_POST['tc_kimlik']);
    $sifre = trim($_POST['sifre']);

    if(empty($tc_kimlik) || empty($sifre)) {
        $hata = "Lütfen tüm alanları doldurun.";
    } else {
        // Kullanıcıyı TC Kimlik ile veritabanında ara (ilk_giris sütununu da çekiyoruz)
        $stmt = $db->prepare("SELECT id, ad_soyad, rol, sifre, ilk_giris FROM Users WHERE tc_kimlik = :tc");
        $stmt->execute(['tc' => $tc_kimlik]);
        $kullanici = $stmt->fetch();

        // Şifre eşleşiyorsa
        if($kullanici && $sifre === $kullanici['sifre']) {
            $_SESSION['user_id'] = $kullanici['id'];
            $_SESSION['ad_soyad'] = $kullanici['ad_soyad'];
            $_SESSION['rol'] = $kullanici['rol'];

            if($kullanici['rol'] == 'yonetici') {
                header("Location: ../admin/index.php");
            } else {
                // Eğer sakin ilk girişini yapıyorsa, doğrudan şifre değiştirme ekranına zorla!
                if($kullanici['ilk_giris'] == 1) {
                    header("Location: ayarlar.php?zorunlu=1");
                } else {
                    header("Location: index.php");
                }
            }
            exit;
        } else {
            $hata = "TC Kimlik No veya şifre hatalı.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sisteme Giriş - Site Yönetim Portalı</title>
    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body, html { 
            height: 100%; 
            margin: 0; 
            font-family: 'Poppins', sans-serif; 
            background-color: #ffffff; 
            overflow-x: hidden;
        }
        
        .vh-100-custom {
            min-height: 100vh;
        }

        /* SOL TARAF: Tam Ekran Görsel */
        .login-image-side {
            background: linear-gradient(to bottom right, rgba(15, 23, 42, 0.9), rgba(37, 99, 235, 0.6)), url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            color: #ffffff;
            padding: 4rem 5rem;
        }

        /* SAĞ TARAF: Form Alanı */
        .login-form-side {
            background-color: #ffffff;
        }
        .form-wrapper {
            width: 100%;
            max-width: 480px;
        }

        /* Form Elemanları */
        .form-control {
            padding: 14px 16px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-size: 0.95rem;
            color: #334155;
            background-color: #f8fafc;
            border-left: none;
            transition: all 0.2s ease;
        }
        .input-group-text {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-right: none;
            color: #94a3b8;
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
            padding-left: 18px;
        }
        .input-group:focus-within .input-group-text, 
        .input-group:focus-within .form-control {
            border-color: #3b82f6;
            background-color: #ffffff;
            box-shadow: none;
        }
        .input-group:focus-within .input-group-text i {
            color: #3b82f6;
        }
        
        /* Buton ve Linkler */
        .btn-login { 
            background: linear-gradient(135deg, #3b82f6, #2563eb); 
            border: none; 
            padding: 16px; 
            font-weight: 600; 
            border-radius: 8px; 
            transition: all 0.3s ease; 
            color: #fff;
            letter-spacing: 0.5px;
            font-size: 1.05rem;
        }
        .btn-login:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3); 
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
        }
        .back-to-home {
            color: #64748b;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            transition: color 0.3s;
        }
        .back-to-home:hover {
            color: #3b82f6;
        }
    </style>
</head>
<body>

<div class="container-fluid p-0">
    <div class="row g-0 vh-100-custom">
        
        <!-- SOL TARAF: Görsel (Sadece büyük ekranlarda görünür: d-none d-lg-flex) -->
        <div class="col-lg-6 d-none d-lg-flex login-image-side flex-column justify-content-between">
            <div>
                <a href="../index.php" class="text-white text-decoration-none d-inline-flex align-items-center mb-5 opacity-75 hover-opacity-100 transition">
                    <i class="fas fa-arrow-left me-2"></i> Ana Sayfaya Dön
                </a>
                <br>
                <span class="badge bg-white text-primary bg-opacity-25 px-3 py-2 rounded-pill mb-4 border border-light border-opacity-25 fw-semibold tracking-wider">
                    <i class="fas fa-shield-alt me-1"></i> Güvenli Kurumsal Portal
                </span>
                <h1 class="fw-bold mb-4 display-5">Akıllı Sitenize<br>Hoş Geldiniz.</h1>
                <p class="text-light opacity-75 fs-5 pe-5" style="max-width: 500px; line-height: 1.6;">
                    Şeffaf finans yönetimi, anlık duyurular ve dijital destek sistemi ile yönetim süreçleri artık cebinizde.
                </p>
            </div>
            
            <div class="d-flex align-items-center pb-3">
                <i class="fas fa-layer-group fa-2x me-3 opacity-75"></i>
                <div class="opacity-75">
                    <strong>Site Yönetim Sistemi v2.0</strong><br>
                    <span class="small">&copy; <?= date('Y') ?> Tüm Hakları Saklıdır</span>
                </div>
            </div>
        </div>
        
        <!-- SAĞ TARAF: Form (Mobilde %100 genişlik alır) -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center login-form-side px-4 py-5">
            <div class="form-wrapper">
                
                <!-- Mobilde üstte görünecek logo ve geri dön butonu -->
                <div class="d-lg-none text-center mb-5">
                    <a href="../index.php" class="text-muted text-decoration-none d-inline-block mb-4 small fw-semibold">
                        <i class="fas fa-arrow-left me-1"></i> Ana Sayfaya Dön
                    </a>
                    <br>
                    <i class="fas fa-layer-group fa-3x text-primary mb-3"></i>
                    <h3 class="fw-bold text-dark mb-1">Hesabınıza Giriş Yapın</h3>
                    <p class="text-muted small">Lütfen TC Kimlik numaranız ve şifrenizle devam edin.</p>
                </div>

                <!-- Masaüstünde görünecek başlık -->
                <div class="d-none d-lg-block mb-5">
                    <h2 class="fw-bold text-dark mb-2">Giriş Yap</h2>
                    <p class="text-muted">Kullanıcı paneline erişmek için bilgilerinizi giriniz.</p>
                </div>
                
                <?php if(!empty($hata)): ?>
                    <div class="alert alert-danger d-flex align-items-center py-3 mb-4 border-0 shadow-sm rounded-3">
                        <i class="fas fa-exclamation-triangle me-3 fs-4 text-danger"></i>
                        <div class="fw-medium"><?= $hata ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-dark small">TC Kimlik Numarası</label>
                        <div class="input-group shadow-sm">
                            <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                            <input type="text" name="tc_kimlik" class="form-control" maxlength="11" placeholder="11 Haneli TC Kimlik No" required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold text-dark small mb-0">Şifre</label>
                            <a href="#" class="text-decoration-none small text-primary fw-medium" onclick="alert('Lütfen geçici şifreniz için site yönetimi ile iletişime geçin.'); return false;">Şifremi Unuttum?</a>
                        </div>
                        <div class="input-group shadow-sm">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="sifre" class="form-control" placeholder="Hesap şifreniz" required>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-login w-100 mb-4 shadow-sm">
                        Sisteme Giriş Yap <i class="fas fa-sign-in-alt ms-2"></i>
                    </button>
                    
                    <!-- Ortak Bilgilendirme Alanı -->
                    <div class="text-center mt-4 pt-4 border-top">
                        <p class="text-muted small mb-0">
                            Sisteme ilk kez giriş yapıyorsanız,<br> yöneticinizin size verdiği <strong>geçici şifreyi</strong> kullanınız.
                        </p>
                    </div>
                </form>

            </div>
        </div>
        
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>