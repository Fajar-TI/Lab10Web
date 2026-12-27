<h2>Daftar Kategori</h2>
<?php
$db   = new Database();
$rows = $db->get("kategori");
?>
<?php if (Auth::check()): ?>
<p><a class="btn" href="<?= BASE_URL ?>/kategori/tambah">Tambah Kategori</a></p>
<?php endif; ?>
<table>
    <tr><th>No</th><th>Nama</th><th>Aksi</th></tr>
    <?php if (!$rows): ?><tr><td colspan="3">Belum ada kategori.</td></tr><?php endif; ?>
    <?php foreach (array_reverse($rows) as $i => $r): ?>
    <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($r["nama"]) ?></td>
        <td>
            <?php if (Auth::check()): ?>
            <a class="btn" href="<?= BASE_URL ?>/kategori/ubah?id=<?= (int)$r["id"] ?>">Ubah</a>
            <form class="inline" method="post" action="<?= BASE_URL ?>/kategori/hapus"
                  onsubmit="return confirm('Hapus kategori ini?');">
                <input type="hidden" name="id" value="<?= (int)$r["id"] ?>">
                <?= Auth::csrfField() ?>
                <button class="btn warn" type="submit">Hapus</button>
            </form>
            <?php else: ?>-<?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
