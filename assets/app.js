/* Potluck: small progressive enhancements. Every page still works without JS,
   except QR code drawing on the admin pages. */
(function () {
  'use strict';

  /* ---- QR codes: <div data-qr="https://..."> ---- */
  if (typeof qrcode === 'function') {
    document.querySelectorAll('[data-qr]').forEach(function (el) {
      var qr = qrcode(0, 'M');
      qr.addData(el.getAttribute('data-qr'));
      qr.make();
      el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    });
  }

  /* ---- Copy buttons next to a read-only input ---- */
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = btn.parentElement.querySelector('input');
      input.select();
      var done = function () { btn.textContent = 'Copied!'; setTimeout(function () { btn.textContent = 'Copy'; }, 1500); };
      if (navigator.clipboard) { navigator.clipboard.writeText(input.value).then(done, function () { document.execCommand('copy'); done(); }); }
      else { document.execCommand('copy'); done(); }
    });
  });

  /* ---- Confirm before destructive forms ---- */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault();
    });
  });

  /* ---- Event page allergen / diet filters ---- */
  var cards = document.querySelectorAll('#items .card');
  if (cards.length) {
    var noMatch = document.getElementById('no-match');
    var shown = document.getElementById('shown-count');
    var checked = function (kind) {
      return Array.prototype.map.call(document.querySelectorAll('[data-filter="' + kind + '"]:checked'), function (i) { return i.value; });
    };
    var apply = function () {
      var avoid = checked('avoid'), need = checked('need'), n = 0;
      cards.forEach(function (c) {
        var contains = (c.dataset.contains || '').split(' ');
        var suitable = (c.dataset.suitable || '').split(' ');
        var ok = !avoid.some(function (a) { return contains.indexOf(a) !== -1; }) &&
                 need.every(function (d) { return suitable.indexOf(d) !== -1; });
        c.hidden = !ok;
        if (ok) n++;
      });
      noMatch.hidden = n > 0;
      shown.textContent = n;
    };
    document.querySelectorAll('[data-filter]').forEach(function (i) { i.addEventListener('change', apply); });
  }

  /* ---- Shrink photos in the browser before upload ----
     Phone photos are often 4-10 MB. Resizing here keeps uploads fast on venue
     Wi-Fi and under PHP's upload limits, and bakes in the photo's rotation.
     If anything fails, the original file is uploaded and the server copes. */
  document.querySelectorAll('input[type=file][data-resize]').forEach(function (input) {
    var form = input.form;
    var maxPx = parseInt(form.getAttribute('data-max-px'), 10) || 1600;
    var preview = input.nextElementSibling && input.nextElementSibling.classList.contains('preview') ? input.nextElementSibling : null;
    var submit = form.querySelector('button[type=submit]');

    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) { if (preview) preview.hidden = true; return; }
      submit.disabled = true;
      var label = submit.textContent;
      submit.textContent = 'Preparing photo…';
      shrink(file, maxPx).then(function (small) {
        if (small !== file && window.DataTransfer) {
          try { var dt = new DataTransfer(); dt.items.add(small); input.files = dt.files; } catch (e) { /* keep original */ }
        }
        if (preview) { preview.src = URL.createObjectURL(input.files[0]); preview.hidden = false; }
      }).finally(function () {
        submit.disabled = false;
        submit.textContent = label;
      });
    });
  });

  function shrink(file, maxPx) {
    if (!/^image\/(jpeg|png|webp|heic|heif)$/.test(file.type) || !window.createImageBitmap) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
      var scale = Math.min(1, maxPx / Math.max(bmp.width, bmp.height));
      if (scale === 1 && file.size < 1500000 && file.type === 'image/jpeg') return file;
      var c = document.createElement('canvas');
      c.width = Math.round(bmp.width * scale);
      c.height = Math.round(bmp.height * scale);
      var ctx = c.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, c.width, c.height);
      ctx.drawImage(bmp, 0, 0, c.width, c.height);
      return new Promise(function (resolve) {
        c.toBlob(function (blob) {
          resolve(blob ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file);
        }, 'image/jpeg', 0.85);
      });
    }).catch(function () { return file; });
  }
})();
