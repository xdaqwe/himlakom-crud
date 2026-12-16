<?php
// =========================================================================
// Bagian 1: Koneksi dan Logika SQL CRUD (Database HIMALKOM)
// =========================================================================
error_reporting(0);
ini_set('display_errors', 0);
include 'db.php';

// Master mapping tetap ID Divisi & Nama Divisi
$MASTER_DIVISI = [
    'D001' => 'Badan Pengurus Harian',
    'D002' => 'Badan Pengawas',
    'D003' => 'Kreatif',
    'D004' => 'Internal',
    'D005' => 'Eksternal',
    'D006' => 'Edukasi',
    'D007' => 'Riset dan Teknologi',
    'D008' => 'Talent dan Sport',
];

// Menentukan tab tabel yang sedang aktif (default: divisi)
$allowed_tabs = ['divisi', 'pengurus', 'proker', 'anggaran', 'transaksi', 'aset', 'surat'];
$tab = isset($_GET['tab']) && in_array($_GET['tab'], $allowed_tabs) ? $_GET['tab'] : 'divisi';

$pesan = "";

// Helper mengambil daftar dropdown Foreign Key
function getOptions($conn, $sql) {
    $res = pg_query($conn, $sql);
    $rows = [];
    if ($res) {
        while ($r = pg_fetch_assoc($res)) {
            $rows[] = $r;
        }
    }
    return $rows;
}

// Helper badge warna status
function renderBadge($text) {
    $val = trim($text);
    $colors = [
        'Selesai' => 'badge-green',
        'Acc'     => 'badge-green',
        'Sedia'   => 'badge-green',
        'Tidak Sedia' => 'badge-red',
        'Sedang'  => 'badge-amber',
        'Mega'    => 'badge-purple',
        'Masuk'   => 'badge-blue',
        'Keluar'  => 'badge-cyan',
        'Divisi'  => 'badge-slate',
        'Belum'   => 'badge-slate',
        'No'      => 'badge-red',
    ];
    $cls = isset($colors[$val]) ? $colors[$val] : 'badge-slate';
    return "<span class='badge $cls'>" . htmlspecialchars($val) . "</span>";
}

// Helper menerjemahkan pesan error teknis PostgreSQL agar ramah dibaca user
function formatError($rawError) {
    if (strpos($rawError, 'pengurus_nim_check') !== false) {
        return "Format NIM tidak valid! NIM wajib diawali huruf <strong>M kapital</strong> dan berjumlah tepat <strong>11 karakter</strong> (contoh: M0403241005).";
    } elseif (strpos($rawError, 'pengurus_nim_key') !== false) {
        return "NIM tersebut sudah terdaftar! Gunakan NIM lain karena NIM bersifat unik.";
    } elseif (strpos($rawError, 'duplicate key value') !== false) {
        return "ID atau Primary Key tersebut sudah ada di database! Silakan gunakan kode ID yang berbeda.";
    } elseif (strpos($rawError, 'violates foreign key constraint') !== false) {
        return "Operasi ditolak karena data masih terhubung dengan tabel lain (Foreign Key).";
    } elseif (strpos($rawError, 'violates check constraint') !== false) {
        return "Input tidak memenuhi aturan batasan (CHECK constraint) pada database.";
    }
    return htmlspecialchars($rawError);
}

// Helper membuat ID otomatis (Auto-Increment kustom 4 karakter)
function generateNextId($conn, $table, $col, $prefix, $digitLen) {
    // Ambil nilai angka tertinggi dari ID yang sudah ada berdasarkan prefix
    $prefixLen = strlen($prefix);
    $sql = "SELECT MAX(CAST(SUBSTRING(TRIM($col) FROM " . ($prefixLen + 1) . ") AS INTEGER)) AS max_num 
            FROM $table 
            WHERE TRIM($col) LIKE $1";
    $res = pg_query_params($conn, $sql, [$prefix . '%']);
    $row = pg_fetch_assoc($res);
    
    $nextNum = ($row && $row['max_num'] !== null) ? ((int)$row['max_num'] + 1) : 1;
    return $prefix . str_pad($nextNum, $digitLen, '0', STR_PAD_LEFT);
}

// -------------------------------------------------------------------------
// 1. CREATE (Proses Tambah Data per Tabel)
// -------------------------------------------------------------------------
if (isset($_POST['submit'])) {
    $target = $_POST['table'];
    $result = false;
    $new_id = '';

    if ($target === 'divisi') {
        $pilihan = $_POST['pilihan_divisi'];
        if ($pilihan === 'BARU') {
            $new_id   = generateNextId($conn, 'divisi', 'id_divisi', 'D', 3);
            $nama_div = trim($_POST['nama_divisi_baru']);
        } else {
            $new_id   = $pilihan;
            $nama_div = $MASTER_DIVISI[$new_id] ?? '';
        }
        $result = pg_query_params($conn, "INSERT INTO divisi (id_divisi, nama_divisi) VALUES ($1, $2)", [
            $new_id, $nama_div
        ]);
    } elseif ($target === 'pengurus') {
        $new_id = generateNextId($conn, 'pengurus', 'id_pengurus', 'P', 3);
        $result = pg_query_params($conn, "INSERT INTO pengurus (id_pengurus, nama_pengurus, nim, jabatan, id_divisi) VALUES ($1, $2, $3, $4, $5)", [
            $new_id, trim($_POST['nama_pengurus']), trim($_POST['nim']), trim($_POST['jabatan']), $_POST['id_divisi']
        ]);
    }  elseif ($target === 'proker') {
    $new_id = generateNextId($conn, 'proker', 'id_proker', 'PR', 2);
    $divisi_proker = ($_POST['jenis_proker'] === 'Mega') ? 'D001' : $_POST['id_divisi'];
    // status_pelaksanaan otomatis di-set ke 'Belum'
    $result = pg_query_params($conn, "INSERT INTO proker (id_proker, nama_proker, status_pelaksanaan, jenis_proker, id_divisi) VALUES ($1, $2, 'Belum', $3, $4)", [
        $new_id, trim($_POST['nama_proker']), $_POST['jenis_proker'], $divisi_proker
    ]);
    } elseif ($target === 'anggaran') {
        $new_id = generateNextId($conn, 'anggaran', 'id_anggaran', 'A', 3);
        // Biaya realisasi otomatis 0 saat baru ditambahkan
        $result = pg_query_params($conn, "INSERT INTO anggaran (id_anggaran, sumber_dana, biaya_rencana, biaya_realisasi, id_proker) VALUES ($1, $2, $3, 0, $4)", [
            $new_id, trim($_POST['sumber_dana']), $_POST['biaya_rencana'], $_POST['id_proker']
        ]);
    } elseif ($target === 'transaksi') {
        $new_id = generateNextId($conn, 'transaksi', 'id_transaksi', 'T', 3);
        $result = pg_query_params($conn, "INSERT INTO transaksi (id_transaksi, tanggal_transaksi, jml_transaksi, penerima, pengirim, id_anggaran) VALUES ($1, $2, $3, $4, $5, $6)", [
            $new_id, $_POST['tanggal_transaksi'], $_POST['jml_transaksi'], trim($_POST['penerima']), trim($_POST['pengirim']), $_POST['id_anggaran']
        ]);
    } elseif ($target === 'aset') {
        $new_id = generateNextId($conn, 'aset', 'id_aset', 'AS', 2);
        $result = pg_query_params($conn, "INSERT INTO aset (id_aset, nama_aset, jumlah, status_aset, id_divisi) VALUES ($1, $2, $3, $4, $5)", [
            $new_id, trim($_POST['nama_aset']), $_POST['jumlah'], $_POST['status_aset'], $_POST['id_divisi']
        ]);
    } elseif ($target === 'surat') {
        $new_id = trim($_POST['no_surat']);
        // Status approval otomatis 'No' saat surat baru ditambahkan
        $result = pg_query_params($conn, "INSERT INTO surat (no_surat, tanggal_dibuat, perihal, status_approval, jenis_surat, id_divisi) VALUES ($1, $2, $3, 'No', $4, $5)", [
            $new_id, $_POST['tanggal_dibuat'], trim($_POST['perihal']), $_POST['jenis_surat'], $_POST['id_divisi']
        ]);
    }

    if ($result) {
        $pesan = "<div class='alert alert-success'>✓ Data berhasil ditambahkan ke tabel <strong>" . strtoupper($target) . "</strong> dengan ID <strong>" . htmlspecialchars($new_id) . "</strong>!</div>";
    } else {
        $pesan = "<div class='alert alert-error'>✕ <strong>Gagal menambahkan data:</strong> " . formatError(pg_last_error($conn)) . "</div>";
    }
}

// -------------------------------------------------------------------------
// 2. UPDATE (Proses Perbarui Data per Tabel)
// -------------------------------------------------------------------------
if (isset($_POST['update'])) {
    $target = $_POST['table'];
    $result = false;

    if ($target === 'divisi') {
        $result = pg_query_params($conn, "UPDATE divisi SET nama_divisi = $1 WHERE id_divisi = $2", [
            trim($_POST['nama_divisi']), $_POST['pk']
        ]);
    } elseif ($target === 'pengurus') {
        $result = pg_query_params($conn, "UPDATE pengurus SET nama_pengurus = $1, nim = $2, jabatan = $3, id_divisi = $4 WHERE id_pengurus = $5", [
            trim($_POST['nama_pengurus']), trim($_POST['nim']), trim($_POST['jabatan']), $_POST['id_divisi'], $_POST['pk']
        ]);
    } elseif ($target === 'proker') {
        $result = pg_query_params($conn, "UPDATE proker SET nama_proker = $1, status_pelaksanaan = $2, jenis_proker = $3, id_divisi = $4 WHERE id_proker = $5", [
            trim($_POST['nama_proker']), $_POST['status_pelaksanaan'], $_POST['jenis_proker'], $_POST['id_divisi'], $_POST['pk']
        ]);
    } elseif ($target === 'anggaran') {
        $result = pg_query_params($conn, "UPDATE anggaran SET sumber_dana = $1, biaya_rencana = $2, biaya_realisasi = $3, id_proker = $4 WHERE id_anggaran = $5", [
            trim($_POST['sumber_dana']), $_POST['biaya_rencana'], $_POST['biaya_realisasi'], $_POST['id_proker'], $_POST['pk']
        ]);
    } elseif ($target === 'transaksi') {
        $result = pg_query_params($conn, "UPDATE transaksi SET tanggal_transaksi = $1, jml_transaksi = $2, penerima = $3, pengirim = $4, id_anggaran = $5 WHERE id_transaksi = $6", [
            $_POST['tanggal_transaksi'], $_POST['jml_transaksi'], trim($_POST['penerima']), trim($_POST['pengirim']), $_POST['id_anggaran'], $_POST['pk']
        ]);
    } elseif ($target === 'aset') {
        $result = pg_query_params($conn, "UPDATE aset SET nama_aset = $1, jumlah = $2, status_aset = $3, id_divisi = $4 WHERE id_aset = $5", [
            trim($_POST['nama_aset']), $_POST['jumlah'], $_POST['status_aset'], $_POST['id_divisi'], $_POST['pk']
        ]);
    } elseif ($target === 'surat') {
        $result = pg_query_params($conn, "UPDATE surat SET tanggal_dibuat = $1, perihal = $2, status_approval = $3, jenis_surat = $4, id_divisi = $5 WHERE no_surat = $6", [
            $_POST['tanggal_dibuat'], trim($_POST['perihal']), $_POST['status_approval'], $_POST['jenis_surat'], $_POST['id_divisi'], $_POST['pk']
        ]);
    }

    if ($result) {
        $pesan = "<div class='alert alert-success'>✓ Data berhasil diperbarui!</div>";
    } else {
        $pesan = "<div class='alert alert-error'>✕ <strong>Gagal memperbarui data:</strong> " . formatError(pg_last_error($conn)) . "</div>";
    }
}

// -------------------------------------------------------------------------
// 3. DELETE (Proses Hapus Data per Tabel)
// -------------------------------------------------------------------------
$pk_map = [
    'divisi'    => 'id_divisi',
    'pengurus'  => 'id_pengurus',
    'proker'    => 'id_proker',
    'anggaran'  => 'id_anggaran',
    'transaksi' => 'id_transaksi',
    'aset'      => 'id_aset',
    'surat'     => 'no_surat'
];

if (isset($_GET['delete'])) {
    $pk_col = $pk_map[$tab];
    $id_del = $_GET['delete'];
    $result = pg_query_params($conn, "DELETE FROM $tab WHERE $pk_col = $1", [$id_del]);

    if ($result) {
        $pesan = "<div class='alert alert-success'>✓ Data dengan ID <strong>" . htmlspecialchars($id_del) . "</strong> berhasil dihapus.</div>";
    } else {
        $pesan = "<div class='alert alert-error'>✕ <strong>Gagal menghapus data:</strong> " . formatError(pg_last_error($conn)) . "</div>";
    }
}

// -------------------------------------------------------------------------
// 4. AMBIL DATA EDIT (Jika ada parameter ?edit=...)
// -------------------------------------------------------------------------
$edit_data = null;
if (isset($_GET['edit'])) {
    $pk_col = $pk_map[$tab];
    $res_edit = pg_query_params($conn, "SELECT * FROM $tab WHERE $pk_col = $1", [$_GET['edit']]);
    if ($res_edit) {
        $edit_data = pg_fetch_assoc($res_edit);
    }
}

// Data referensi Foreign Key untuk dropdown
$list_divisi   = getOptions($conn, "SELECT id_divisi, nama_divisi FROM divisi ORDER BY id_divisi");
$list_proker   = getOptions($conn, "SELECT id_proker, nama_proker FROM proker ORDER BY id_proker");
$list_anggaran = getOptions($conn, "SELECT id_anggaran, sumber_dana FROM anggaran ORDER BY id_anggaran");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard CRUD Database HIMALKOM</title>
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --indigo: #4f46e5;
            --bg: #f1f5f9;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg);
            color: var(--text-main);
            margin: 0;
            padding: 0 0 50px 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Header Banner */
        .header {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            padding: 28px 20px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(30, 58, 138, 0.15);
        }
        .header h1 {
            margin: 0;
            font-size: 26px;
            letter-spacing: 0.5px;
        }
        .header p {
            margin: 6px 0 0 0;
            font-size: 14px;
            opacity: 0.85;
        }

        /* Container Utama */
        .container {
            width: 100%;
            max-width: 95%;
            margin: 25px auto;
            padding: 0 20px;
            flex: 1;
        }

        /* Navigasi Tab */
        .nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            background: var(--card-bg);
            padding: 12px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 24px;
        }
        .nav a {
            text-decoration: none;
            padding: 9px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            background-color: #f8fafc;
            border: 1px solid var(--border);
            transition: all 0.2s ease;
        }
        .nav a:hover {
            background-color: #eff6ff;
            color: var(--primary);
            border-color: #bfdbfe;
        }
        .nav a.active {
            background: linear-gradient(135deg, var(--primary), var(--indigo));
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3);
        }

        /* Card Section */
        .card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 22px 24px;
            margin-bottom: 24px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
            border: 1px solid var(--border);
        }
        .card-edit {
            border-left: 5px solid #f59e0b;
            background-color: #fffbeb;
        }
        .card h2 {
            margin: 0 0 16px 0;
            font-size: 17px;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Form Elements */
        .form-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        input, select {
            padding: 9px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            background-color: #fff;
            color: var(--text-main);
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        /* Buttons */
        .btn {
            padding: 9px 18px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.2s, transform 0.1s;
        }
        .btn:active { transform: scale(0.98); }
        .btn-primary { background-color: var(--primary); color: white; }
        .btn-primary:hover { background-color: var(--primary-dark); }
        .btn-warning { background-color: #f59e0b; color: white; }
        .btn-warning:hover { background-color: #d97706; }
        .btn-cancel { background-color: #e2e8f0; color: #475569; }
        .btn-cancel:hover { background-color: #cbd5e1; }

        /* Action Links in Table */
        .action-edit {
            background-color: #fef3c7;
            color: #b45309;
            padding: 4px 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            margin-right: 4px;
        }
        .action-edit:hover { background-color: #fde68a; }
        .action-delete {
            background-color: #fee2e2;
            color: #b91c1c;
            padding: 4px 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
        }
        .action-delete:hover { background-color: #fecaca; }

        /* Alerts */
        .alert {
            padding: 13px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        /* Tables */
        .table-wrapper { overflow-x: auto; }
        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 14px;
        }
        th {
            background-color: #1e293b;
            color: #f8fafc;
            font-weight: 600;
            text-align: left;
            padding: 12px 14px;
        }
        th:first-child { border-top-left-radius: 8px; }
        th:last-child { border-top-right-radius: 8px; }
        td {
            padding: 11px 14px;
            border-bottom: 1px solid var(--border);
        }
        tr:nth-child(even) td { background-color: #f8fafc; }
        tr:hover td { background-color: #eff6ff; }

        .code-id {
            font-family: Consolas, monospace;
            background: #e2e8f0;
            color: #0f172a;
            padding: 3px 7px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 13px;
        }

        /* Status Badges */
        .badge {
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-green  { background: #dcfce7; color: #15803d; }
        .badge-amber  { background: #fef3c7; color: #b45309; }
        .badge-purple { background: #f3e8ff; color: #7e22ce; }
        .badge-blue   { background: #dbeafe; color: #1d4ed8; }
        .badge-cyan   { background: #cffafe; color: #0e7490; }
        .badge-slate  { background: #e2e8f0; color: #475569; }
        .badge-red    { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>

<div class="header">
    <h1>Sistem Manajemen Database HIMALKOM</h1>
    <p>Aplikasi Web CRUD &bull; Himpunan Mahasiswa Ilmu Komputer</p>
</div>

<div class="container">

    <!-- Navigasi Antar Tabel -->
    <div class="nav">
        <?php foreach ($allowed_tabs as $t): ?>
            <a href="?tab=<?= $t ?>" class="<?= $tab === $t ? 'active' : '' ?>">
                <?= strtoupper($t) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?= $pesan ?>

    <!-- ======================================================================= -->
    <!-- TAB 1: DIVISI                                                           -->
    <!-- ======================================================================= -->
    <?php if ($tab === 'divisi'): ?>
        <div class="card">
            <h2>+ Tambah Data Divisi</h2>
            <?php
            $existing_div_ids = array_map('trim', array_column($list_divisi, 'id_divisi'));
            ?>
            <form method="POST" class="form-grid">
                <input type="hidden" name="table" value="divisi">
                
                <select name="pilihan_divisi" id="pilihan_divisi" onchange="toggleDivisiBaru()" required>
                    <option value="">-- Pilih Divisi --</option>
                    <optgroup label="Divisi Baku HIMALKOM (ID Tetap)">
                        <?php foreach ($MASTER_DIVISI as $kode => $nama): ?>
                            <?php if (!in_array($kode, $existing_div_ids)): ?>
                                <option value="<?= $kode ?>"><?= $kode ?> — <?= $nama ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Lainnya">
                        <option value="BARU">+ Tambah Divisi Baru (ID Otomatis)</option>
                    </optgroup>
                </select>

                <input type="text" name="nama_divisi_baru" id="nama_divisi_baru" placeholder="Masukkan nama divisi baru..." style="display:none;">

                <button type="submit" name="submit" class="btn-primary">Simpan Divisi</button>
            </form>

            <script>
            function toggleDivisiBaru() {
                const pilihan = document.getElementById('pilihan_divisi').value;
                const inputBaru = document.getElementById('nama_divisi_baru');
                if (pilihan === 'BARU') {
                    inputBaru.style.display = 'block';
                    inputBaru.required = true;
                } else {
                    inputBaru.style.display = 'none';
                    inputBaru.required = false;
                    inputBaru.value = '';
                }
            }
            </script>
        </div>

        <?php if ($edit_data): ?>
            <div class="card card-edit">
                <h2>Edit Data Divisi (<span class="code-id"><?= htmlspecialchars(trim($edit_data['id_divisi'])) ?></span>)</h2>
                <form class="form-grid" method="POST" action="?tab=divisi">
                    <input type="hidden" name="table" value="divisi">
                    <input type="hidden" name="pk" value="<?= htmlspecialchars($edit_data['id_divisi']) ?>">
                    <input type="text" name="nama_divisi" value="<?= htmlspecialchars($edit_data['nama_divisi']) ?>" maxlength="50" required>
                    <button class="btn btn-warning" type="submit" name="update">Update</button>
                    <a class="btn btn-cancel" href="?tab=divisi">Batal</a>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Data Divisi</h2>
            <div class="table-wrapper">
                <table>
                    <tr><th>ID Divisi</th><th>Nama Divisi</th><th>Aksi</th></tr>
                    <?php
                    $res = pg_query($conn, "SELECT * FROM divisi ORDER BY id_divisi ASC");
                    while ($row = pg_fetch_assoc($res)):
                        $pk = trim($row['id_divisi']);
                    ?>
                    <tr>
                        <td><span class="code-id"><?= htmlspecialchars($pk) ?></span></td>
                        <td><strong><?= htmlspecialchars($row['nama_divisi']) ?></strong></td>
                        <td>
                            <a class="action-edit" href="?tab=divisi&edit=<?= urlencode($pk) ?>">Edit</a>
                            <a class="action-delete" href="?tab=divisi&delete=<?= urlencode($pk) ?>" onclick="return confirm('Yakin hapus <?= htmlspecialchars($pk) ?>?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    <!-- ======================================================================= -->
    <!-- TAB 2: PENGURUS                                                         -->
    <!-- ======================================================================= -->
    <?php elseif ($tab === 'pengurus'): ?>
        <div class="card">
            <h2>+ Tambah Data Pengurus</h2>
            <form class="form-grid" method="POST" action="?tab=pengurus">
                <input type="hidden" name="table" value="pengurus">
                <input type="text" value="Auto: <?= generateNextId($conn, 'pengurus', 'id_pengurus', 'P', 3) ?>" readonly style="background:#e2e8f0; color:#475569; width:125px; font-weight:bold;">
                <input type="text" name="nama_pengurus" placeholder="Nama Pengurus" maxlength="100" required>
                <input type="text" name="nim" placeholder="NIM (cth: M0403251059)" maxlength="15" required>
                <input type="text" name="jabatan" placeholder="Jabatan" maxlength="50" required>
                <select name="id_divisi" required>
                    <option value="">-- Pilih Divisi --</option>
                    <?php foreach ($list_divisi as $d): ?>
                        <option value="<?= trim($d['id_divisi']) ?>"><?= trim($d['id_divisi']) ?> - <?= htmlspecialchars($d['nama_divisi']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit" name="submit">Simpan</button>
            </form>
        </div>

        <?php if ($edit_data): ?>
            <div class="card card-edit">
                <h2>Edit Data Pengurus (<span class="code-id"><?= htmlspecialchars(trim($edit_data['id_pengurus'])) ?></span>)</h2>
                <form class="form-grid" method="POST" action="?tab=pengurus">
                    <input type="hidden" name="table" value="pengurus">
                    <input type="hidden" name="pk" value="<?= htmlspecialchars($edit_data['id_pengurus']) ?>">
                    <input type="text" name="nama_pengurus" value="<?= htmlspecialchars($edit_data['nama_pengurus']) ?>" required>
                    <input type="text" name="nim" value="<?= htmlspecialchars($edit_data['nim']) ?>" required>
                    <input type="text" name="jabatan" value="<?= htmlspecialchars($edit_data['jabatan']) ?>" required>
                    <select name="id_divisi" required>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= trim($d['id_divisi']) ?>" <?= trim($d['id_divisi']) == trim($edit_data['id_divisi']) ? 'selected' : '' ?>>
                                <?= trim($d['id_divisi']) ?> - <?= htmlspecialchars($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-warning" type="submit" name="update">Update</button>
                    <a class="btn btn-cancel" href="?tab=pengurus">Batal</a>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Data Pengurus</h2>
            <div class="table-wrapper">
                <table>
                    <tr><th>ID</th><th>Nama Pengurus</th><th>NIM</th><th>Jabatan</th><th>Divisi</th><th>Aksi</th></tr>
                    <?php
                    $res = pg_query($conn, "SELECT p.*, d.nama_divisi FROM pengurus p LEFT JOIN divisi d ON p.id_divisi = d.id_divisi ORDER BY p.id_pengurus ASC");
                    while ($row = pg_fetch_assoc($res)):
                        $pk = trim($row['id_pengurus']);
                    ?>
                    <tr>
                        <td><span class="code-id"><?= htmlspecialchars($pk) ?></span></td>
                        <td><strong><?= htmlspecialchars($row['nama_pengurus']) ?></strong></td>
                        <td><?= htmlspecialchars($row['nim']) ?></td>
                        <td><?= htmlspecialchars($row['jabatan']) ?></td>
                        <td><?= htmlspecialchars(trim($row['id_divisi']) . ' — ' . $row['nama_divisi']) ?></td>
                        <td>
                            <a class="action-edit" href="?tab=pengurus&edit=<?= urlencode($pk) ?>">Edit</a>
                            <a class="action-delete" href="?tab=pengurus&delete=<?= urlencode($pk) ?>" onclick="return confirm('Yakin hapus <?= htmlspecialchars($pk) ?>?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    <!-- ======================================================================= -->
    <!-- TAB 3: PROKER                                                           -->
    <!-- ======================================================================= -->
    <?php elseif ($tab === 'proker'): ?>
        <div class="card">
            <h2>+ Tambah Data Proker</h2>
            <form class="form-grid" method="POST" action="?tab=proker">
                <input type="hidden" name="table" value="proker">
                <input type="text" value="Auto: <?= generateNextId($conn, 'proker', 'id_proker', 'PR', 2) ?>" readonly style="background:#e2e8f0; color:#475569; width:125px; font-weight:bold;">
                <input type="text" name="nama_proker" placeholder="Nama Proker" maxlength="100" required>
                <input type="text" value="Status Awal: Belum" readonly style="background:#e2e8f0; color:#475569; font-weight:bold;">

                <select name="jenis_proker" id="jenis_proker_add" onchange="toggleDivisiMega()" required>
                    <option value="Divisi">Jenis: Divisi</option>
                    <option value="Mega">Jenis: Mega (Otomatis BPH)</option>
                </select>

                <select name="id_divisi" id="divisi_proker_add" required>
                    <option value="">-- Pilih Divisi --</option>
                    <?php foreach ($list_divisi as $d): ?>
                        <option value="<?= trim($d['id_divisi']) ?>"><?= trim($d['id_divisi']) ?> — <?= htmlspecialchars($d['nama_divisi']) ?></option>
                    <?php endforeach; ?>
                </select>

                <button class="btn btn-primary" type="submit" name="submit">Simpan</button>
            </form>
            <script>
                function toggleDivisiMega() {
                    const jenis = document.getElementById('jenis_proker_add').value;
                    const divSelect = document.getElementById('divisi_proker_add');
                    if (jenis === 'Mega') {
                        divSelect.value = 'D001';
                        divSelect.style.pointerEvents = 'none';
                        divSelect.style.backgroundColor = '#e2e8f0';
                    } else {
                        divSelect.style.pointerEvents = 'auto';
                        divSelect.style.backgroundColor = '';
                    }
                }
            </script>
        </div>

        <?php if ($edit_data): ?>
            <div class="card card-edit">
                <h2>Edit Data Proker (<span class="code-id"><?= htmlspecialchars(trim($edit_data['id_proker'])) ?></span>)</h2>
                <form class="form-grid" method="POST" action="?tab=proker">
                    <input type="hidden" name="table" value="proker">
                    <input type="hidden" name="pk" value="<?= htmlspecialchars($edit_data['id_proker']) ?>">
                    <input type="text" name="nama_proker" value="<?= htmlspecialchars($edit_data['nama_proker']) ?>" required>
                    <select name="status_pelaksanaan" required>
                        <?php foreach (['Belum', 'Sedang', 'Selesai'] as $st): ?>
                            <option value="<?= $st ?>" <?= $edit_data['status_pelaksanaan'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="jenis_proker" required>
                        <?php foreach (['Divisi', 'Mega'] as $jn): ?>
                            <option value="<?= $jn ?>" <?= $edit_data['jenis_proker'] === $jn ? 'selected' : '' ?>><?= $jn ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="id_divisi" required>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= trim($d['id_divisi']) ?>" <?= trim($d['id_divisi']) == trim($edit_data['id_divisi']) ? 'selected' : '' ?>>
                                <?= trim($d['id_divisi']) ?> - <?= htmlspecialchars($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-warning" type="submit" name="update">Update</button>
                    <a class="btn btn-cancel" href="?tab=proker">Batal</a>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Data Proker</h2>
            <div class="table-wrapper">
                <table>
                    <tr><th>ID Proker</th><th>Nama Proker</th><th>Status</th><th>Jenis</th><th>Divisi</th><th>Aksi</th></tr>
                    <?php
                    $res = pg_query($conn, "SELECT pr.*, d.nama_divisi FROM proker pr LEFT JOIN divisi d ON pr.id_divisi = d.id_divisi ORDER BY pr.id_proker ASC");
                    while ($row = pg_fetch_assoc($res)):
                        $pk = trim($row['id_proker']);
                    ?>
                    <tr>
                        <td><span class="code-id"><?= htmlspecialchars($pk) ?></span></td>
                        <td><strong><?= htmlspecialchars($row['nama_proker']) ?></strong></td>
                        <td><?= renderBadge($row['status_pelaksanaan']) ?></td>
                        <td><?= renderBadge($row['jenis_proker']) ?></td>
                        <td><?= htmlspecialchars(trim($row['id_divisi']) . ' — ' . $row['nama_divisi']) ?></td>
                        <td>
                            <a class="action-edit" href="?tab=proker&edit=<?= urlencode($pk) ?>">Edit</a>
                            <a class="action-delete" href="?tab=proker&delete=<?= urlencode($pk) ?>" onclick="return confirm('Yakin hapus <?= htmlspecialchars($pk) ?>?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    <!-- ======================================================================= -->
    <!-- TAB 4: ANGGARAN                                                         -->
    <!-- ======================================================================= -->
    <?php elseif ($tab === 'anggaran'): ?>
        <div class="card">
            <h2>+ Tambah Data Anggaran</h2>
            <form class="form-grid" method="POST" action="?tab=anggaran">
                <input type="hidden" name="table" value="anggaran">
                <input type="text" value="Auto: <?= generateNextId($conn, 'anggaran', 'id_anggaran', 'A', 3) ?>" readonly style="background:#e2e8f0; color:#475569; width:125px; font-weight:bold;">
                <input type="text" name="sumber_dana" placeholder="Sumber Dana" maxlength="50" required>
                <input type="number" step="0.01" min="0" name="biaya_rencana" placeholder="Biaya Rencana" required>
                <input type="text" value="Realisasi Awal: Rp 0" readonly style="background:#e2e8f0; color:#475569; font-weight:bold;">
                <select name="id_proker" required>
                    <option value="">-- Pilih Proker --</option>
                    <?php foreach ($list_proker as $pr): ?>
                        <option value="<?= trim($pr['id_proker']) ?>"><?= trim($pr['id_proker']) ?> - <?= htmlspecialchars($pr['nama_proker']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit" name="submit">Simpan</button>
            </form>
        </div>

        <?php if ($edit_data): ?>
            <div class="card card-edit">
                <h2>Edit Data Anggaran (<span class="code-id"><?= htmlspecialchars(trim($edit_data['id_anggaran'])) ?></span>)</h2>
                <form class="form-grid" method="POST" action="?tab=anggaran">
                    <input type="hidden" name="table" value="anggaran">
                    <input type="hidden" name="pk" value="<?= htmlspecialchars($edit_data['id_anggaran']) ?>">
                    <input type="text" name="sumber_dana" value="<?= htmlspecialchars($edit_data['sumber_dana']) ?>" required>
                    <input type="number" step="0.01" min="0" name="biaya_rencana" value="<?= htmlspecialchars($edit_data['biaya_rencana']) ?>" required>
                    <input type="number" step="0.01" min="0" name="biaya_realisasi" value="<?= htmlspecialchars($edit_data['biaya_realisasi']) ?>" required>
                    <select name="id_proker" required>
                        <?php foreach ($list_proker as $pr): ?>
                            <option value="<?= trim($pr['id_proker']) ?>" <?= trim($pr['id_proker']) == trim($edit_data['id_proker']) ? 'selected' : '' ?>>
                                <?= trim($pr['id_proker']) ?> - <?= htmlspecialchars($pr['nama_proker']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-warning" type="submit" name="update">Update</button>
                    <a class="btn btn-cancel" href="?tab=anggaran">Batal</a>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Data Anggaran</h2>
            <div class="table-wrapper">
                <table>
                    <tr><th>ID</th><th>Sumber Dana</th><th>Biaya Rencana</th><th>Biaya Realisasi</th><th>Proker</th><th>Aksi</th></tr>
                    <?php
                    $res = pg_query($conn, "SELECT a.*, pr.nama_proker FROM anggaran a LEFT JOIN proker pr ON a.id_proker = pr.id_proker ORDER BY a.id_anggaran ASC");
                    while ($row = pg_fetch_assoc($res)):
                        $pk = trim($row['id_anggaran']);
                    ?>
                    <tr>
                        <td><span class="code-id"><?= htmlspecialchars($pk) ?></span></td>
                        <td><strong><?= htmlspecialchars($row['sumber_dana']) ?></strong></td>
                        <td>Rp <?= number_format($row['biaya_rencana'], 2, ',', '.') ?></td>
                        <td>Rp <?= number_format($row['biaya_realisasi'], 2, ',', '.') ?></td>
                        <td><?= htmlspecialchars(trim($row['id_proker']) . ' — ' . $row['nama_proker']) ?></td>
                        <td>
                            <a class="action-edit" href="?tab=anggaran&edit=<?= urlencode($pk) ?>">Edit</a>
                            <a class="action-delete" href="?tab=anggaran&delete=<?= urlencode($pk) ?>" onclick="return confirm('Yakin hapus <?= htmlspecialchars($pk) ?>?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    <!-- ======================================================================= -->
    <!-- TAB 5: TRANSAKSI                                                        -->
    <!-- ======================================================================= -->
    <?php elseif ($tab === 'transaksi'): ?>
        <div class="card">
            <h2>+ Tambah Data Transaksi</h2>
            <form class="form-grid" method="POST" action="?tab=transaksi">
                <input type="hidden" name="table" value="transaksi">
                <input type="text" value="Auto: <?= generateNextId($conn, 'transaksi', 'id_transaksi', 'T', 3) ?>" readonly style="background:#e2e8f0; color:#475569; width:125px; font-weight:bold;">
                <input type="date" name="tanggal_transaksi" required>
                <input type="number" step="0.01" min="0" name="jml_transaksi" placeholder="Jumlah Transaksi" required>
                <input type="text" name="penerima" placeholder="Penerima" maxlength="100" required>
                <input type="text" name="pengirim" placeholder="Pengirim" maxlength="100" required>
                <select name="id_anggaran" required>
                    <option value="">-- Pilih Anggaran --</option>
                    <?php foreach ($list_anggaran as $ag): ?>
                        <option value="<?= trim($ag['id_anggaran']) ?>"><?= trim($ag['id_anggaran']) ?> - <?= htmlspecialchars($ag['sumber_dana']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit" name="submit">Simpan</button>
            </form>
        </div>

        <?php if ($edit_data): ?>
            <div class="card card-edit">
                <h2>Edit Data Transaksi (<span class="code-id"><?= htmlspecialchars(trim($edit_data['id_transaksi'])) ?></span>)</h2>
                <form class="form-grid" method="POST" action="?tab=transaksi">
                    <input type="hidden" name="table" value="transaksi">
                    <input type="hidden" name="pk" value="<?= htmlspecialchars($edit_data['id_transaksi']) ?>">
                    <input type="date" name="tanggal_transaksi" value="<?= htmlspecialchars($edit_data['tanggal_transaksi']) ?>" required>
                    <input type="number" step="0.01" min="0" name="jml_transaksi" value="<?= htmlspecialchars($edit_data['jml_transaksi']) ?>" required>
                    <input type="text" name="penerima" value="<?= htmlspecialchars($edit_data['penerima']) ?>" required>
                    <input type="text" name="pengirim" value="<?= htmlspecialchars($edit_data['pengirim']) ?>" required>
                    <select name="id_anggaran" required>
                        <?php foreach ($list_anggaran as $ag): ?>
                            <option value="<?= trim($ag['id_anggaran']) ?>" <?= trim($ag['id_anggaran']) == trim($edit_data['id_anggaran']) ? 'selected' : '' ?>>
                                <?= trim($ag['id_anggaran']) ?> - <?= htmlspecialchars($ag['sumber_dana']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-warning" type="submit" name="update">Update</button>
                    <a class="btn btn-cancel" href="?tab=transaksi">Batal</a>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Data Transaksi</h2>
            <div class="table-wrapper">
                <table>
                    <tr><th>ID</th><th>Tanggal</th><th>Jumlah</th><th>Penerima</th><th>Pengirim</th><th>Anggaran</th><th>Aksi</th></tr>
                    <?php
                    $res = pg_query($conn, "SELECT t.*, a.sumber_dana FROM transaksi t LEFT JOIN anggaran a ON t.id_anggaran = a.id_anggaran ORDER BY t.id_transaksi ASC");
                    while ($row = pg_fetch_assoc($res)):
                        $pk = trim($row['id_transaksi']);
                    ?>
                    <tr>
                        <td><span class="code-id"><?= htmlspecialchars($pk) ?></span></td>
                        <td><?= htmlspecialchars($row['tanggal_transaksi']) ?></td>
                        <td><strong>Rp <?= number_format($row['jml_transaksi'], 2, ',', '.') ?></strong></td>
                        <td><?= htmlspecialchars($row['penerima']) ?></td>
                        <td><?= htmlspecialchars($row['pengirim']) ?></td>
                        <td><?= htmlspecialchars(trim($row['id_anggaran']) . ' — ' . $row['sumber_dana']) ?></td>
                        <td>
                            <a class="action-edit" href="?tab=transaksi&edit=<?= urlencode($pk) ?>">Edit</a>
                            <a class="action-delete" href="?tab=transaksi&delete=<?= urlencode($pk) ?>" onclick="return confirm('Yakin hapus <?= htmlspecialchars($pk) ?>?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    <!-- ======================================================================= -->
    <!-- TAB 6: ASET                                                             -->
    <!-- ======================================================================= -->
    <?php elseif ($tab === 'aset'): ?>
        <div class="card">
            <h2>+ Tambah Data Aset</h2>
            <form class="form-grid" method="POST" action="?tab=aset">
                <input type="hidden" name="table" value="aset">
                <input type="text" value="Auto: <?= generateNextId($conn, 'aset', 'id_aset', 'AS', 2) ?>" readonly style="background:#e2e8f0; color:#475569; width:125px; font-weight:bold;">
                <input type="text" name="nama_aset" placeholder="Nama Aset" maxlength="100" required>
                <input type="number" name="jumlah" placeholder="Jumlah (> 0)" min="1" required>
                <select name="status_aset" required>
                    <option value="Sedia">Status: Sedia</option>
                    <option value="Tidak Sedia">Status: Tidak Sedia</option>
                </select>
                <select name="id_divisi" required>
                    <option value="">-- Pilih Divisi --</option>
                    <?php foreach ($list_divisi as $d): ?>
                        <option value="<?= trim($d['id_divisi']) ?>"><?= trim($d['id_divisi']) ?> - <?= htmlspecialchars($d['nama_divisi']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit" name="submit">Simpan</button>
            </form>
        </div>

        <?php if ($edit_data): ?>
            <div class="card card-edit">
                <h2>Edit Data Aset (<span class="code-id"><?= htmlspecialchars(trim($edit_data['id_aset'])) ?></span>)</h2>
                <form class="form-grid" method="POST" action="?tab=aset">
                    <input type="hidden" name="table" value="aset">
                    <input type="hidden" name="pk" value="<?= htmlspecialchars($edit_data['id_aset']) ?>">
                    <input type="text" name="nama_aset" value="<?= htmlspecialchars($edit_data['nama_aset']) ?>" required>
                    <input type="number" name="jumlah" value="<?= htmlspecialchars($edit_data['jumlah']) ?>" min="1" required>
                    <select name="status_aset" required>
                        <option value="Sedia" <?= trim($edit_data['status_aset']) === 'Sedia' ? 'selected' : '' ?>>Sedia</option>
                        <option value="Tidak Sedia" <?= trim($edit_data['status_aset']) === 'Tidak Sedia' ? 'selected' : '' ?>>Tidak Sedia</option>
                    </select>
                    <select name="id_divisi" required>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= trim($d['id_divisi']) ?>" <?= trim($d['id_divisi']) == trim($edit_data['id_divisi']) ? 'selected' : '' ?>>
                                <?= trim($d['id_divisi']) ?> - <?= htmlspecialchars($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-warning" type="submit" name="update">Update</button>
                    <a class="btn btn-cancel" href="?tab=aset">Batal</a>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Data Aset</h2>
            <div class="table-wrapper">
                <table>
                    <tr><th>ID Aset</th><th>Nama Aset</th><th>Jumlah</th><th>Status</th><th>Divisi</th><th>Aksi</th></tr>
                    <?php
                    $res = pg_query($conn, "SELECT a.*, d.nama_divisi FROM aset a LEFT JOIN divisi d ON a.id_divisi = d.id_divisi ORDER BY a.id_aset ASC");
                    while ($row = pg_fetch_assoc($res)):
                        $pk = trim($row['id_aset']);
                    ?>
                    <tr>
                        <td><span class="code-id"><?= htmlspecialchars($pk) ?></span></td>
                        <td><strong><?= htmlspecialchars($row['nama_aset']) ?></strong></td>
                        <td><?= htmlspecialchars($row['jumlah']) ?></td>
                        <td><?= renderBadge($row['status_aset']) ?></td>
                        <td><?= htmlspecialchars(trim($row['id_divisi']) . ' — ' . $row['nama_divisi']) ?></td>
                        <td>
                            <a class="action-edit" href="?tab=aset&edit=<?= urlencode($pk) ?>">Edit</a>
                            <a class="action-delete" href="?tab=aset&delete=<?= urlencode($pk) ?>" onclick="return confirm('Yakin hapus <?= htmlspecialchars($pk) ?>?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>

    <!-- ======================================================================= -->
    <!-- TAB 7: SURAT                                                            -->
    <!-- ======================================================================= -->
    <?php elseif ($tab === 'surat'): ?>
        <div class="card">
            <h2>+ Tambah Data Surat</h2>
            <form class="form-grid" method="POST" action="?tab=surat">
                <input type="hidden" name="table" value="surat">
                <input type="text" name="no_surat" placeholder="No Surat (cth: 026/HKOM/XI/2026)" maxlength="50" required>
                <input type="date" name="tanggal_dibuat" required>
                <input type="text" name="perihal" placeholder="Perihal Surat" maxlength="255" required>
                <input type="text" value="Approval Awal: No" readonly style="background:#e2e8f0; color:#475569; font-weight:bold;">
                <select name="jenis_surat" required>
                    <option value="Keluar">Jenis: Keluar</option>
                    <option value="Masuk">Jenis: Masuk</option>
                </select>
                <select name="id_divisi" required>
                    <option value="">-- Pilih Divisi --</option>
                    <?php foreach ($list_divisi as $d): ?>
                        <option value="<?= trim($d['id_divisi']) ?>"><?= trim($d['id_divisi']) ?> - <?= htmlspecialchars($d['nama_divisi']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" type="submit" name="submit">Simpan</button>
            </form>
        </div>

        <?php if ($edit_data): ?>
            <div class="card card-edit">
                <h2>Edit Data Surat (<span class="code-id"><?= htmlspecialchars($edit_data['no_surat']) ?></span>)</h2>
                <form class="form-grid" method="POST" action="?tab=surat">
                    <input type="hidden" name="table" value="surat">
                    <input type="hidden" name="pk" value="<?= htmlspecialchars($edit_data['no_surat']) ?>">
                    <input type="date" name="tanggal_dibuat" value="<?= htmlspecialchars($edit_data['tanggal_dibuat']) ?>" required>
                    <input type="text" name="perihal" value="<?= htmlspecialchars($edit_data['perihal']) ?>" required>
                    <select name="status_approval" required>
                        <?php foreach (['No', 'Acc'] as $sa): ?>
                            <option value="<?= $sa ?>" <?= $edit_data['status_approval'] === $sa ? 'selected' : '' ?>><?= $sa ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="jenis_surat" required>
                        <?php foreach (['Keluar', 'Masuk'] as $js): ?>
                            <option value="<?= $js ?>" <?= $edit_data['jenis_surat'] === $js ? 'selected' : '' ?>><?= $js ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="id_divisi" required>
                        <?php foreach ($list_divisi as $d): ?>
                            <option value="<?= trim($d['id_divisi']) ?>" <?= trim($d['id_divisi']) == trim($edit_data['id_divisi']) ? 'selected' : '' ?>>
                                <?= trim($d['id_divisi']) ?> - <?= htmlspecialchars($d['nama_divisi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-warning" type="submit" name="update">Update</button>
                    <a class="btn btn-cancel" href="?tab=surat">Batal</a>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Data Surat</h2>
            <div class="table-wrapper">
                <table>
                    <tr><th>No Surat</th><th>Tanggal</th><th>Perihal</th><th>Approval</th><th>Jenis</th><th>Divisi</th><th>Aksi</th></tr>
                    <?php
                    $res = pg_query($conn, "SELECT s.*, d.nama_divisi FROM surat s LEFT JOIN divisi d ON s.id_divisi = d.id_divisi ORDER BY s.tanggal_dibuat DESC");
                    while ($row = pg_fetch_assoc($res)):
                        $pk = $row['no_surat'];
                    ?>
                    <tr>
                        <td><span class="code-id"><?= htmlspecialchars($pk) ?></span></td>
                        <td><?= htmlspecialchars($row['tanggal_dibuat']) ?></td>
                        <td><strong><?= htmlspecialchars($row['perihal']) ?></strong></td>
                        <td><?= renderBadge($row['status_approval']) ?></td>
                        <td><?= renderBadge($row['jenis_surat']) ?></td>
                        <td><?= htmlspecialchars(trim($row['id_divisi']) . ' — ' . $row['nama_divisi']) ?></td>
                        <td>
                            <a class="action-edit" href="?tab=surat&edit=<?= urlencode($pk) ?>">Edit</a>
                            <a class="action-delete" href="?tab=surat&delete=<?= urlencode($pk) ?>" onclick="return confirm('Yakin hapus <?= htmlspecialchars($pk) ?>?');">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

</body>
</html>