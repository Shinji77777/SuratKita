/* =====================================================
   Logika widget chat.
   Data soal ada di data.js (file terpisah, mudah diubah).
   ===================================================== */
(function () {

  /* Pesan jika pertanyaan tidak ditemukan */
  const PESAN_TIDAK_ADA =
    "Maaf, pertanyaan tersebut belum tersedia dalam materi yang saya sediakan.";

  /* Batas kecocokan (0 sampai 1). Besar = ketat, kecil = longgar. */
  const BATAS_KECOCOKAN = 0.6;

  /* Kata umum yang diabaikan saat mencocokkan */
  const kataAbaikan = [
    "apa", "apakah", "itu", "ini", "yang", "adalah", "dimaksud", "maksud",
    "dengan", "dan", "atau", "di", "ke", "dari", "pada", "untuk", "buat",
    "fungsi", "kegunaan", "guna", "gunanya", "digunakan", "dipakai",
    "pengertian", "definisi", "arti", "jelaskan", "sebutkan", "tolong",
    "mohon", "bisa", "dong", "sih", "kah", "saja", "sebenarnya"
  ];

  /* Kunci penyimpanan sementara (supaya chat tidak hilang
     saat pindah halaman; hilang sendiri kalau tab ditutup) */
  const KUNCI_SIMPAN = "suratKitaChat";
  const MAKS_PESAN = 60;

  /* ===== Ambil elemen ===== */
  const tombol = document.getElementById("skToggle");
  const panel = document.getElementById("skPanel");
  const tombolTutup = document.getElementById("skClose");
  const badan = document.getElementById("skBody");
  const daftar = document.getElementById("skList");
  const log = document.getElementById("skLog");
  const form = document.getElementById("skForm");
  const input = document.getElementById("skInput");

  if (!tombol || !panel || typeof dataSoal === "undefined") return;

  let terbuka = false;
  let riwayat = []; // isi: { dari: "user" | "bot", teks: "...", jam: "09:51" }


  /* =====================================================
     BAGIAN 1: PENCOCOKAN PERTANYAAN
     ===================================================== */

  function bersihkanTeks(teks) {
    return teks
      .toLowerCase()
      .replace(/[^a-z0-9\s]/g, " ")
      .replace(/\s+/g, " ")
      .trim();
  }

  /* "HTML digunakan untuk apa?" -> ["html"] */
  function ambilKataPenting(teks) {
    return bersihkanTeks(teks)
      .split(" ")
      .filter(function (kata) {
        return kata !== "" && !kataAbaikan.includes(kata);
      });
  }

  /* Hasil: objek soal yang cocok, atau null kalau tidak ada */
  function cariJawaban(pertanyaanUser) {
    // Langkah 1: kalau persis sama dengan salah satu soal, pakai soal itu
    const teksUser = bersihkanTeks(pertanyaanUser);
    for (let i = 0; i < dataSoal.length; i++) {
      if (bersihkanTeks(dataSoal[i].pertanyaan) === teksUser) {
        return dataSoal[i];
      }
    }

    // Langkah 2: cari yang paling mirip
    const kataUser = ambilKataPenting(pertanyaanUser);
    if (kataUser.length === 0) return null;

    let soalTerbaik = null;
    let skorTerbaik = 0;
    let cocokTerbanyak = 0;
    let panjangTerbaik = Infinity;

    dataSoal.forEach(function (soal) {
      const kataSoal = ambilKataPenting(
        soal.pertanyaan + " " + (soal.kataKunci || []).join(" ")
      );

      const jumlahCocok = kataUser.filter(function (kata) {
        return kataSoal.includes(kata);
      }).length;

      const skor = jumlahCocok / kataUser.length;

      // Menang kalau skor lebih tinggi. Kalau seri: kata cocok lebih banyak,
      // lalu soal yang lebih "pas" (kata lebih sedikit).
      const lebihBaik =
        skor > skorTerbaik ||
        (skor === skorTerbaik && jumlahCocok > cocokTerbanyak) ||
        (skor === skorTerbaik && jumlahCocok === cocokTerbanyak && kataSoal.length < panjangTerbaik);

      if (lebihBaik) {
        skorTerbaik = skor;
        cocokTerbanyak = jumlahCocok;
        panjangTerbaik = kataSoal.length;
        soalTerbaik = soal;
      }
    });

    return skorTerbaik >= BATAS_KECOCOKAN ? soalTerbaik : null;
  }


  /* =====================================================
     BAGIAN 2: MENAMPILKAN PESAN
     ===================================================== */

  function jamSekarang() {
    return new Date()
      .toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" })
      .replace(".", ":");
  }

  function scrollKeBawah() {
    badan.scrollTop = badan.scrollHeight;
  }

  function buatPesan(item) {
    const kotak = document.createElement("div");
    kotak.className = "sk-msg " + (item.dari === "user" ? "sk-user" : "sk-bot");

    const isi = document.createElement("p");
    isi.textContent = item.teks; // textContent = aman dari kode HTML

    const jam = document.createElement("time");
    jam.textContent = item.jam;

    kotak.appendChild(isi);
    kotak.appendChild(jam);
    return kotak;
  }

  function tambahPesan(dari, teks) {
    const item = { dari: dari, teks: teks, jam: jamSekarang() };
    riwayat.push(item);
    if (riwayat.length > MAKS_PESAN) riwayat.shift();

    log.appendChild(buatPesan(item));
    scrollKeBawah();
    simpan();
  }

  function kirimPertanyaan(teks, soalLangsung) {
    const pertanyaan = teks.trim();
    if (pertanyaan === "") return;

    tambahPesan("user", pertanyaan);

    // Jeda singkat supaya terasa seperti percakapan
    setTimeout(function () {
      // Dari tombol soal: pakai jawaban soal itu langsung.
      // Dari ketikan: cari yang paling cocok.
      const hasil = soalLangsung || cariJawaban(pertanyaan);
      tambahPesan("bot", hasil ? hasil.jawaban : PESAN_TIDAK_ADA);
    }, 300);
  }


  /* =====================================================
     BAGIAN 3: BUKA / TUTUP & PENYIMPANAN SEMENTARA
     ===================================================== */

  function simpan() {
    try {
      sessionStorage.setItem(KUNCI_SIMPAN, JSON.stringify({
        terbuka: terbuka,
        riwayat: riwayat
      }));
    } catch (e) { /* abaikan kalau browser menolak */ }
  }

  function muat() {
    try {
      const data = JSON.parse(sessionStorage.getItem(KUNCI_SIMPAN));
      if (data && Array.isArray(data.riwayat)) {
        riwayat = data.riwayat;
        riwayat.forEach(function (item) {
          log.appendChild(buatPesan(item));
        });
        return !!data.terbuka;
      }
    } catch (e) { /* abaikan */ }
    return false;
  }

  function aturBuka(buka) {
    terbuka = buka;
    panel.hidden = !buka;
    tombol.classList.toggle("sk-open", buka);
    tombol.setAttribute("aria-expanded", buka ? "true" : "false");
    tombol.setAttribute("aria-label", buka ? "Tutup bantuan" : "Buka bantuan");
    document.body.classList.toggle("sk-chat-open", buka);

    if (buka) {
      scrollKeBawah();
      // Di HP jangan langsung fokus, supaya keyboard tidak menutupi layar
      if (window.innerWidth > 576) input.focus();
    }
    simpan();
  }


  /* =====================================================
     BAGIAN 4: PASANG EVENT
     ===================================================== */

  dataSoal.forEach(function (soal) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "sk-soal";
    btn.textContent = soal.pertanyaan;
    btn.addEventListener("click", function () {
      kirimPertanyaan(soal.pertanyaan, soal);
    });
    daftar.appendChild(btn);
  });

  tombol.addEventListener("click", function () { aturBuka(!terbuka); });
  tombolTutup.addEventListener("click", function () { aturBuka(false); tombol.focus(); });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && terbuka) aturBuka(false);
  });

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    kirimPertanyaan(input.value);
    input.value = "";
    input.focus();
  });

  /* Pulihkan chat & status buka/tutup dari halaman sebelumnya */
  if (muat()) {
    aturBuka(true);
  }

})();