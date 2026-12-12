
document.querySelectorAll('.alert').forEach(function(el) {
  setTimeout(function() {
    el.style.transition = 'opacity .5s';
    el.style.opacity    = '0';
    setTimeout(function() { el.remove(); }, 500);
  }, 4000);
});

/* ── Konfirmasi hapus / aksi kritis ── */
document.querySelectorAll('[data-confirm]').forEach(function(el) {
  el.addEventListener('click', function(e) {
    var msg = el.getAttribute('data-confirm') || 'Yakin ingin melanjutkan?';
    if (!confirm(msg)) e.preventDefault();
  });
});

/* ── Toggle show/hide password ── */
document.querySelectorAll('[data-toggle-pw]').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var target = document.querySelector(btn.getAttribute('data-toggle-pw'));
    if (!target) return;
    var isHide = target.type === 'password';
    target.type = isHide ? 'text' : 'password';
    var icon = btn.querySelector('i');
    if (icon) {
      icon.className = isHide ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    }
  });
});

/* ── Topbar judul ikut nama halaman ── */
(function() {
  var el = document.getElementById('page-title');
  if (!el) return;
  var active = document.querySelector('.menu-item.active');
  if (active) el.textContent = active.textContent.trim();
})();

/* ── Format angka rupiah di input ── */
document.querySelectorAll('[data-rupiah]').forEach(function(input) {
  input.addEventListener('input', function() {
    var raw = this.value.replace(/\D/g,'');
    this.value = raw ? parseInt(raw).toLocaleString('id-ID') : '';
  });
});

/* ── Highlight baris tabel saat diklik ── */
document.querySelectorAll('.table-wrap tbody tr').forEach(function(tr) {
  tr.style.cursor = 'default';
});

/* ── Print helper: sembunyikan sidebar saat print ── */
window.addEventListener('beforeprint', function() {
  document.querySelector('.sidebar') && (document.querySelector('.sidebar').style.display='none');
  document.querySelector('.main-content') && (document.querySelector('.main-content').style.marginLeft='0');
});
window.addEventListener('afterprint', function() {
  document.querySelector('.sidebar') && (document.querySelector('.sidebar').style.display='');
  document.querySelector('.main-content') && (document.querySelector('.main-content').style.marginLeft='');
});

/* ── Konfirmasi sebelum meninggalkan form yang sudah diisi ── */
(function() {
  var formEdited = false;
  var forms = document.querySelectorAll('form');
  forms.forEach(function(form) {
    form.querySelectorAll('input,select,textarea').forEach(function(el) {
      el.addEventListener('change', function() { formEdited = true; });
    });
    form.addEventListener('submit', function() { formEdited = false; });
  });
  window.addEventListener('beforeunload', function(e) {
    if (formEdited) {
      e.preventDefault();
      e.returnValue = '';
    }
  });
})();
