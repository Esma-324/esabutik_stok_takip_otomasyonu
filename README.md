# Esa Butik — Stok Takip ve Satış Otomasyonu

Kadın giyim butiği için geliştirilmiş web tabanlı **stok takip**, **satış**, **müşteri yönetimi** ve **raporlama** sistemi. PHP ve Microsoft SQL Server ile çalışır.

## Özellikler

### Mağaza (müşteri tarafı)
- İndirimli ürün vitrini ve ürün detay sayfaları
- Sepet, ödeme akışı ve fatura görüntüleme
- Müşteri kaydı ve girişi

### Yönetim paneli (Yönetici / Kasiyer / Depo)
- Günlük ve aylık satış özeti, kritik stok uyarıları
- Ürün ekleme, düzenleme, stok güncelleme
- Satış geçmişi, iade işlemleri, kampanya yönetimi
- Tedarikçi ve tedarikçi ürünleri
- Stok hareketleri ve stok uyarıları
- Müşteri listesi, müşteri satışları
- Detaylı raporlar ve Excel dışa aktarma
- Kullanıcı ekleme (rol bazlı yetkilendirme)

### Roller
| Rol | Açıklama |
|-----|----------|
| **Yönetici** | Tüm yönetim modüllerine erişim |
| **Kasiyer** | Satış ve kasa işlemleri |
| **Depo** | Stok ve depo işlemleri |
| **Müşteri** | Vitrin, sepet ve online alışveriş |

## Teknolojiler

- **PHP** 7.4+ (oturum tabanlı kimlik doğrulama)
- **Microsoft SQL Server** (`sqlsrv` eklentisi)
- **HTML / CSS** (özel arayüz: `assets/style.css`)
- **XAMPP** veya benzeri Apache ortamı (PHP için; veritabanı SQL Server’dır)

## Gereksinimler

1. [XAMPP](https://www.apachefriends.org/) veya Apache + PHP
2. [Microsoft SQL Server](https://www.microsoft.com/sql-server) (Express yeterlidir)
3. PHP **sqlsrv** ve **pdo_sqlsrv** eklentileri etkin olmalıdır

## Kurulum

### 1. Projeyi klonlayın

```bash
git clone https://github.com/Esma-324/esabutik_stok_takip_otomasyonu.git
cd esabutik_stok_takip_otomasyonu
```

Projeyi doğrudan `htdocs` altına koyacaksanız klasör adı örneğin `butik_stok_sistemi` olabilir.

### 2. Veritabanını oluşturun

SQL Server Management Studio veya `sqlcmd` ile `database.sql` dosyasını çalıştırın:

```sql
-- database.sql içeriği: ButikDB veritabanı, tablolar ve örnek veriler
```

### 3. Veritabanı bağlantı ayarları

```bash
copy includes\config.example.php includes\config.php
```

`includes/config.php` dosyasında sunucu adı, veritabanı adı ve kullanıcı bilgilerinizi güncelleyin:

```php
define('DB_SERVER', 'localhost\\SQLEXPRESS');
define('DB_NAME', 'ButikDB');
define('DB_USER', 'sa');
define('DB_PASS', 'sizin_sifreniz');
```

### 4. Uygulamayı çalıştırın

Tarayıcıda açın:

```
http://localhost/butik_stok_sistemi/
```

(Klasör adınıza göre URL’yi değiştirin.)

### 5. Varsayılan yönetici girişi

| Kullanıcı | Şifre | Rol |
|-----------|-------|-----|
| `admin` | `123` | Yönetici |

> Üretim ortamında mutlaka şifreyi değiştirin ve güçlü parola kullanın.

## Proje yapısı

```
├── assets/              # CSS stilleri
├── includes/            # config, db, auth
├── partials/            # header, navbar, footer
├── database.sql         # Veritabanı şeması ve örnek veriler
├── index.php            # Müşteri vitrini
├── login.php            # Giriş
├── dashboard.php        # Yönetim paneli
├── products.php         # Ürün yönetimi
├── cart.php             # Sepet
├── reports.php          # Raporlar
└── ...
```

## Ekranlar (özet)

- **index.php** — Kampanyalı ürün listesi
- **dashboard.php** — Özet istatistikler
- **sales_history.php** / **sale_detail.php** — Satış kayıtları
- **stock_movements.php** / **stock_alerts.php** — Stok takibi
- **campaigns.php** — Kampanya tanımları
- **export_excel.php** — Excel rapor

## Geliştirici

**Esma** — [GitHub @Esma-324](https://github.com/Esma-324)

## Lisans

Bu proje eğitim ve butik işletme otomasyonu amacıyla geliştirilmiştir. Kullanım ve dağıtım için depo sahibi ile iletişime geçin.
