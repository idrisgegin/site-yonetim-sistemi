<?php
session_start();
require_once '../includes/config.php';

// Güvenlik: Kurulum aşamasında geçici olarak kapalı
// if(!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'yonetici') {
//     die("Yetkisiz erişim!");
// }

try {
    // 1. TABLOLARI OLUŞTUR (Eğer yoklarsa)
    $db->exec("CREATE TABLE IF NOT EXISTS Users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tc_kimlik VARCHAR(11) UNIQUE NOT NULL,
        ad_soyad VARCHAR(100) NOT NULL,
        telefon VARCHAR(20),
        sifre VARCHAR(255) NOT NULL,
        rol ENUM('yonetici', 'sakin') DEFAULT 'sakin',
        olusturulma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $db->exec("CREATE TABLE IF NOT EXISTS Flats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        blok_adi VARCHAR(10) NOT NULL,
        daire_no INT NOT NULL,
        kullanici_id INT DEFAULT NULL,
        durum ENUM('bos', 'dolu') DEFAULT 'bos',
        FOREIGN KEY (kullanici_id) REFERENCES Users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $db->exec("CREATE TABLE IF NOT EXISTS Transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        daire_id INT NOT NULL,
        islem_tipi ENUM('borc', 'odeme') NOT NULL,
        tutar DECIMAL(10,2) NOT NULL,
        aciklama TEXT,
        tarih TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (daire_id) REFERENCES Flats(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $db->exec("CREATE TABLE IF NOT EXISTS Tickets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        daire_id INT NOT NULL,
        konu VARCHAR(255) NOT NULL,
        mesaj TEXT NOT NULL,
        durum ENUM('acik', 'yanitlandi', 'cozuldu') DEFAULT 'acik',
        tarih TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (daire_id) REFERENCES Flats(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $db->exec("CREATE TABLE IF NOT EXISTS Announcements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        baslik VARCHAR(255) NOT NULL,
        icerik TEXT NOT NULL,
        tarih TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // 2. VARSAYILAN YÖNETİCİ HESABI OLUŞTUR
    $stmt_admin = $db->query("SELECT COUNT(*) FROM Users WHERE rol = 'yonetici'");
    if ($stmt_admin->fetchColumn() == 0) {
        $db->exec("INSERT INTO Users (tc_kimlik, ad_soyad, telefon, sifre, rol) VALUES ('11111111111', 'Sistem Yöneticisi', '05550000000', '123456', 'yonetici')");
    }

    // 3. DAİRELERİ OLUŞTURMA (A, B: 40; C, D, E: 44)
    $bloklar = [
        'A' => 40,
        'B' => 40,
        'C' => 44,
        'D' => 44,
        'E' => 44
    ];
    
    $toplam_eklenen = 0;
    
    // Tablo boşsa daireleri ekle (mükerrer kaydı önlemek için kontrol)
    $stmt_flat_check = $db->query("SELECT COUNT(*) FROM Flats");
    if ($stmt_flat_check->fetchColumn() == 0) {
        foreach($bloklar as $blok_adi => $daire_sayisi) {
            for($i = 1; $i <= $daire_sayisi; $i++) {
                $stmt = $db->prepare("INSERT INTO Flats (blok_adi, daire_no) VALUES (?, ?)");
                $stmt->execute([$blok_adi, $i]);
                $toplam_eklenen++;
            }
        }
    } else {
        $toplam_eklenen = "Zaten Eklenmiş";
    }

    echo "<div style='font-family:sans-serif; text-align:center; margin-top:50px;'>";
    echo "<h2 style='color:green;'>Sistem Başarıyla Kuruldu!</h2>";
    echo "<p>Tüm veritabanı tabloları oluşturuldu.</p>";
    echo "<p>Sisteme <strong>$toplam_eklenen</strong> adet daire eklendi.</p>";
    echo "<hr style='max-width: 400px; margin: 20px auto;'>";
    echo "<p><strong>Yönetici TC:</strong> 11111111111<br><strong>Şifre:</strong> 123456</p>";
    echo "<a href='../sakin/login.php' style='padding:10px 20px; background:#0d6efd; color:#fff; text-decoration:none; border-radius:5px; display:inline-block; margin-top:15px;'>Giriş Sayfasına Git</a>";
    echo "</div>";

} catch(PDOException $e) {
    echo "<h2 style='color:red; text-align:center;'>Hata Oluştu!</h2>";
    echo "<div style='background:#fee; padding:20px; border:1px solid #fcc; max-width:800px; margin:0 auto; font-family:monospace;'>" . $e->getMessage() . "</div>";
}
?>