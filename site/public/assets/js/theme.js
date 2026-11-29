// Açık/karanlık temayı sayfa çizilmeden ÖNCE ayarlar (yanıp sönme olmasın).
// Ziyaretçi düğmeyle seçtiyse o (tarayıcıda 'a4n_theme'), seçmediyse cihazın ayarı geçerli.
// Bu yalnızca bir görünüm tercihi: çerez değil, sunucuya gitmez.
// Neden ayrı dosya: güvenlik başlığı (CSP) sayfa içine yazılmış <script> kodunu yasaklıyor;
// böylece saldırgan sayfaya kod sızdırsa bile tarayıcı onu çalıştırmaz.
(function () {
    var t = null;
    try { t = localStorage.getItem('a4n_theme'); } catch (e) {}
    if (t !== 'light' && t !== 'dark') {
        t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    document.documentElement.setAttribute('data-bs-theme', t);
})();
