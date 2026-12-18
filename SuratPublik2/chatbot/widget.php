<?php
/* =====================================================
   Widget chat bantuan (HTML + CSS ada di file ini).
   Dipanggil di tiap halaman dengan:
       include 'chatbot/widget.php';

   - Sudah login  : tombol membuka jendela chat di halaman itu juga.
   - Belum login  : tombol mengarah ke halaman login (seperti sebelumnya).
   ===================================================== */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$sudahLogin = isset($_SESSION['id']);
?>

<?php if ($sudahLogin): ?>

<button type="button" class="sk-fab" id="skToggle" aria-label="Buka bantuan" aria-expanded="false" aria-controls="skPanel">
  <svg class="sk-ikon-bantuan" viewBox="0 0 64 64" width="38" height="38" fill="none"
    stroke="#1d3fae" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M12 34C12 18 22 10 32 10C42 10 52 18 52 34"/>
    <rect x="8" y="32" width="8" height="16" rx="4" fill="#1d3fae"/>
    <rect x="48" y="32" width="8" height="16" rx="4" fill="#1d3fae"/>
    <path d="M52 48C52 55 44 57 36 57"/>
    <path d="M27 26L21 32L27 38"/>
    <path d="M37 26L43 32L37 38"/>
    <path d="M34 24L30 40"/>
  </svg>
  <svg class="sk-ikon-tutup" viewBox="0 0 24 24" width="26" height="26" fill="none"
    stroke="#1d3fae" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
    <path d="M6 6L18 18M18 6L6 18"/>
  </svg>
  <span class="sk-fab-dot"></span>
</button>

<section class="sk-panel" id="skPanel" role="dialog" aria-label="Bantuan Surat Kita" hidden>

  <header class="sk-head">
    <img class="sk-logo" src="image/logo-kominfo.png" alt="">
    <div class="sk-head-text">
      <!-- Ganti judul di sini kalau mau -->
      <strong>Asisten Kita</strong>
      <span>Surat Kita &middot; DISKOMINFO</span>
    </div>
    <button type="button" class="sk-close" id="skClose" aria-label="Tutup">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
        stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6L18 18M18 6L6 18"/></svg>
    </button>
  </header>

  <div class="sk-body" id="skBody">
    <div class="sk-msg sk-bot">
      <p>Halo! Saya siap membantu menjawab masalah yang sedang anda alami.</p>
    </div>

    <div class="sk-label">Pilih pertanyaan</div>
    <div class="sk-list" id="skList"></div>

    <div id="skLog"></div>
  </div>

  <form class="sk-form" id="skForm" autocomplete="off">
    <input type="text" id="skInput" placeholder="Silakan masukkan pertanyaan Anda..." aria-label="Pertanyaan Anda">
    <button type="submit">Kirim</button>
  </form>

</section>

<script src="chatbot/data.js"></script>
<script src="chatbot/chatbot.js"></script>

<?php else: ?>

<a class="sk-fab" href="../SuratAdmin/login.php?kembali=<?php echo rawurlencode($_SERVER['REQUEST_URI']); ?>" aria-label="Login untuk membuka bantuan">
  <svg viewBox="0 0 64 64" width="38" height="38" fill="none"
    stroke="#1d3fae" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M12 34C12 18 22 10 32 10C42 10 52 18 52 34"/>
    <rect x="8" y="32" width="8" height="16" rx="4" fill="#1d3fae"/>
    <rect x="48" y="32" width="8" height="16" rx="4" fill="#1d3fae"/>
    <path d="M52 48C52 55 44 57 36 57"/>
    <path d="M27 26L21 32L27 38"/>
    <path d="M37 26L43 32L37 38"/>
    <path d="M34 24L30 40"/>
  </svg>
  <span class="sk-fab-dot"></span>
</a>

<?php endif; ?>