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
  var busy = 0; // photos still being prepared, across all inputs on the page

  function setBusy(form, delta) {
    var submit = form.querySelector('button[type=submit]');
    if (!submit) return;
    if (!submit.dataset.label) submit.dataset.label = submit.textContent;
    busy += delta;
    submit.disabled = busy > 0;
    submit.textContent = busy > 0 ? 'Preparing photos…' : submit.dataset.label;
  }

  function wireResize(input) {
    var form = input.form;
    var maxPx = parseInt(form.getAttribute('data-max-px'), 10) || 1600;
    var previews = input.nextElementSibling && input.nextElementSibling.classList.contains('previews') ? input.nextElementSibling : null;

    input.addEventListener('change', function () {
      var files = Array.prototype.slice.call(input.files || []);
      if (previews) previews.innerHTML = '';
      if (!files.length) { input.dispatchEvent(new CustomEvent('photos-ready')); return; }
      setBusy(form, 1);
      Promise.all(files.map(function (f) { return shrink(f, maxPx); })).then(function (smalls) {
        var changed = smalls.some(function (f, i) { return f !== files[i]; });
        if (changed && window.DataTransfer) {
          try {
            var dt = new DataTransfer();
            smalls.forEach(function (f) { dt.items.add(f); });
            input.files = dt.files;
          } catch (e) { /* keep originals */ }
        }
        if (previews) {
          Array.prototype.forEach.call(input.files, function (f) {
            var img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.alt = '';
            previews.appendChild(img);
          });
        }
      }).finally(function () {
        setBusy(form, -1);
        input.dispatchEvent(new CustomEvent('photos-ready'));
      });
    });
  }

  document.querySelectorAll('input[type=file][data-resize]').forEach(wireResize);

  /* ---- Several ingredient photos ----
     A phone camera takes one picture per tap, and picking a file again would
     replace the first. So once a picture is chosen, add another empty picker
     below it, until the limit is reached. Each picker also accepts several
     files at once from the photo library. */
  document.querySelectorAll('.multi-upload').forEach(function (box) {
    var max = parseInt(box.getAttribute('data-max'), 10) || 6;
    var status = box.parentElement.querySelector('.multi-upload-status');
    var form = box.closest('form');

    var kept = function () {
      var existing = parseInt(box.getAttribute('data-existing'), 10) || 0;
      var removing = form.querySelectorAll('input[name="remove_labels[]"]:checked').length;
      return existing - removing;
    };
    var chosen = function () {
      return Array.prototype.reduce.call(box.querySelectorAll('input[type=file]'), function (n, i) { return n + i.files.length; }, 0);
    };

    var update = function () {
      var room = max - kept();
      var n = chosen();
      var slots = box.querySelectorAll('.upload-slot');
      var last = slots[slots.length - 1].querySelector('input');

      // Drop extra empty pickers (e.g. after a selection was cleared).
      Array.prototype.forEach.call(slots, function (slot) {
        var inp = slot.querySelector('input');
        if (inp !== last && !inp.files.length) slot.remove();
      });

      if (last.files.length && n < room) {
        var slot = document.createElement('div');
        slot.className = 'upload-slot';
        slot.innerHTML = '<span class="small">Add another photo:</span>' +
          '<input type="file" name="label_photos[]" accept="image/*" multiple data-resize><div class="previews"></div>';
        box.appendChild(slot);
        var inp = slot.querySelector('input');
        wireResize(inp);
        inp.addEventListener('photos-ready', update);
      }

      if (n > room) {
        status.textContent = 'You can have ' + max + ' ingredient photos in total, so only the first ' + Math.max(room, 0) + ' of these will be added.';
      } else if (room <= 0) {
        status.textContent = "That's the limit of " + max + ' ingredient photos. Remove one to add another.';
      } else {
        status.textContent = '';
      }
    };

    box.querySelectorAll('input[type=file]').forEach(function (inp) { inp.addEventListener('photos-ready', update); });
    form.querySelectorAll('input[name="remove_labels[]"]').forEach(function (c) { c.addEventListener('change', update); });
    update();
  });

  /* ---- Label sheet: download the QR codes alone as a .zip ----
     Built entirely in the browser: the same QR library draws each code to a
     PNG (canvas) or SVG string, and a tiny ZIP writer bundles them. This
     keeps the server free of image and zip extensions. */
  var dl = document.getElementById('qr-download');
  if (dl && typeof qrcode === 'function') {
    var btn = document.getElementById('qr-download-btn');
    var status = document.getElementById('qr-download-status');

    var run = function () {
      var format = document.getElementById('qr-format').value;
      var codes = document.querySelectorAll('.sheet [data-qr][data-id]');
      btn.disabled = true;
      status.textContent = 'Building ' + codes.length + ' images…';
      var csv = 'id,url\r\n';
      var jobs = Array.prototype.map.call(codes, function (el) {
        var id = el.getAttribute('data-id'), url = el.getAttribute('data-qr');
        csv += id + ',' + url + '\r\n';
        return qrFile(url, format).then(function (data) {
          return { name: id + (format === 'svg' ? '.svg' : '.png'), data: data };
        });
      });
      Promise.all(jobs).then(function (files) {
        files.push({ name: 'urls.csv', data: new TextEncoder().encode(csv) });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(makeZip(files));
        a.download = dl.getAttribute('data-filename');
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 10000);
        status.textContent = 'Downloaded ' + codes.length + ' QR codes.';
      }).catch(function () {
        status.textContent = 'Something went wrong building the images. Try another format or browser.';
      }).finally(function () { btn.disabled = false; });
    };

    btn.addEventListener('click', run);
    if (dl.getAttribute('data-autostart')) run();
  }

  /** One QR code as file bytes: PNG at the given pixel size, or SVG. Includes
      the standard 4-module white border scanners need, and no text. */
  function qrFile(url, format) {
    var qr = qrcode(0, 'M');
    qr.addData(url);
    qr.make();
    var n = qr.getModuleCount(), quiet = 4, total = n + quiet * 2;

    if (format === 'svg') {
      var path = '';
      for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) {
        if (qr.isDark(r, c)) path += 'M' + (c + quiet) + ' ' + (r + quiet) + 'h1v1h-1z';
      }
      var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' + total * 10 + '" height="' + total * 10 + '" viewBox="0 0 ' + total + ' ' + total + '" shape-rendering="crispEdges">' +
        '<rect width="100%" height="100%" fill="#fff"/><path d="' + path + '" fill="#000"/></svg>';
      return Promise.resolve(new TextEncoder().encode(svg));
    }

    // Whole pixels per module keep edges sharp; the image may come out slightly
    // smaller than requested rather than blurry.
    var target = parseInt(format.split('-')[1], 10) || 600;
    var cell = Math.max(1, Math.floor(target / total));
    var canvas = document.createElement('canvas');
    canvas.width = canvas.height = cell * total;
    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#000';
    for (var y = 0; y < n; y++) for (var x = 0; x < n; x++) {
      if (qr.isDark(y, x)) ctx.fillRect((x + quiet) * cell, (y + quiet) * cell, cell, cell);
    }
    return new Promise(function (resolve, reject) {
      canvas.toBlob(function (blob) {
        if (!blob) return reject(new Error('PNG encoding failed'));
        blob.arrayBuffer().then(function (buf) { resolve(new Uint8Array(buf)); }, reject);
      }, 'image/png');
    });
  }

  /** Minimal ZIP writer ("stored", no compression: PNGs are already compressed). */
  function makeZip(files) {
    var crcTable = [];
    for (var i = 0; i < 256; i++) {
      var k = i;
      for (var j = 0; j < 8; j++) k = k & 1 ? 0xEDB88320 ^ (k >>> 1) : k >>> 1;
      crcTable[i] = k >>> 0;
    }
    var crc32 = function (data) {
      var c = 0xFFFFFFFF;
      for (var i = 0; i < data.length; i++) c = crcTable[(c ^ data[i]) & 0xFF] ^ (c >>> 8);
      return (c ^ 0xFFFFFFFF) >>> 0;
    };
    var now = new Date();
    var dosTime = (now.getHours() << 11) | (now.getMinutes() << 5) | (now.getSeconds() >> 1);
    var dosDate = ((now.getFullYear() - 1980) << 9) | ((now.getMonth() + 1) << 5) | now.getDate();
    var enc = new TextEncoder(), parts = [], central = [], offset = 0;

    files.forEach(function (f) {
      var name = enc.encode(f.name), crc = crc32(f.data), size = f.data.length;
      var local = new DataView(new ArrayBuffer(30));
      local.setUint32(0, 0x04034b50, true);
      local.setUint16(4, 20, true);        // version needed
      local.setUint16(6, 0x0800, true);    // UTF-8 names
      local.setUint16(8, 0, true);         // stored
      local.setUint16(10, dosTime, true);
      local.setUint16(12, dosDate, true);
      local.setUint32(14, crc, true);
      local.setUint32(18, size, true);
      local.setUint32(22, size, true);
      local.setUint16(26, name.length, true);
      local.setUint16(28, 0, true);
      parts.push(local.buffer, name, f.data);

      var cen = new DataView(new ArrayBuffer(46));
      cen.setUint32(0, 0x02014b50, true);
      cen.setUint16(4, 20, true);          // version made by
      cen.setUint16(6, 20, true);          // version needed
      cen.setUint16(8, 0x0800, true);
      cen.setUint16(10, 0, true);
      cen.setUint16(12, dosTime, true);
      cen.setUint16(14, dosDate, true);
      cen.setUint32(16, crc, true);
      cen.setUint32(20, size, true);
      cen.setUint32(24, size, true);
      cen.setUint16(28, name.length, true);
      // extra, comment, disk, internal attrs, external attrs: all zero
      cen.setUint32(42, offset, true);
      central.push(cen.buffer, name);
      offset += 30 + name.length + size;
    });

    var centralSize = central.reduce(function (s, p) { return s + p.byteLength; }, 0);
    var end = new DataView(new ArrayBuffer(22));
    end.setUint32(0, 0x06054b50, true);
    end.setUint16(8, files.length, true);
    end.setUint16(10, files.length, true);
    end.setUint32(12, centralSize, true);
    end.setUint32(16, offset, true);
    return new Blob(parts.concat(central, [end.buffer]), { type: 'application/zip' });
  }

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
