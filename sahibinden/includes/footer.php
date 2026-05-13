<?php // includes/footer.php ?>
<footer class="footer">
    <div class="footer-top">
        <div class="container footer-grid">
            <div class="footer-col">
                <div class="footer-logo"><i class="fa fa-bullhorn"></i> <?= SITE_ADI ?></div>
                <p>Türkiye'nin güvenilir ilan platformu. Ücretsiz ilan ver, hızlı sat, kolayca bul.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Kategoriler</h4>
                <ul>
                    <li><a href="kategori.php?slug=vasita"><i class="fa fa-car"></i> Vasıta</a></li>
                    <li><a href="kategori.php?slug=emlak"><i class="fa fa-home"></i> Emlak</a></li>
                    <li><a href="kategori.php?slug=elektronik"><i class="fa fa-mobile-alt"></i> Elektronik</a></li>
                    <li><a href="kategori.php?slug=ev-yasam"><i class="fa fa-couch"></i> Ev & Yaşam</a></li>
                    <li><a href="kategori.php?slug=spor-hobi"><i class="fa fa-futbol"></i> Spor & Hobi</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Kurumsal</h4>
                <ul>
                    <li><a href="#">Hakkımızda</a></li>
                    <li><a href="#">Gizlilik Politikası</a></li>
                    <li><a href="#">Kullanım Koşulları</a></li>
                    <li><a href="#">Çerez Politikası</a></li>
                    <li><a href="#">İletişim</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Yardım</h4>
                <ul>
                    <li><a href="#">Nasıl İlan Veririm?</a></li>
                    <li><a href="#">Güvenli Alışveriş</a></li>
                    <li><a href="#">Sık Sorulan Sorular</a></li>
                    <li><a href="#">Bize Ulaşın</a></li>
                </ul>
                <div class="footer-app">
                    <a href="#" class="app-btn"><i class="fab fa-apple"></i> App Store</a>
                    <a href="#" class="app-btn"><i class="fab fa-google-play"></i> Google Play</a>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= SITE_ADI ?> — Tüm hakları saklıdır.</p>
        </div>
    </div>
</footer>

<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
