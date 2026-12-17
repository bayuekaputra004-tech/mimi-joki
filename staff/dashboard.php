<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/view.php';

require_role(['admin', 'super_admin']);
render_page_start('Area tim');
?>
<section class="content-card" style="max-width:720px;margin:0 auto;">
  <div class="eyebrow">AREA TIM</div>
  <h1>Halo, <?= h(current_user()['full_name']) ?>.</h1>
  <p class="staff-note">Akunmu berhasil masuk dengan peran <?= h(current_user()['role']) ?>. Fitur pengelolaan pesanan dan administrasi tim berada di paket pengembangan berikutnya.</p>
  <a class="secondary-link" href="<?= h(app_url('')) ?>">Kembali ke beranda</a>
</section>
<?php render_page_end(); ?>
