<style>
    .info-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 12px;
        padding: 20px;
        color: white;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        margin-bottom: 24px;
    }

    .info-item {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        padding: 12px 16px;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        margin-bottom: 10px;
    }

    .card-header-custom {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 15px 20px;
        border-radius: 0.5rem 0.5rem 0 0;
    }

    .uraian-text {
        white-space: pre-wrap;
        word-break: break-word;
    }
</style>

<div class="row fade-in">
    <div class="col-12">

        <div class="card shadow mb-4">
            <div class="card-header-custom">
                <h5 class="mb-0"><i class="fas fa-book-open me-2"></i>Lihat Jurnal Siswa Bimbingan</h5>
            </div>
            <div class="card-body">
                <form id="formPilihSiswaJurnal">
                    <div class="row align-items-end">
                        <div class="col-md-9 mb-3 mb-md-0">
                            <label for="pilihSiswaJurnal" class="form-label fw-bold">Nama Siswa</label>
                            <select class="form-select" id="pilihSiswaJurnal" required>
                                <option value="" selected disabled>Memuat data siswa...</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100" id="btnTampilkanJurnal">
                                <i class="fas fa-eye me-2"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                </form>
                <div id="messageAreaJurnal" class="mt-3"></div>
            </div>
        </div>

        <div id="cardInfoSiswaJurnal" style="display:none;">
            <div class="info-card">
                <h5 class="card-title border-bottom pb-2 mb-3 border-white-50">
                    <i class="fas fa-user-circle me-2"></i> Informasi Siswa
                </h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-item">
                            <div class="small text-uppercase opacity-75">Kontak Siswa</div>
                            <div class="fw-bold fs-5">
                                <i class="fas fa-mobile-alt me-2"></i>
                                <a href="#" id="kontakSiswaJurnalLink" class="text-white text-decoration-none">
                                    <span id="kontakSiswaJurnalText">-</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-item">
                            <div class="small text-uppercase opacity-75">Tempat PKL</div>
                            <div class="fw-bold fs-5">
                                <i class="fas fa-building me-2"></i> <span id="tempatPklJurnalText">-</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow" id="cardJurnal" style="display:none;">
            <div class="card-header bg-white border-bottom py-3">
                <h5 class="mb-0 text-primary" id="judulJurnal">Riwayat Jurnal Pekerjaan</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="dataJurnal" class="table table-striped table-hover w-100">
                        <thead>
                            <tr>
                                <th style="width: 140px;">Tanggal</th>
                                <th>Uraian Pekerjaan</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    (function() {
        let jurnalTable;

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function loadSiswaBimbingan() {
            $.ajax({
                url: 'get_siswa_bimbingan.php',
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    const selectSiswa = $('#pilihSiswaJurnal');
                    selectSiswa.empty();
                    if (response.success && response.data.length > 0) {
                        selectSiswa.append('<option value="" selected disabled>-- Pilih Siswa --</option>');
                        response.data.forEach(siswa => {
                            selectSiswa.append(`<option value="${siswa.id_siswa}">${escapeHtml(siswa.nis)} - ${escapeHtml(siswa.nama_siswa)}</option>`);
                        });
                    } else {
                        selectSiswa.append('<option disabled>Tidak ada data siswa</option>');
                    }
                },
                error: () => $('#messageAreaJurnal').html('<div class="alert alert-danger">Gagal memuat list siswa.</div>')
            });
        }

        function initializeJurnalTable(data, namaSiswa) {
            if ($.fn.DataTable.isDataTable('#dataJurnal')) {
                $('#dataJurnal').DataTable().destroy();
            }

            jurnalTable = $('#dataJurnal').DataTable({
                responsive: true,
                data: data,
                columns: [
                    {
                        data: 'tanggal',
                        render: function(data, type, row) {
                            return type === 'display' ? escapeHtml(row.tanggal_display) : data;
                        }
                    },
                    {
                        data: 'uraian_pekerjaan',
                        render: function(data, type) {
                            if (type === 'display') {
                                return '<div class="uraian-text">' + escapeHtml(data) + '</div>';
                            }
                            return data;
                        }
                    }
                ],
                dom: 'Bfrtip',
                buttons: [
                    {
                        extend: 'excel',
                        className: 'btn btn-success btn-sm',
                        title: 'Jurnal ' + namaSiswa
                    },
                    {
                        extend: 'pdf',
                        className: 'btn btn-danger btn-sm',
                        title: 'Jurnal ' + namaSiswa
                    },
                    {
                        extend: 'print',
                        className: 'btn btn-info btn-sm text-white',
                        title: 'Jurnal ' + namaSiswa
                    }
                ],
                order: [[0, 'desc']]
            });
        }

        function loadJurnalSiswa(idSiswa, namaSiswa) {
            $.ajax({
                url: 'get_jurnal_siswa.php',
                type: 'POST',
                data: { id_siswa: idSiswa },
                dataType: 'json',
                beforeSend: () => {
                    $('#btnTampilkanJurnal').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                    $('#messageAreaJurnal').html('');
                },
                success: (response) => {
                    if (response.success) {
                        if (response.info_siswa) {
                            $('#kontakSiswaJurnalText').text(response.info_siswa.kontak_siswa || '-');
                            $('#tempatPklJurnalText').text(response.info_siswa.nama_tempat || '-');
                            $('#kontakSiswaJurnalLink').attr('href', response.info_siswa.kontak_siswa ? 'tel:' + response.info_siswa.kontak_siswa : '#');
                            $('#cardInfoSiswaJurnal').slideDown();
                        }

                        if (response.data.length > 0) {
                            $('#judulJurnal').html(`Riwayat Jurnal: <strong>${escapeHtml(namaSiswa)}</strong>`);
                            initializeJurnalTable(response.data, namaSiswa);
                            $('#cardJurnal').slideDown();
                        } else {
                            $('#cardJurnal').slideUp();
                            $('#messageAreaJurnal').html('<div class="alert alert-warning">Belum ada data jurnal pekerjaan.</div>');
                        }
                    } else {
                        $('#messageAreaJurnal').html(`<div class="alert alert-danger">${escapeHtml(response.message)}</div>`);
                    }
                },
                error: (xhr) => $('#messageAreaJurnal').html(`<div class="alert alert-danger">Error: ${escapeHtml(xhr.statusText)}</div>`),
                complete: () => $('#btnTampilkanJurnal').prop('disabled', false).html('<i class="fas fa-eye me-2"></i> Tampilkan')
            });
        }

        loadSiswaBimbingan();

        $('#formPilihSiswaJurnal').off('submit').on('submit', function(e) {
            e.preventDefault();
            const id = $('#pilihSiswaJurnal').val();
            const nama = $('#pilihSiswaJurnal option:selected').text();
            if (id) loadJurnalSiswa(id, nama);
        });
    })();
</script>
