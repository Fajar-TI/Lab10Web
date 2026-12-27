/**
 * Praktikum 13 - Daftar artikel dengan pagination dan pencarian (Fetch/AJAX).
 * Konfigurasi dibaca dari atribut data-* pada #artikel-app (diisi oleh PHP):
 *   data-api, data-base, data-csrf, data-login
 */
(function () {
  'use strict';

  const app = document.getElementById('artikel-app');
  if (!app) return;

  const API = app.dataset.api;
  const BASE = app.dataset.base;
  const CSRF = app.dataset.csrf || '';
  const LOGIN = app.dataset.login === '1';

  const keywordInput = document.getElementById('keyword');
  const urutSelect = document.getElementById('urut');
  const perPageSelect = document.getElementById('per-page');
  const listContainer = document.getElementById('article-list');
  const paginationContainer = document.getElementById('pagination');
  const statusElement = document.getElementById('status');

  let currentPage = 1;
  let debounceTimer = null;
  let requestSeq = 0; // penanda request terbaru agar respons lama diabaikan

  /** Mengambil data halaman tertentu dari API lalu menampilkannya. */
  async function loadArticles(page = 1) {
    currentPage = page;
    const seq = ++requestSeq;
    statusElement.textContent = 'Memuat data...';

    const params = new URLSearchParams({
      q: keywordInput.value.trim(),
      page: String(currentPage),
      per_page: perPageSelect.value,
      urut: urutSelect.value
    });

    try {
      const response = await fetch(API + '?' + params.toString(), {
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
      });

      let result = null;
      try { result = await response.json(); } catch (e) { /* bukan JSON */ }

      if (!response.ok) {
        throw new Error((result && result.message) || 'HTTP ' + response.status);
      }
      if (!result || !result.success) {
        throw new Error((result && result.message) || 'Permintaan gagal');
      }
      if (seq !== requestSeq) return; // sudah ada request yang lebih baru

      currentPage = result.pagination.current_page; // server dapat menyesuaikan halaman
      renderArticles(result.data);
      renderPagination(result.pagination);
      statusElement.textContent = result.pagination.total + ' data ditemukan.';
    } catch (error) {
      if (seq !== requestSeq) return;
      listContainer.textContent = 'Data gagal dimuat.';
      paginationContainer.replaceChildren();
      statusElement.textContent = 'Terjadi kesalahan saat mengambil data.';
      console.error(error);
    }
  }

  function buatTombolHapus(item) {
    const form = document.createElement('form');
    form.method = 'post';
    form.action = BASE + '/artikel/hapus';
    form.className = 'inline';
    form.addEventListener('submit', (event) => {
      if (!window.confirm('Hapus artikel "' + item.judul + '"?')) event.preventDefault();
    });

    const id = document.createElement('input');
    id.type = 'hidden'; id.name = 'id'; id.value = String(item.id);
    const token = document.createElement('input');
    token.type = 'hidden'; token.name = 'csrf_token'; token.value = CSRF;
    const tombol = document.createElement('button');
    tombol.type = 'submit'; tombol.className = 'btn warn'; tombol.textContent = 'Hapus';

    form.append(id, token, tombol);
    return form;
  }

  function renderArticles(items) {
    listContainer.replaceChildren();
    if (items.length === 0) {
      listContainer.textContent = 'Data tidak ditemukan.';
      return;
    }
    items.forEach((item) => {
      const article = document.createElement('article');
      article.className = 'artikel-item';

      const title = document.createElement('h3');
      const meta = document.createElement('p');
      const excerpt = document.createElement('p');

      // textContent mencegah data dari server diperlakukan sebagai HTML.
      title.textContent = item.judul;
      const bagian = [item.kategori || 'Tanpa kategori', item.status];
      if (item.tag.length) bagian.push(item.tag.join(', '));
      meta.className = 'meta';
      meta.textContent = bagian.join(' | ');
      excerpt.className = 'isi';
      excerpt.textContent = item.terpotong ? item.isi + '...' : item.isi;

      article.append(title, meta, excerpt);

      if (LOGIN) {
        const aksi = document.createElement('p');
        const ubah = document.createElement('a');
        ubah.className = 'btn';
        ubah.href = BASE + '/artikel/ubah?id=' + encodeURIComponent(item.id);
        ubah.textContent = 'Ubah';
        aksi.append(ubah, ' ', buatTombolHapus(item));
        article.append(aksi);
      }
      listContainer.append(article);
    });
  }

  function buatTombol(teks, halaman, opsi = {}) {
    const tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.textContent = teks;
    tombol.disabled = !!opsi.nonaktif;
    if (opsi.aktif) {
      tombol.className = 'aktif';
      tombol.setAttribute('aria-current', 'page');
    }
    tombol.addEventListener('click', () => loadArticles(halaman));
    return tombol;
  }

  /** Daftar nomor halaman: pertama, terakhir, dan beberapa di sekitar halaman aktif. */
  function nomorHalaman(sekarang, total) {
    const nomor = [];
    for (let i = 1; i <= total; i++) {
      if (i === 1 || i === total || Math.abs(i - sekarang) <= 2) nomor.push(i);
    }
    return nomor;
  }

  function renderPagination(info) {
    paginationContainer.replaceChildren();
    if (info.total_pages <= 1) return;

    paginationContainer.append(
      buatTombol('Sebelumnya', info.current_page - 1, { nonaktif: info.current_page <= 1 })
    );

    let terakhir = 0;
    nomorHalaman(info.current_page, info.total_pages).forEach((n) => {
      if (n - terakhir > 1) {
        const titik = document.createElement('span');
        titik.textContent = '...';
        paginationContainer.append(titik);
      }
      paginationContainer.append(buatTombol(String(n), n, { aktif: n === info.current_page }));
      terakhir = n;
    });

    paginationContainer.append(
      buatTombol('Berikutnya', info.current_page + 1, { nonaktif: info.current_page >= info.total_pages })
    );

    const label = document.createElement('span');
    label.className = 'label-halaman';
    label.textContent = ' Halaman ' + info.current_page + ' dari ' + info.total_pages;
    paginationContainer.append(label);
  }

  // Kata kunci baru selalu dimulai dari halaman 1, setelah jeda 350 ms (debounce).
  keywordInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => loadArticles(1), 350);
  });
  urutSelect.addEventListener('change', () => loadArticles(1));
  perPageSelect.addEventListener('change', () => loadArticles(1));

  // Muat data awal.
  loadArticles(1);
})();
