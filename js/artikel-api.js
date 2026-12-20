/**
 * Praktikum 12 - Fetch API (AJAX) untuk resource artikel.
 * Konfigurasi dibaca dari atribut data-* pada #daftar-artikel (diisi oleh PHP):
 *   data-api   alamat endpoint, data-csrf token CSRF, data-login 1 jika sudah login.
 */
(function () {
  'use strict';

  const container = document.getElementById('daftar-artikel');
  if (!container) return;

  const API = container.dataset.api;
  const CSRF = container.dataset.csrf || '';
  const LOGIN = container.dataset.login === '1';

  const form = document.getElementById('form-artikel');
  const pesan = document.getElementById('pesan-api');
  const tombolSimpan = document.getElementById('tombol-simpan');
  const tombolBatal = document.getElementById('tombol-batal');
  const judulForm = document.getElementById('judul-form');

  let editId = null; // null = mode tambah (POST), angka = mode ubah (PUT)

  /** Pembungkus fetch: memeriksa response.ok dan success, melempar Error jika gagal. */
  async function request(method, url, body) {
    const options = {
      method: method,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    };
    if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }
    if (method !== 'GET') {
      options.headers['X-CSRF-Token'] = CSRF;
    }

    const response = await fetch(url, options);

    let result = null;
    try {
      result = await response.json();
    } catch (e) {
      throw new Error('Respons server bukan JSON (HTTP ' + response.status + ')');
    }
    if (!response.ok || !result.success) {
      let teks = result.message || 'HTTP ' + response.status;
      if (result.errors) teks += ': ' + Object.values(result.errors).join(' ');
      throw new Error(teks);
    }
    return result;
  }

  function tampilPesan(teks, error) {
    pesan.textContent = teks;
    pesan.className = error ? 'alert err' : 'alert ok';
  }

  function buatItem(artikel) {
    const item = document.createElement('article');
    item.className = 'artikel-item';

    const judul = document.createElement('h3');
    judul.textContent = artikel.judul;           // textContent: HTML tidak dieksekusi

    const meta = document.createElement('p');
    meta.className = 'meta';
    const bagian = [artikel.kategori || 'Tanpa kategori', artikel.status];
    if (artikel.tag.length) bagian.push(artikel.tag.join(', '));
    meta.textContent = bagian.join(' | ');

    const isi = document.createElement('p');
    isi.className = 'isi';
    isi.textContent = artikel.isi;

    item.append(judul, meta, isi);

    if (LOGIN) {
      const aksi = document.createElement('p');
      const ubah = document.createElement('button');
      ubah.type = 'button';
      ubah.textContent = 'Ubah';
      ubah.addEventListener('click', () => mulaiUbah(artikel));
      const hapus = document.createElement('button');
      hapus.type = 'button';
      hapus.className = 'warn';
      hapus.textContent = 'Hapus';
      hapus.addEventListener('click', () => hapusArtikel(artikel));
      aksi.append(ubah, ' ', hapus);
      item.appendChild(aksi);
    }
    return item;
  }

  /** GET: ambil daftar artikel dan tampilkan (loading, kosong, error). */
  async function loadArtikel() {
    container.textContent = 'Memuat data...';
    try {
      const result = await request('GET', API);
      container.replaceChildren();
      if (result.data.length === 0) {
        container.textContent = 'Belum ada artikel.';
        return;
      }
      result.data.forEach((artikel) => container.appendChild(buatItem(artikel)));
    } catch (error) {
      container.textContent = 'Gagal memuat data: ' + error.message;
      console.error(error);
    }
  }

  function dataForm() {
    const tag = Array.from(form.querySelectorAll('input[name="tag"]:checked')).map((el) => el.value);
    const kategori = form.elements['id_kategori'].value;
    return {
      judul: form.elements['judul'].value.trim(),
      isi: form.elements['isi'].value.trim(),
      id_kategori: kategori === '' ? null : Number(kategori),
      status: form.elements['status'].value,
      tag: tag
    };
  }

  function resetForm() {
    form.reset();
    editId = null;
    judulForm.textContent = 'Tambah Artikel (POST)';
    tombolSimpan.textContent = 'Simpan Artikel';
    tombolBatal.hidden = true;
  }

  function mulaiUbah(artikel) {
    editId = artikel.id;
    form.elements['judul'].value = artikel.judul;
    form.elements['isi'].value = artikel.isi;
    form.elements['id_kategori'].value = artikel.id_kategori === null ? '' : String(artikel.id_kategori);
    form.elements['status'].value = artikel.status;
    form.querySelectorAll('input[name="tag"]').forEach((el) => {
      el.checked = artikel.tag.includes(el.value);
    });
    judulForm.textContent = 'Ubah Artikel #' + artikel.id + ' (PUT)';
    tombolSimpan.textContent = 'Simpan Perubahan';
    tombolBatal.hidden = false;
    form.scrollIntoView({ behavior: 'smooth' });
  }

  /** DELETE: hapus artikel setelah konfirmasi. */
  async function hapusArtikel(artikel) {
    if (!window.confirm('Hapus artikel "' + artikel.judul + '"?')) return;
    tampilPesan('Menghapus data...', false);
    try {
      const result = await request('DELETE', API + '?id=' + encodeURIComponent(artikel.id));
      tampilPesan(result.message, false);
      if (editId === artikel.id) resetForm();
      await loadArtikel();
    } catch (error) {
      tampilPesan('Gagal: ' + error.message, true);
    }
  }

  /** POST (tambah) atau PUT (ubah) tanpa reload halaman. */
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    tampilPesan('Mengirim data...', false);
    tombolSimpan.disabled = true;
    try {
      const payload = dataForm();
      const result = editId === null
        ? await request('POST', API, payload)
        : await request('PUT', API + '?id=' + encodeURIComponent(editId), payload);
      tampilPesan(result.message, false);
      resetForm();
      await loadArtikel();
    } catch (error) {
      tampilPesan('Gagal: ' + error.message, true);
    } finally {
      tombolSimpan.disabled = false;
    }
  });

  tombolBatal.addEventListener('click', () => {
    resetForm();
    tampilPesan('Perubahan dibatalkan.', false);
  });

  // Dengan atribut defer, DOM sudah siap saat skrip berjalan; jika tidak, tunggu DOMContentLoaded.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadArtikel);
  } else {
    loadArtikel();
  }
})();
