// ===== Theme / Sidebar / Layout settings =====
(function () {
    const root = document.documentElement;
    const app = document.getElementById('app');
    const themeIcon = document.getElementById('themeIcon');
    const themeToggle = document.getElementById('themeToggle');
    const settingsTrigger = document.getElementById('settingsTrigger');
    const settingsPanel = document.getElementById('settingsPanel');
    const resetTheme = document.getElementById('resetTheme');
    const optCards = document.querySelectorAll('.opt-card');

    const KEYS = { theme: 'pref_theme', sidebar: 'pref_sidebar', layout: 'pref_layout' };
    const DEFAULTS = { theme: 'system', sidebar: 'sidebar', layout: 'default' };

    function systemPrefersDark() {
        return window.matchMedia('(prefers-color-scheme: dark)').matches;
    }

    function effectiveTheme(pref) {
        return pref === 'system' ? (systemPrefersDark() ? 'dark' : 'light') : pref;
    }

    function markActive(group, value) {
        document.querySelectorAll(`.opt-card[data-group="${group}"]`).forEach(card => {
            card.classList.toggle('active', card.dataset.value === value);
        });
    }

    function applyTheme(pref) {
        const eff = effectiveTheme(pref);
        root.setAttribute('data-theme', eff);
        if (themeIcon) themeIcon.className = eff === 'dark' ? 'bi bi-moon-stars-fill' : 'bi bi-sun-fill';
        markActive('theme', pref);
    }

    function applySidebar(pref) {
        if (!app) return;
        app.classList.remove('sidebar-inset', 'sidebar-floating');
        if (pref === 'inset') app.classList.add('sidebar-inset');
        if (pref === 'floating') app.classList.add('sidebar-floating');
        markActive('sidebar', pref);
    }

    function applyLayout(pref) {
        if (!app) return;
        app.classList.remove('layout-compact', 'layout-full');
        if (pref === 'compact') app.classList.add('layout-compact');
        if (pref === 'full') app.classList.add('layout-full');
        markActive('layout', pref);
    }

    function setPref(group, value) {
        localStorage.setItem(KEYS[group], value);
        if (group === 'theme') applyTheme(value);
        if (group === 'sidebar') applySidebar(value);
        if (group === 'layout') applyLayout(value);
    }

    // Init dari localStorage
    applyTheme(localStorage.getItem(KEYS.theme) || DEFAULTS.theme);
    applySidebar(localStorage.getItem(KEYS.sidebar) || DEFAULTS.sidebar);
    applyLayout(localStorage.getItem(KEYS.layout) || DEFAULTS.layout);

    // Klik ikon bulan = toggle cepat light <-> dark
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const current = localStorage.getItem(KEYS.theme) || DEFAULTS.theme;
            const eff = effectiveTheme(current);
            setPref('theme', eff === 'dark' ? 'light' : 'dark');
        });
    }

    // Klik gear = buka/tutup panel
    if (settingsTrigger && settingsPanel) {
        settingsTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            settingsPanel.classList.toggle('show');
        });
    }

    // Klik salah satu opt-card
    optCards.forEach(card => {
        card.addEventListener('click', () => {
            setPref(card.dataset.group, card.dataset.value);
        });
    });

    // Reset theme ke System
    if (resetTheme) {
        resetTheme.addEventListener('click', (e) => {
            e.stopPropagation();
            setPref('theme', 'system');
        });
    }

    // Tutup panel kalau klik di luar
    document.addEventListener('click', (e) => {
        if (settingsPanel && !settingsPanel.contains(e.target) && e.target !== settingsTrigger) {
            settingsPanel.classList.remove('show');
        }
    });

    // Ikutin perubahan tema OS kalau pref = system
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if ((localStorage.getItem(KEYS.theme) || DEFAULTS.theme) === 'system') {
            applyTheme('system');
        }
    });
})();

// Data chart Dashboard: pakai data dari database (dikirim lewat window.dataChart... di halaman
// Surat.php) kalau ada; kalau halaman lain gak mengirim data itu, pakai data contoh sebagai fallback.
var kategoriBulan = (typeof window.dataChartBulan !== 'undefined') ? window.dataChartBulan : ['Des', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei'];
var dataMasuk = (typeof window.dataChartMasuk !== 'undefined') ? window.dataChartMasuk : [8, 8, 8, 8, 8, 8];
var dataKeluar = (typeof window.dataChartKeluar !== 'undefined') ? window.dataChartKeluar : [48, 48, 48, 48, 48, 48];

var options = {
    chart: {
        type: 'bar',
        height: 250, // lebih kecil
        toolbar: {
            show: false
        }
    },

    series: [{
        name: 'Surat Masuk',
        data: dataMasuk
    },{
        name: 'Surat Keluar',
        data: dataKeluar
    }],

    colors: ['#0099cc', '#2563eb'],

    plotOptions: {
        bar: {
            borderRadius: 5,
            columnWidth: '45%'
        }
    },

    dataLabels: {
        enabled: false
    },

    xaxis: {
        categories: kategoriBulan
    },

    legend: {
        position: 'top',
        fontSize: '12px'
    },

    grid: {
        borderColor: '#374151'
    }
};

// Hanya render chart kalau elemen #chart benar-benar ada di halaman ini
// (mencegah error di halaman lain yang gak punya elemen chart, misal Surat Masuk)
var elChart = document.querySelector("#chart");
if (elChart && typeof ApexCharts !== 'undefined') {
    var chart = new ApexCharts(elChart, options);
    chart.render();
}

var paletteWarna = ['#0099cc', '#2563eb', '#00D084', '#f59e0b', '#dc2626', '#8b5cf6'];
var pieLabels = (typeof window.dataPieLabels !== 'undefined') ? window.dataPieLabels : ['Surat Izin', 'Surat Laporan', 'Surat Undangan'];
var pieSeries = (typeof window.dataPieSeries !== 'undefined') ? window.dataPieSeries : [48, 48, 48];

// [BARU] Helper: pastikan cuma satu irisan donut yang naik pada satu waktu
var sedangUbahIrisan = false;
function turunkanIrisanLain(chartContext, indexAktif) {
    if (sedangUbahIrisan) return;
    sedangUbahIrisan = true;
    var terpilih = (chartContext.w.globals.selectedDataPoints[0] || []).slice();
    terpilih.forEach(function (i) {
        if (i !== indexAktif) chartContext.toggleDataPointSelection(i);
    });
    sedangUbahIrisan = false;
}

var optionsPie = {
    chart: {
        type: 'donut',
        height: 220,
        events: {
            // [BARU] klik irisan: irisan lain yang sedang naik otomatis turun
            dataPointSelection: function (event, chartContext, config) {
                turunkanIrisanLain(chartContext, config.dataPointIndex);
            },
            // [BARU] klik kotak legend: irisan terkait naik, yang lain turun
            legendClick: function (chartContext, seriesIndex) {
                if (sedangUbahIrisan) return;
                sedangUbahIrisan = true;
                chartContext.toggleDataPointSelection(seriesIndex);
                sedangUbahIrisan = false;
                turunkanIrisanLain(chartContext, seriesIndex);
            }
        }
    },

    series: pieSeries,

    labels: pieLabels,

    colors: paletteWarna.slice(0, pieLabels.length),

    // [DIUBAH] legend tidak lagi menyembunyikan irisan, jadi donut tetap utuh
    legend: {
        position: 'bottom',
        onItemClick: {
            toggleDataSeries: false
        },
        onItemHover: {
            highlightDataSeries: false
        }
    },

    // [DIUBAH] irisan boleh naik saat diklik
    plotOptions: {
        pie: {
            expandOnClick: true
        }
    },

    // [BARU] matikan efek redup saat hover / klik irisan
    states: {
        hover: { filter: { type: 'none' } },
        active: { filter: { type: 'none' } }
    },

    dataLabels: {
        enabled: false
    }
};

// Hanya render chart kalau elemen #chart-pie benar-benar ada di halaman ini
var elChartPie = document.querySelector("#chart-pie");
if (elChartPie && typeof ApexCharts !== 'undefined') {
    var chartPie = new ApexCharts(elChartPie, optionsPie);
    chartPie.render();
}



function ubahHalaman(halaman){

    let konten = document.getElementById("konten");
    if (!konten) return;

    if(halaman == "kategori"){
        konten.innerHTML = `
            <div class="bg-white rounded shadow p-3">
                <h2>Category</h2>
                <p>Ini halaman kategori surat</p>
            </div>
        `;
    }

    if(halaman == "dashboard"){
        konten.innerHTML = `
            <div class="bg-white rounded shadow p-3">
                <h2>Dashboard</h2>
                <p>Selamat datang di pengelolaan surat</p>
            </div>
        `;
    }

}

function hapusSurat(){

    const yakin = confirm("Apakah Anda yakin ingin menghapus surat ini?");

    if(yakin){

        alert("Surat berhasil dihapus.");

    }

}

function modeTambah(){

    const judulModal = document.getElementById("judulModal");
    const formSurat = document.getElementById("formSurat");
    if (judulModal) judulModal.innerHTML = "Tambah Surat";
    if (formSurat) formSurat.reset();

}

function modeEdit(button){

    const judulModal = document.getElementById("judulModal");
    if (judulModal) judulModal.innerHTML = "Edit Surat";

    let row = button.closest("tr");

    const elNomor = document.getElementById("nomor");
    const elTanggal = document.getElementById("tanggal");
    const elPengirim = document.getElementById("pengirim");
    const elPerihal = document.getElementById("perihal");

    if (elNomor) elNomor.value = row.cells[1].innerHTML;
    if (elTanggal) elTanggal.value = "2026-08-06";
    if (elPengirim) elPengirim.value = row.cells[3].innerHTML;
    if (elPerihal) elPerihal.value = row.cells[4].innerHTML;

    var modalEl = document.getElementById('suratModal');
    if (modalEl) {
        var modal = new bootstrap.Modal(modalEl);
        modal.show();
    }
}

const app = document.getElementById('app');
const toggleDesktop = document.getElementById('toggleDesktop');
const toggleMobile = document.getElementById('toggleMobile');
const overlay = document.getElementById('overlay');
 
function isMobile(){
  return window.innerWidth <= 768;
}
 
function syncToggleButtons(){
  if (toggleDesktop) toggleDesktop.style.display = isMobile() ? 'none' : 'flex';
  if (toggleMobile) toggleMobile.style.display = isMobile() ? 'flex' : 'none';
}

if (toggleDesktop) {
    toggleDesktop.addEventListener('click', () => {
        if (app) app.classList.toggle('collapsed');
    });
}

if (toggleMobile) {
    toggleMobile.addEventListener('click', () => {
        if (app) app.classList.toggle('mobile-open');
    });
}

if (overlay) {
    overlay.addEventListener('click', () => {
        if (app) app.classList.remove('mobile-open');
    });
}
 
window.addEventListener('resize', syncToggleButtons);
syncToggleButtons();

// ===== Dropdown profil di topbar (hanya ada di halaman yang punya elemen ini, misal Surat.php) =====
const profileTrigger = document.getElementById('profileTrigger');
const dropdownMenu = document.getElementById('dropdownMenu');

if (profileTrigger && dropdownMenu) {
    profileTrigger.addEventListener('click', (e) => {
        e.stopPropagation();
        dropdownMenu.classList.toggle('show');
    });

    document.addEventListener('click', () => {
        dropdownMenu.classList.remove('show');
    });
}