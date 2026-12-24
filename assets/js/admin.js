// ============================================================
// SeputarFranchise - Admin JS
// ============================================================

// IMAGE PREVIEW
function setupImagePreview(inputId, previewId, wrapId) {
  var input   = document.getElementById(inputId);
  var preview = document.getElementById(previewId);
  var wrap    = document.getElementById(wrapId);
  if (!input || !preview) return;
  input.addEventListener('change', function() {
    if (this.files && this.files[0]) {
      var reader = new FileReader();
      reader.onload = function(e) {
        preview.src = e.target.result;
        if (wrap) wrap.style.display = 'block';
      };
      reader.readAsDataURL(this.files[0]);
    }
  });
}

// DELETE CONFIRM
function confirmDelete(formId, name) {
  if (confirm('Hapus "' + name + '"?\nTindakan ini tidak dapat dibatalkan.')) {
    document.getElementById(formId).submit();
  }
}

// TABLE SEARCH
(function() {
  var input = document.getElementById('tableSearch');
  if (!input) return;
  input.addEventListener('input', function() {
    var q = this.value.toLowerCase();
    var table = document.querySelector('.admin-table tbody');
    if (!table) return;
    table.querySelectorAll('tr').forEach(function(row) {
      var text = row.textContent.toLowerCase();
      row.style.display = text.includes(q) ? '' : 'none';
    });
  });
})();

// AUTO SLUG (categories form)
(function() {
  var nameInput = document.getElementById('catName');
  var slugInput = document.getElementById('catSlug');
  if (!nameInput || !slugInput) return;
  nameInput.addEventListener('input', function() {
    var slug = this.value.toLowerCase().trim()
      .replace(/[^a-z0-9\s-]/g, '')
      .replace(/[\s-]+/g, '-')
      .replace(/^-+|-+$/g, '');
    slugInput.value = slug;
  });
})();

// SIDEBAR TOGGLE (mobile): labelled Menu button, backdrop and Escape close it, focus returns to the button.
(function() {
  var btn      = document.getElementById('sidebarToggle');
  var sidebar  = document.getElementById('adminSidebar');
  var backdrop = document.getElementById('sidebarBackdrop');
  if (!btn || !sidebar) return;
  function setOpen(open, returnFocus) {
    sidebar.classList.toggle('open', open);
    if (backdrop) backdrop.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { var first = sidebar.querySelector('a'); if (first) first.focus(); }
    else if (returnFocus) btn.focus();
  }
  btn.addEventListener('click', function() { setOpen(!sidebar.classList.contains('open')); });
  if (backdrop) backdrop.addEventListener('click', function() { setOpen(false, true); });
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) setOpen(false, true);
  });
})();
