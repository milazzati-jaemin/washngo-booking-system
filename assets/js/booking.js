(function () {
  var page = document.body.dataset.page;

  function toast(msg) {
    var t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t._h);
    t._h = setTimeout(function () { t.classList.remove('show'); }, 2200);
  }

  // ---------- DASHBOARD ----------
  if (page === 'dashboard') {
    // tukar masa -> muat semula status mesin
    document.getElementById('time').addEventListener('change', function () {
      document.getElementById('timeForm').submit();
    });
    // mesin occupied / unavailable tak boleh ditempah
    document.querySelectorAll('.machine[data-unavailable]').forEach(function (b) {
      b.addEventListener('click', function () {
        toast('Machine ' + b.querySelector('strong').textContent + ' ' + b.dataset.unavailable.toLowerCase() + ' at this time.');
      });
    });
  }

  // ---------- BOOKING ----------
  if (page === 'booking') {
    var form = document.getElementById('bookingForm');
    if (!form) return;
    var input = document.getElementById('receipt');
    var upload = document.getElementById('uploadBtn');
    var nameEl = document.getElementById('fileName');
    var errEl = document.getElementById('error');
    var confirmBtn = document.getElementById('confirmBtn');
    var MAX = 2 * 1024 * 1024;

    function showError(msg) { errEl.textContent = msg; }

    // Upload Receipt
    upload.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () {
      showError('');
      var f = input.files[0];
      if (!f) { nameEl.textContent = 'No receipt has been selected.'; upload.textContent = 'Upload Receipt'; return; }
      var ok = /\.(jpe?g|png|pdf)$/i.test(f.name);
      if (!ok || f.size > MAX) {
        input.value = '';
        nameEl.textContent = 'No receipt has been selected.';
        upload.textContent = 'Upload Receipt';
        showError('Receipt must be upload in JPG, PNG or PDF format and it should not be more than 2MB.');
        return;
      }
      nameEl.textContent = f.name;
      upload.textContent = 'Change receipt';
    });

    // Confirm Booking
    form.addEventListener('submit', function (ev) {
      if (!input.files.length) {
        ev.preventDefault();
        showError('Please upload the receipt beforehand.');
        upload.focus();
        return;
      }
      confirmBtn.disabled = true;
      confirmBtn.textContent = 'Sending...';
    });

    // Cancel: tanya jika resit sudah dipilih
    document.getElementById('cancelBtn').addEventListener('click', function (ev) {
      if (input.files.length && !window.confirm('Cancel this booking?')) ev.preventDefault();
    });
  }
})();
