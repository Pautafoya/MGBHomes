/* MGB Custom Homes — site admin. No dependencies. */
(() => {
  'use strict';

  const csrf = document.querySelector('meta[name=csrf]')?.content ?? '';
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

  /** POST to the admin and return the JSON answer; rejects with a readable message. */
  async function send(url, body) {
    const json = body && !(body instanceof FormData);
    const response = await fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF': csrf, Accept: 'application/json', ...(json ? { 'Content-Type': 'application/json' } : {}) },
      body: json ? JSON.stringify(body) : body,
    });
    const data = await response.json().catch(() => null);
    if (!response.ok || !data) {
      throw new Error(data?.error ?? (response.status === 413 ? 'The file is larger than the server allows.' : 'The change could not be saved. Reload the page and try again.'));
    }
    return data;
  }

  /** Small status message at the bottom of the screen. */
  function toast(message, bad = false) {
    let box = document.querySelector('.toast');
    if (!box) {
      box = Object.assign(document.createElement('p'), { className: 'toast' });
      box.setAttribute('role', 'status');
      document.body.append(box);
    }
    box.textContent = message;
    box.classList.toggle('toast--bad', bad);
    box.classList.add('is-on');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => box.classList.remove('is-on'), bad ? 6000 : 2200);
  }

  // ── confirmations ────────────────────────────────────────────────────────
  document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !confirm(message)) event.preventDefault();
  });

  // ── unsaved changes ──────────────────────────────────────────────────────
  $$('form[data-dirty-guard]').forEach((form) => {
    let dirty = false;
    form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', () => { dirty = false; });
    window.addEventListener('beforeunload', (event) => { if (dirty) event.preventDefault(); });
  });

  // ── drag to reorder ──────────────────────────────────────────────────────
  // Works on any container whose children carry data-id. Items with a .handle
  // are only dragged by it, so their text fields stay selectable.
  function sortable(container, saveUrl, onChange) {
    let dragged = null;
    const items = () => $$(':scope > [data-id]', container);

    container.addEventListener('pointerdown', (event) => {
      const item = event.target.closest('[data-id]');
      if (!item || item.parentElement !== container) return;
      const handle = item.querySelector('.handle');
      item.draggable = handle ? handle.contains(event.target) : !event.target.closest('input, textarea, button, a');
    });
    container.addEventListener('dragstart', (event) => {
      const item = event.target.closest?.('[data-id]');
      if (!item || item.parentElement !== container) return;
      dragged = item;
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', item.dataset.id);
      requestAnimationFrame(() => item.classList.add('is-dragging'));
    });
    container.addEventListener('dragover', (event) => {
      if (!dragged) return;
      event.preventDefault();
      const over = event.target.closest('[data-id]');
      if (!over || over === dragged || over.parentElement !== container) return;
      const box = over.getBoundingClientRect();
      const sideBySide = Math.abs(box.top - dragged.getBoundingClientRect().top) < box.height / 2;
      const after = sideBySide ? event.clientX > box.left + box.width / 2 : event.clientY > box.top + box.height / 2;
      over[after ? 'after' : 'before'](dragged);
    });
    container.addEventListener('drop', (event) => { if (dragged) event.preventDefault(); });
    container.addEventListener('dragend', async () => {
      if (!dragged) return;
      dragged.classList.remove('is-dragging');
      dragged = null;
      onChange?.();
      try {
        await send(saveUrl, { ids: items().map((item) => Number(item.dataset.id)) });
        toast('Order saved');
      } catch (error) {
        toast(error.message, true);
      }
    });
  }
  $$('[data-sortable]').forEach((list) => sortable(list, list.dataset.sortable));

  // ── photos ───────────────────────────────────────────────────────────────
  const MAX_EDGE = 3200;          // longest side sent to the server
  const KEEP_BELOW = 6 * 2 ** 20; // files under 6 MB within MAX_EDGE go as they are

  /** Scale very large photos down in the browser so uploads are quick. Never crops. */
  async function prepare(file) {
    try {
      const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
      const scale = Math.min(1, MAX_EDGE / Math.max(bitmap.width, bitmap.height));
      if (scale === 1 && file.size <= KEEP_BELOW) return file;
      const canvas = Object.assign(document.createElement('canvas'), {
        width: Math.round(bitmap.width * scale),
        height: Math.round(bitmap.height * scale),
      });
      canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      bitmap.close();
      const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));
      return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    } catch {
      return file; // let the server judge files the browser cannot read
    }
  }

  $$('[data-photos]').forEach((grid) => {
    const adder = grid.querySelector('.photo--add');
    const input = adder.querySelector('input[type=file]');
    const counter = document.querySelector('[data-photo-count]');
    const count = () => {
      const n = $$('.photo[data-id]', grid).length;
      if (counter) counter.textContent = `${n} photo${n === 1 ? '' : 's'}`;
    };

    function figure(src) {
      const el = document.createElement('figure');
      el.className = 'photo is-busy';
      el.innerHTML = '<img alt="" draggable="false"><button type="button" class="photo__del" aria-label="Delete photo">✕</button><input class="photo__alt" placeholder="Describe the photo" aria-label="Photo description">'
        + '<div class="photo__picks sale-only"><button type="button" data-pick="feature" title="Use on the Home page row">Home</button><button type="button" data-pick="mosaic" title="Use beside the cover on the listing">Listing</button></div>';
      el.querySelector('img').src = src;
      return el;
    }

    async function upload(files) {
      const images = [...files].filter((file) => /^image\/(jpeg|png|webp)$/.test(file.type));
      if (images.length < files.length) toast('Only JPG, PNG and WebP photos can be uploaded.', true);
      // One at a time: shared hosting handles a queue far better than a burst.
      for (const file of images) {
        const preview = URL.createObjectURL(file);
        const el = figure(preview);
        adder.before(el);
        try {
          const body = new FormData();
          body.append('photo', await prepare(file));
          const saved = await send(grid.dataset.upload, body);
          el.dataset.id = saved.id;
          el.draggable = true;
          el.querySelector('img').src = saved.thumb;
          el.querySelector('.photo__alt').value = saved.alt;
          el.classList.remove('is-busy');
          count();
        } catch (error) {
          el.remove();
          toast(`${file.name}: ${error.message}`, true);
        } finally {
          URL.revokeObjectURL(preview);
        }
      }
    }

    input.addEventListener('change', () => { upload(input.files); input.value = ''; });

    // Dropping files from the desktop anywhere on the grid. Dragging a photo that is already here to reorder it
    // also carries a file (the browser attaches the picture), so those drags are told apart and never uploaded.
    let reordering = false;
    grid.addEventListener('dragstart', () => { reordering = true; });
    grid.addEventListener('dragend', () => { reordering = false; });
    const hasFiles = (event) => !reordering && [...(event.dataTransfer?.types ?? [])].includes('Files');
    grid.addEventListener('dragover', (event) => { if (hasFiles(event)) { event.preventDefault(); grid.classList.add('is-over'); } });
    grid.addEventListener('dragleave', () => grid.classList.remove('is-over'));
    grid.addEventListener('drop', (event) => {
      if (!hasFiles(event)) return;
      event.preventDefault();
      grid.classList.remove('is-over');
      upload(event.dataTransfer.files);
    });

    // Where a photo is used on the site: Home page row, listing mosaic.
    grid.addEventListener('click', async (event) => {
      const button = event.target.closest('[data-pick]');
      const el = button?.closest('.photo[data-id]');
      if (!el) return;
      const body = new FormData();
      body.append('use', button.dataset.pick);
      try {
        const picks = await send(`${grid.dataset.base}/${el.dataset.id}/pick`, body);
        $$('.photo[data-id]', grid).forEach((photo) => {
          const id = Number(photo.dataset.id);
          photo.classList.toggle('is-feature', id === picks.feature);
          photo.classList.toggle('is-mosaic', picks.mosaic.includes(id));
        });
        toast('Saved');
      } catch (error) {
        toast(error.message, true);
      }
    });

    grid.addEventListener('click', async (event) => {
      const el = event.target.closest('.photo__del')?.closest('.photo[data-id]');
      if (!el || !confirm('Delete this photo?')) return;
      try {
        await send(`${grid.dataset.base}/${el.dataset.id}/delete`);
        el.remove();
        count();
      } catch (error) {
        toast(error.message, true);
      }
    });

    grid.addEventListener('change', async (event) => {
      const el = event.target.closest('.photo[data-id]');
      if (!el || !event.target.matches('.photo__alt')) return;
      event.stopPropagation(); // not a change to the property form
      const body = new FormData();
      body.append('alt', event.target.value);
      try {
        await send(`${grid.dataset.base}/${el.dataset.id}/alt`, body);
        toast('Description saved');
      } catch (error) {
        toast(error.message, true);
      }
    });
    grid.addEventListener('input', (event) => event.stopPropagation());
    grid.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' && event.target.matches('.photo__alt')) { event.preventDefault(); event.target.blur(); }
    });

    sortable(grid, grid.dataset.order);
  });

  // ── lists edited as chips ────────────────────────────────────────────────
  // The textarea (one item per line) stays as the submitted field.
  $$('textarea[data-chips]').forEach((area) => {
    const box = Object.assign(document.createElement('div'), { className: 'chips' });
    const entry = Object.assign(document.createElement('input'), { placeholder: 'Type and press Enter' });
    entry.setAttribute('aria-label', area.closest('label')?.firstChild?.textContent?.trim() || 'Add item');
    let items = area.value.split('\n').map((line) => line.trim()).filter(Boolean);

    function draw() {
      box.replaceChildren(...items.map((text, index) => {
        const chip = Object.assign(document.createElement('span'), { className: 'chip', textContent: text });
        const remove = Object.assign(document.createElement('button'), { type: 'button', textContent: '✕' });
        remove.setAttribute('aria-label', `Remove ${text}`);
        remove.addEventListener('click', () => { items.splice(index, 1); commit(); });
        chip.append(remove);
        return chip;
      }), entry);
    }
    function commit() {
      area.value = items.join('\n');
      area.dispatchEvent(new Event('input', { bubbles: true }));
      draw();
    }
    function add() {
      const fresh = entry.value.split(/[\n,]/).map((text) => text.trim()).filter((text) => text && !items.includes(text));
      entry.value = '';
      if (!fresh.length) return;
      items.push(...fresh);
      commit();
      entry.focus();
    }
    entry.addEventListener('keydown', (event) => {
      if (event.key === 'Enter' || event.key === ',') { event.preventDefault(); add(); }
      if (event.key === 'Backspace' && !entry.value && items.length) { items.pop(); commit(); entry.focus(); }
    });
    entry.addEventListener('blur', add);
    entry.addEventListener('paste', () => setTimeout(() => { if (/[\n,]/.test(entry.value)) add(); }));
    entry.addEventListener('input', (event) => event.stopPropagation());

    area.hidden = true;
    area.after(box);
    draw();
  });

  // ── show / hide password ────────────────────────────────────────────────
  const EYE = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="pw__slash" d="M4 4l16 16"/></svg>';
  $$('input[type=password]').forEach((input) => {
    const wrap = Object.assign(document.createElement('span'), { className: 'pw' });
    const button = Object.assign(document.createElement('button'), { type: 'button', className: 'pw__eye', innerHTML: EYE });
    button.setAttribute('aria-label', 'Show password');
    button.setAttribute('aria-pressed', 'false');
    input.replaceWith(wrap);
    wrap.append(input, button);
    button.addEventListener('click', (event) => {
      event.preventDefault(); // the field sits inside a <label>
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(show));
      button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      input.focus();
    });
    // never leave a password readable when the form is sent
    if (input.form) input.form.addEventListener('submit', () => { input.type = 'password'; });
  });

  // ── preview of a photo picked in a form (team, settings) ─────────────────
  document.addEventListener('change', (event) => {
    const input = event.target;
    if (!input.matches?.('input[type=file][data-preview]') || !input.files[0]) return;
    const holder = input.closest('label');
    let img = holder.querySelector('img');
    if (!img) {
      img = document.createElement('img');
      img.alt = '';
      holder.querySelector('span')?.replaceWith(img);
      if (!img.isConnected) holder.prepend(img);
    }
    img.src = URL.createObjectURL(input.files[0]);
  });
})();
