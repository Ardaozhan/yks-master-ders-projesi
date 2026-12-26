-- Add missing branch choices without renumbering or reactivating existing entries.
CREATE TEMPORARY TABLE catalog_additions (
 exam_type VARCHAR(3), subject_name VARCHAR(100), subject_order INT, topic_name VARCHAR(150), topic_order INT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
INSERT INTO catalog_additions VALUES
 ('AYT','Geometri',8,'Analitik Geometri',1),
 ('AYT','Geometri',8,'Çemberin Analitik İncelenmesi',2),
 ('AYT','Geometri',8,'Dönüşüm Geometrisi',3),
 ('AYT','Geometri',8,'Çember ve Daire',4),
 ('AYT','Geometri',8,'Katı Cisimler',5),
 ('AYT','Tarih-2',9,'Türklerin İslamiyet’i Kabulü',1),
 ('AYT','Tarih-2',9,'Osmanlı Devleti',2),
 ('AYT','Tarih-2',9,'Millî Mücadele',3),
 ('AYT','Tarih-2',9,'Atatürk İlke ve İnkılapları',4),
 ('AYT','Tarih-2',9,'İki Savaş Arasındaki Dönem',5),
 ('AYT','Tarih-2',9,'İkinci Dünya Savaşı',6),
 ('AYT','Coğrafya-2',10,'Ekosistemler',1),
 ('AYT','Coğrafya-2',10,'Nüfus Politikaları',2),
 ('AYT','Coğrafya-2',10,'Türkiye’de Ekonomik Faaliyetler',3),
 ('AYT','Coğrafya-2',10,'Bölgeler ve Ülkeler',4),
 ('AYT','Coğrafya-2',10,'Küresel Çevre Sorunları',5),
 ('AYT','Felsefe Grubu',11,'Felsefe',1),
 ('AYT','Felsefe Grubu',11,'Psikoloji',2),
 ('AYT','Felsefe Grubu',11,'Sosyoloji',3),
 ('AYT','Felsefe Grubu',11,'Mantık',4),
 ('AYT','Din Kültürü',12,'Bilgi ve İnanç',1),
 ('AYT','Din Kültürü',12,'İslam ve İbadet',2),
 ('AYT','Din Kültürü',12,'Ahlak ve Değerler',3),
 ('AYT','Din Kültürü',12,'Din ve Hayat',4),
 ('AYT','Din Kültürü',12,'İslam ve Bilim',5);
START TRANSACTION;
INSERT INTO subjects (exam_type,name,sort_order)
 SELECT DISTINCT a.exam_type,a.subject_name,a.subject_order FROM catalog_additions a
 WHERE NOT EXISTS (SELECT 1 FROM subjects s WHERE s.exam_type=a.exam_type AND s.name=a.subject_name)
 ORDER BY a.subject_order;
INSERT INTO topics (subject_id,name,sort_order)
 SELECT s.id,a.topic_name,a.topic_order FROM catalog_additions a
 JOIN subjects s ON s.exam_type=a.exam_type AND s.name=a.subject_name AND s.is_active=1
 WHERE NOT EXISTS (SELECT 1 FROM topics t WHERE t.subject_id=s.id AND t.name=a.topic_name)
 ORDER BY a.subject_order,a.topic_order;
COMMIT;
DROP TEMPORARY TABLE catalog_additions;
