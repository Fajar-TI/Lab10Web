<h2>Daftar Semua Artikel (tanpa paginasi)</h2>
<p class="catatan">Halaman pembanding untuk audit performa Praktikum 13: seluruh data dimuat sekaligus.
   Versi dengan pagination dan pencarian ada di <a href="<?= BASE_URL ?>/artikel/index">Daftar Artikel</a>.</p>
<?php
$db = new Database();
$rows = $db->fetchAll(
    "SELECT a.id, a.judul, a.status, a.tag, k.nama AS kategori
     FROM artikel a LEFT JOIN kategori k ON k.id = a.id_kategori
     ORDER BY a.id DESC"
);
?>
<?php if (Auth::check()): ?>
<p><a class="btn" href="<?= BASE_URL ?>/artikel/tambah">Tambah Artikel</a></p>
<?php endif; ?>
<table>
    <tr><th>No</th><th>Judul</th><th>Kategori</th><th>Status</th><th>Tag</th><th>Aksi</th></tr>
    <?php if (!$rows): ?>
        <tr><td colspan="6">Belum ada artikel.</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($r["judul"]) ?></td>
        <td><?= e($r["kategori"] ?? "-") ?></td>
        <td><?= e($r["status"]) ?></td>
        <td><?= e($r["tag"]) ?></td>
        <td>
            <?php if (Auth::check()): ?>
            <a class="btn" href="<?= BASE_URL ?>/artikel/ubah?id=<?= (int)$r["id"] ?>">Ubah</a>
            <form class="inline" method="post" action="<?= BASE_URL ?>/artikel/hapus"
                  onsubmit="return confirm('Hapus artikel ini?');">
                <input type="hidden" name="id" value="<?= (int)$r["id"] ?>">
                <?= Auth::csrfField() ?>
                <button class="btn warn" type="submit">Hapus</button>
            </form>
            <?php else: ?>-<?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
