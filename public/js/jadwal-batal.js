/* Dialog Batalkan Rapat — SIUPIN
   Alur: batalkan rapat -> kirim WA ke peserta satu per satu dari browser (tanpa queue/job).
   Penutupan dialog lewat [data-tutup] ditangani jadwal-rapat.js. */
(function () {
  'use strict';

  var dlg = document.getElementById('dlgBatal');
  var form = document.getElementById('formBatal');
  if (!dlg || !form) return;

  var $ = function (id) { return document.getElementById(id); };
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content
    || (form.querySelector('input[name="_token"]') || {}).value || '';

  var sedangKirim = false;

  function galat(pesan) { $('bGalat').textContent = pesan || ''; $('bGalat').hidden = !pesan; }
  function tidur(detik) { return new Promise(function (r) { setTimeout(r, detik * 1000); }); }
  function acak(a, b) { return a + Math.floor(Math.random() * (b - a + 1)); }

  function kunciDialog(kunci) {
    sedangKirim = kunci;
    $('bTutupX').hidden = kunci;
    $('bKembali').hidden = kunci;
  }

  // Buka dialog
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-batal]');
    if (!b) return;
    var draft = b.dataset.draft === '1';

    form.action = b.dataset.batal;
    $('bNama').textContent = b.dataset.nama || '';
    $('bJadwal').textContent = b.dataset.jadwal || '';
    $('bJumlah').textContent = b.dataset.jumlah || '0';
    $('bAlasan').value = '';

    $('bKirimWa').checked = !draft;
    $('bKirimWa').disabled = draft;
    $('bWaBaris').hidden = draft;
    $('bInfoDraft').hidden = !draft;

    galat('');
    $('bIsian').hidden = false;
    $('bProgres').hidden = true;
    $('bGagal').hidden = true;
    $('bGagal').textContent = '';
    $('bKirim').hidden = false;
    $('bKirim').disabled = false;
    $('bKirim').textContent = 'Ya, Batalkan Rapat';
    $('bSelesai').hidden = true;
    kunciDialog(false);

    dlg.showModal();
  });

  // Klik area gelap = tutup (kecuali sedang mengirim)
  dlg.addEventListener('click', function (e) { if (e.target === dlg && !sedangKirim) dlg.close(); });
  // Esc diblokir saat mengirim
  dlg.addEventListener('cancel', function (e) { if (sedangKirim) e.preventDefault(); });
  // Peringatan bila halaman ditinggalkan saat mengirim
  window.addEventListener('beforeunload', function (e) {
    if (sedangKirim) { e.preventDefault(); e.returnValue = ''; }
  });

  $('bSelesai').addEventListener('click', function () { window.location.reload(); });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    galat('');
    $('bKirim').disabled = true;
    $('bKirim').textContent = 'Memproses...';

    var alasan = $('bAlasan').value.trim();

    fetch(form.action, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: new FormData(form)
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) {
          var pesan = j.message || 'Terjadi kesalahan.';
          if (j.errors) pesan = Object.values(j.errors)[0][0];
          throw new Error(pesan);
        }
        return j;
      });
    }).then(function (j) {
      if (!j.penerima || !j.penerima.length) {
        window.location.reload();   // tidak ada WA yang perlu dikirim
        return;
      }
      return kirimBertahap(j, alasan);
    }).catch(function (er) {
      galat(er.message);
      $('bKirim').disabled = false;
      $('bKirim').textContent = 'Ya, Batalkan Rapat';
    });
  });

  async function kirimBertahap(j, alasan) {
    var daftar = j.penerima, total = daftar.length;
    var ok = 0, gagal = [];

    $('bIsian').hidden = true;
    $('bKirim').hidden = true;
    $('bProgres').hidden = false;
    $('bBar').max = total;
    $('bBar').value = 0;
    kunciDialog(true);

    for (var i = 0; i < total; i++) {
      $('bProgresTeks').textContent = 'Mengirim WhatsApp ' + (i + 1) + ' dari ' + total +
        ' (' + daftar[i].nama + ')... Jangan tutup halaman ini.';

      try {
        var r = await fetch(form.action + '-wa', {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
          body: JSON.stringify({ nomor: daftar[i].nomor, alasan_batal: alasan })
        });
        var h = await r.json().catch(function () { return {}; });
        if (r.ok && h.ok) ok++; else gagal.push(daftar[i].nama + (h.pesan ? ' — ' + h.pesan : ''));
      } catch (err) {
        gagal.push(daftar[i].nama + ' — gangguan jaringan');
      }

      $('bBar').value = i + 1;

      if (i < total - 1) {
        var jeda = acak(j.jeda[0], j.jeda[1]);
        if (j.per_batch > 0 && (i + 1) % j.per_batch === 0) jeda += j.jeda_batch;
        if (jeda > 0) await tidur(jeda);
      }
    }

    kunciDialog(false);
    $('bKembali').hidden = true;
    $('bProgresTeks').textContent = 'Pemberitahuan WA terkirim ke ' + ok + ' dari ' + total + ' peserta.' +
      (gagal.length ? ' Gagal: ' + gagal.length + ' peserta.' : '');

    if (gagal.length) {
      var ul = $('bGagal');
      ul.textContent = '';
      gagal.forEach(function (t) { var li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
      ul.hidden = false;
    }
    $('bSelesai').hidden = false;
  }
})();