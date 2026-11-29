<?php
// Panel sayfalarının alt kısmı: açık kalan etiketleri kapatır, Bootstrap JS'i yükler.
?>
    </main>
</div>
<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<?php // JSON_HEX_*: metnin içinde </script> gibi bir şey olsa bile bu etiketin dışına taşamaz ?>
<script type="application/json" id="live-check-config"><?= json_encode(live_check_config(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/admin.js')) ?>"></script>
</body>
</html>
