// ======================================================
// DATATABLE
// ======================================================
const table = new DataTable('#myTable', {
    layout: {
        topStart: 'pageLength',
        topEnd: 'search'
    },
    columnControl: [
        'order',
        [
            'orderAsc',
            'orderDesc',
            'search'
        ]
    ],
    language: {
        emptyTable:
            'Belum ada data surat.'
    }
});
// ======================================================
// TOMBOL TAMBAH & EXPORT
// ======================================================
const lengthSelect =
    document.querySelector(
        'select[name="myTable_length"]'
    );
const lengthControl =
    lengthSelect
        ? lengthSelect.closest('div')
        : null;
const btnTambah =
    document.getElementById(
        'btnTambahSurat'
    );
const btnExport =
    document.getElementById(
        'btnExportExcel'
    );
if (lengthControl && btnTambah) {
    lengthControl.style.display =
        'flex';
    lengthControl.style.alignItems =
        'center';
    lengthControl.style.gap =
        '12px';
    lengthControl.insertBefore(
        btnTambah,
        lengthControl.firstChild
    );
    btnTambah.style.display =
        'inline-flex';
    btnTambah.style.alignItems =
        'center';
    btnTambah.style.gap =
        '6px';
    if (btnExport) {
        const label =
            lengthSelect.closest('label');
        if (label) {
            lengthControl.insertBefore(
                btnExport,
                label
            );
        } else {
            lengthControl.insertBefore(
                btnExport,
                lengthSelect
            );
        }
        btnExport.style.display =
            'inline-flex';
        btnExport.style.alignItems =
            'center';
        btnExport.style.gap =
            '6px';
    }
} else {
    if (btnTambah) {
        btnTambah.style.display =
            'inline-flex';
    }
    if (btnExport) {
        btnExport.style.display =
            'inline-flex';
    }
}
// ======================================================
// EXPORT EXCEL
// ======================================================
if (btnExport) {
    btnExport.addEventListener(
        'click',
        function () {
            const header = [
                'Nomor Surat',
                'Tanggal',
                'Pengirim/Tujuan',
                'Perihal',
                'Jenis',
                'Status'
            ];
            const dataRows = [
                header
            ];
            table
                .rows({
                    search: 'applied'
                })
                .every(function () {
                    const cells =
                        this.node()
                            .querySelectorAll('td');
                    const rowData = [];
                    cells.forEach(
                        function (
                            cell,
                            index
                        ) {
                            if (
                                index <
                                header.length
                            ) {
                                rowData.push(
                                    cell
                                        .textContent
                                        .trim()
                                );
                            }
                        }
                    );
                    dataRows.push(
                        rowData
                    );
                });
            const worksheet =
                XLSX.utils.aoa_to_sheet(
                    dataRows
                );
            const workbook =
                XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(
                workbook,
                worksheet,
                'Surat Masuk'
            );
            XLSX.writeFile(
                workbook,
                'Surat_Masuk.xlsx'
            );
        }
    );
}
// ======================================================
// EDIT SURAT
// ======================================================
document
    .querySelectorAll('.btn-edit')
    .forEach(function (btn) {
        btn.addEventListener(
            'click',
            function () {
                document.getElementById(
                    'editId'
                ).value =
                    this.dataset.id;
                document.getElementById(
                    'editNomor'
                ).value =
                    this.dataset.nomor;
                document.getElementById(
                    'editTanggal'
                ).value =
                    this.dataset.tanggal;
                document.getElementById(
                    'editPengirim'
                ).value =
                    this.dataset.pengirim;
                document.getElementById(
                    'editPerihal'
                ).value =
                    this.dataset.perihal;
                document.getElementById(
                    'editJenis'
                ).value =
                    this.dataset.jenis;
                document.getElementById(
                    'editStatus'
                ).value =
                    this.dataset.status;
                document.getElementById(
                    'editKategori'
                ).value =
                    this.dataset.kategori;
            }
        );
    });
// ======================================================
// HAPUS SURAT
// ======================================================
document
    .querySelectorAll('.btn-hapus')
    .forEach(function (btn) {
        btn.addEventListener(
            'click',
            function () {
                document.getElementById(
                    'hapusId'
                ).value =
                    this.dataset.id;
            }
        );
    });
// ======================================================
// UPLOAD FILE
// PDF + JPG + JPEG + PNG
// ======================================================
const fileInput =
    document.getElementById(
        'fileSurat'
    );
const fileInfo =
    document.getElementById(
        'fileInfo'
    );
const fileName =
    document.getElementById(
        'fileName'
    );
const fileSize =
    document.getElementById(
        'fileSize'
    );
const hapusFile =
    document.getElementById(
        'hapusFile'
    );
// Kalau elemen upload tersedia
if (
    fileInput &&
    fileInfo &&
    fileName &&
    fileSize &&
    hapusFile
) {
    // ==================================================
    // PILIH FILE
    // ==================================================
    fileInput.addEventListener(
        'change',
        function () {
            const file =
                this.files[0];
            if (!file) {
                return;
            }
            // ==========================================
            // CEK FORMAT FILE
            // ==========================================
            const namaFile =
                file.name.toLowerCase();
            const ekstensiValid =
                namaFile.endsWith('.pdf') ||
                namaFile.endsWith('.jpg') ||
                namaFile.endsWith('.jpeg') ||
                namaFile.endsWith('.png');
            const mimeValid =
                file.type === 'application/pdf' ||
                file.type === 'image/jpeg' ||
                file.type === 'image/png';
            if (
                !ekstensiValid ||
                !mimeValid
            ) {
                alert(
                    'File harus berupa PDF, JPG, JPEG, atau PNG!'
                );
                this.value = '';
                fileInfo.style.display =
                    'none';
                return;
            }
            // ==========================================
            // MAKSIMAL 100 MB
            // ==========================================
            const maxSize =
                100 *
                1024 *
                1024;
            if (
                file.size >
                maxSize
            ) {
                alert(
                    'Ukuran file maksimal 100 MB!'
                );
                this.value = '';
                fileInfo.style.display =
                    'none';
                return;
            }
            // ==========================================
            // TAMPILKAN NAMA FILE
            // ==========================================
            fileName.textContent =
                file.name;
            // ==========================================
            // GANTI IKON SESUAI TIPE FILE
            // ==========================================
            const fileIcon =
                fileInfo.querySelector('.file-icon i');
            if (fileIcon) {
                const isPdf =
                    namaFile.endsWith('.pdf');
                fileIcon.className =
                    isPdf
                        ? 'bi bi-file-earmark-pdf-fill'
                        : 'bi bi-file-earmark-image-fill';
            }
            // ==========================================
            // TAMPILKAN UKURAN FILE
            // ==========================================
            let ukuran;
            if (
                file.size <
                1024 * 1024
            ) {
                ukuran =
                    (
                        file.size /
                        1024
                    ).toFixed(2)
                    + ' KB';
            } else {
                ukuran =
                    (
                        file.size /
                        (
                            1024 *
                            1024
                        )
                    ).toFixed(2)
                    + ' MB';
            }
            fileSize.textContent =
                ukuran;
            // ==========================================
            // TAMPILKAN INFO FILE
            // ==========================================
            fileInfo.style.display =
                'block';
        }
    );
    // ==================================================
    // HAPUS FILE
    // ==================================================
    hapusFile.addEventListener(
        'click',
        function () {
            fileInput.value =
                '';
            fileName.textContent =
                '';
            fileSize.textContent =
                '';
            fileInfo.style.display =
                'none';
        }
    );
    // ==================================================
    // RESET SAAT MODAL DITUTUP
    // ==================================================
    const tambahModal =
        document.getElementById(
            'tambahModal'
        );
    if (tambahModal) {
        tambahModal.addEventListener(
            'hidden.bs.modal',
            function () {
                fileInput.value =
                    '';
                fileName.textContent =
                    '';
                fileSize.textContent =
                    '';
                fileInfo.style.display =
                    'none';
            }
        );
    }
}