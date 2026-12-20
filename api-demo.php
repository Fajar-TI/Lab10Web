<h2>Daftar Artikel dari API</h2>
<?php
$db = new Database();
$kategori = $db->get("kategori");
$login = Auth::check();
?>
<p>Data di bawah diambil dengan <code>fetch()</code> dari <code><?= e(BASE_URL) ?>/api/artikel.php</code>
   tanpa memuat ulang halaman.
   <?php if (!$login): ?>
       Anda belum login: membaca data bisa, tetapi mengirim data akan ditolak server (401).
   <?php endif; ?></p>

<div id="daftar-artikel" aria-live="polite"
     data-api="<?= e(BASE_URL) ?>/api/artikel.php"
     data-csrf="<?= e(Auth::csrfToken()) ?>"
     data-login="<?= $login ? '1' : '0' ?>">
    Data akan dimuat...
</div>

<h3 id="judul-form">Tambah Artikel (POST)</h3>
<form id="form-artikel">
    <table class="form-table">
        <tr><td><label for="judul">Judul</label></td>
            <td><input type="text" id="judul" name="judul" required></td></tr>
        <tr><td><label for="id_kategori">Kategori</label></td>
            <td><select id="id_kategori" name="id_kategori">
                <option value="">-- Tanpa kategori --</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int)$k["id"] ?>"><?= e($k["nama"]) ?></option>
                <?php endforeach; ?>
            </select></td></tr>
        <tr><td><label for="status">Status</label></td>
            <td><select id="status" name="status">
                <option value="draft">Draft</option>
                <option value="publish">Publish</option>
            </select></td></tr>
        <tr><td>Tag</td>
            <td>
                <?php foreach (["PHP", "MySQL", "OOP", "Web"] as $t): ?>
                    <label class="opt"><input type="checkbox" name="tag" value="<?= e($t) ?>"> <?= e($t) ?></label>
                <?php endforeach; ?>
            </td></tr>
        <tr><td><label for="isi">Isi</label></td>
            <td><textarea id="isi" name="isi" rows="4" required></textarea></td></tr>
        <tr><td colspan="2">
            <button type="submit" id="tombol-simpan">Simpan Artikel</button>
            <button type="button" id="tombol-batal" class="warn" hidden>Batal</button>
        </td></tr>
    </table>
</form>
<div id="pesan-api" aria-live="polite"></div>

<script src="<?= BASE_URL ?>/assets/js/artikel-api.js" defer></script>
