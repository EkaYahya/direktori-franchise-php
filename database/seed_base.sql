-- Base reference data for a fresh install. Contact numbers and tracking IDs are placeholders: set them in Admin > Pengaturan.
SET NAMES utf8mb4;

INSERT  IGNORE INTO `categories` VALUES (1,'Coffee & Minuman','coffee-minuman','☕',1,1,'2026-09-04 08:39:06',NULL,'Franchise Coffee & Minuman {tahun}: Daftar Brand dan Kisaran Modal','Daftar franchise Coffee & Minuman (kedai kopi, boba, dan minuman kekinian): bandingkan modal, estimasi BEP, dan syarat kemitraan tiap brand.',NULL,1,NULL);
INSERT  IGNORE INTO `categories` VALUES (2,'Makanan & Resto','makanan-resto','🍔',2,1,'2026-09-04 08:39:06',NULL,'Franchise Makanan & Resto {tahun}: Daftar Brand dan Kisaran Modal','Daftar franchise Makanan & Resto (ayam goreng, kebab, bakso, dan restoran keluarga): bandingkan modal, estimasi BEP, dan syarat kemitraan tiap brand.',NULL,1,NULL);
INSERT  IGNORE INTO `categories` VALUES (3,'Dessert & Snack','dessert-snack','🍨',3,1,'2026-09-04 08:39:06',NULL,'Franchise Dessert & Snack {tahun}: Daftar Brand dan Kisaran Modal','Daftar franchise Dessert & Snack (es krim dan minuman manis): bandingkan modal, estimasi BEP, dan syarat kemitraan tiap brand.',NULL,1,NULL);
INSERT  IGNORE INTO `categories` VALUES (4,'Retail & Minimarket','retail-minimarket','🛒',4,1,'2026-09-04 08:39:06',NULL,'Franchise Retail & Minimarket {tahun}: Daftar Brand dan Kisaran Modal','Daftar franchise Retail & Minimarket (minimarket): bandingkan modal, estimasi BEP, dan syarat kemitraan tiap brand.',NULL,1,NULL);
INSERT  IGNORE INTO `categories` VALUES (5,'Laundry & Jasa','laundry-jasa','👕',5,1,'2026-09-04 08:39:06',NULL,'Franchise Laundry & Jasa {tahun}: Daftar Brand dan Kisaran Modal','Daftar franchise Laundry & Jasa (laundry kiloan, laundry koin, dan cuci mobil): bandingkan modal, estimasi BEP, dan syarat kemitraan tiap brand.',NULL,1,NULL);
INSERT  IGNORE INTO `categories` VALUES (6,'Kesehatan & Kecantikan','kesehatan-kecantikan','💅',6,1,'2026-09-04 08:39:06',NULL,'Franchise Kesehatan & Kecantikan {tahun}: Daftar Brand dan Kisaran Modal','Daftar franchise Kesehatan & Kecantikan: bandingkan modal, estimasi BEP, dan syarat kemitraan tiap brand.',NULL,1,NULL);

INSERT  IGNORE INTO `steps` VALUES (1,'Pilih Brand Impian','Jelajahi 50+ brand franchise terbaik dan pilih yang paling sesuai dengan minat, lokasi, serta visi bisnis Anda.','🎯',1,0);
INSERT  IGNORE INTO `steps` VALUES (2,'Konsultasi Gratis','Hubungi tim konsultan kami via WhatsApp. Kami siap membantu Anda memahami detail investasi, syarat, dan peluang di wilayah Anda.','💬',2,0);
INSERT  IGNORE INTO `steps` VALUES (3,'Proses Dokumen','Tim kami membantu pengurusan administrasi, legalitas, dan persiapan teknis agar proses berjalan lancar dan cepat.','📋',3,0);
INSERT  IGNORE INTO `steps` VALUES (4,'Grand Opening!','Gerai Anda resmi dibuka dengan dukungan strategi marketing dari kami. Selamat berbisnis!','🎉',4,0);

INSERT  IGNORE INTO `stats` VALUES (1,'Brand Franchise','50+','🏆',1);
INSERT  IGNORE INTO `stats` VALUES (2,'Mitra Bergabung','500+','🤝',2);
INSERT  IGNORE INTO `stats` VALUES (3,'Kota Terjangkau','30+','📍',3);
INSERT  IGNORE INTO `stats` VALUES (4,'Tingkat Kepuasan','98%','⭐',4);


INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('site_name','Seputar Franchise'),
('site_tagline','Platform Franchise Terpercaya Indonesia'),
('site_description','Direktori brand, modal, dan informasi kemitraan franchise.'),
('whatsapp_number','+62 800-0000-0000'),
('meta_description','Direktori brand, modal, dan informasi kemitraan franchise.'),
('logo_path',''),
('gtm_container_id',''),
('google_ads_id',''),
('google_ads_lead_label',''),
('lead_hot_threshold','70'),
('lead_warm_threshold','40');
