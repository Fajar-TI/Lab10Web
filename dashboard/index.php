<?php $user = Auth::user(); ?>
<h2>Dashboard</h2>
<p>Selamat datang, <?= htmlspecialchars($user["nama"], ENT_QUOTES, "UTF-8") ?>.</p>
<p>Email: <?= htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8") ?></p>
<p>Role: <?= htmlspecialchars($user["role"], ENT_QUOTES, "UTF-8") ?></p>
<p>
    <a class="btn" href="<?= BASE_URL ?>/profil/index">Profil</a>
    <a class="btn" href="<?= BASE_URL ?>/artikel/index">Artikel</a>
    <?php if ($user["role"] === "admin"): ?>
        <a class="btn" href="<?= BASE_URL ?>/admin/kelola">Kelola Pengguna</a>
    <?php endif; ?>
    <a class="btn warn" href="<?= BASE_URL ?>/auth/logout">Logout</a>
</p>
