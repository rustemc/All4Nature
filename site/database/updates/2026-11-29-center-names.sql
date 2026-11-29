-- Merkez adlarının tr, bg, ro, ka çevirilerini ekler (formlarda ve listelerde kendi dilinde görünsün).
-- Çeviriler Claude'a aittir ("Claude çevirisi"); ortakların ana dili konuşanları docs/ceviri-kontrol.md ile kontrol eder.
-- INSERT IGNORE: panelden girilmiş bir ad varsa ONA DOKUNMAZ; dosyayı iki kez çalıştırmak zararsızdır.
-- Veritabanını bu tarihten ÖNCE kurduysan BİR KEZ çalıştır. (Yeni kurulumda seed.sql bunu zaten içerir.)

SET NAMES utf8mb4;

INSERT IGNORE INTO center_translations (center_id, lang, name) VALUES
 (1, 'tr', 'Yıldız Dağı Doğa Eğitim Merkezi, Dereköy, Kırklareli'),
 (1, 'bg', 'Център за природно образование „Йълдъз Даг“, Дереки, Къркларели'),
 (1, 'ro', 'Centrul de educație în natură Muntele Yıldız, Derekoy, Kırklareli'),
 (1, 'ka', 'იილდიზის მთის ბუნების საგანმანათლებლო ცენტრი, დერეკიოი, ქირკლარელი'),
 (2, 'tr', 'Malko Tarnovo Doğa Eğitim Merkezi'),
 (2, 'bg', 'Център за природно образование Малко Търново'),
 (2, 'ro', 'Centrul de educație în natură Malko Târnovo'),
 (2, 'ka', 'მალკო ტარნოვოს ბუნების საგანმანათლებლო ცენტრი'),
 (3, 'tr', 'Mtirala Milli Parkı Ziyaretçi Merkezi'),
 (3, 'bg', 'Посетителски център на национален парк Мтирала'),
 (3, 'ro', 'Centrul de vizitare al Parcului Național Mtirala'),
 (3, 'ka', 'მტირალას ეროვნული პარკის სავიზიტო ცენტრი'),
 (4, 'tr', 'Aşağı Prut Biyosfer Rezervi Ziyaretçi Merkezi'),
 (4, 'bg', 'Посетителски център на биосферен резерват Долен Прут'),
 (4, 'ro', 'Centrul de vizitare al Rezervației Biosferei Prutul de Jos'),
 (4, 'ka', 'ქვემო პრუთის ბიოსფერული ნაკრძალის სავიზიტო ცენტრი'),
 (5, 'tr', 'Sulina Ziyaretçi Merkezi, Tuna Deltası Biyosfer Rezervi'),
 (5, 'bg', 'Посетителски център Сулина, биосферен резерват Дунавска делта'),
 (5, 'ro', 'Centrul de vizitare Sulina, Rezervația Biosferei Delta Dunării'),
 (5, 'ka', 'სულინას სავიზიტო ცენტრი, დუნაის დელტის ბიოსფერული ნაკრძალი');
