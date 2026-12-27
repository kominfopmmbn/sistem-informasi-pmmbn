/**
 * Kelola kampus per pimpinan wilayah: centang, saring, dan pratinjau perubahan.
 * Hanya perubahan yang dikirim, sebagai JSON di field `changes` (lihat UpdateRegionalLeaderCollegesRequest).
 */
'use strict';

$(function () {
  const form = document.getElementById('pw-colleges-form');
  if (!form) return;

  const LABELS = { add: 'Ditambahkan', move: 'Dipindahkan', remove: 'Dilepas' };
  const leaderName = form.dataset.leaderName;
  const byId = id => document.getElementById('pw-colleges-' + id);
  const search = byId('q');
  const $province = $(byId('province'));
  const all = byId('all');
  const statusButtons = Array.from(form.querySelectorAll('button[data-status]'));
  const modalElement = byId('confirm');
  const modal = new bootstrap.Modal(modalElement);
  let status = 'all';
  let submitting = false;

  const colleges = Array.from(form.querySelectorAll('.is-college')).map(row => ({
    row,
    id: Number(row.dataset.id),
    name: row.dataset.name,
    haystack: (row.dataset.name + ' ' + row.dataset.city).toLowerCase(),
    province: row.dataset.province,
    status: row.dataset.status,
    leaderId: Number(row.dataset.leaderId),
    leaderName: row.dataset.leaderName,
    checkbox: row.querySelector('[data-college]'),
    change: row.querySelector('.col-change'),
    visible: true
  }));

  function changeOf(college) {
    if (college.checkbox.checked === (college.status === 'own')) return null;
    if (!college.checkbox.checked) return 'remove';
    return college.status === 'other' ? 'move' : 'add';
  }

  function matchesStatus(college, value) {
    if (value === 'all') return true;
    return value === 'changed' ? changeOf(college) !== null : college.status === value;
  }

  function tag(type, text) {
    const element = document.createElement('span');
    element.className = 'pw-change pw-change-' + type;
    element.textContent = text;
    return element;
  }

  const visibleColleges = () => colleges.filter(college => college.visible);

  // Tanda perubahan, jumlah, dan ringkasan. Tidak mengubah baris mana yang tampil.
  function renderChanges() {
    const totals = { add: 0, move: 0, remove: 0 };
    colleges.forEach(college => {
      const change = changeOf(college);
      college.row.classList.toggle('is-changed', change !== null);
      college.change.replaceChildren(...(change ? [tag(change, LABELS[change])] : []));
      if (change) totals[change]++;
    });

    const shown = visibleColleges();
    const checked = shown.filter(college => college.checkbox.checked).length;
    all.checked = shown.length > 0 && checked === shown.length;
    all.indeterminate = checked > 0 && checked < shown.length;

    statusButtons.forEach(button => {
      button.querySelector('span').textContent = colleges.filter(c => matchesStatus(c, button.dataset.status)).length;
    });

    const total = totals.add + totals.move + totals.remove;
    const text = document.createElement('span');
    if (total > 0) {
      text.className = 'fw-medium';
      text.textContent = total + ' perubahan belum disimpan';
    } else {
      const own = colleges.filter(college => college.status === 'own').length;
      text.textContent = (own > 0 ? own + ' kampus di PW ini. ' : '') + 'Belum ada perubahan.';
    }
    byId('summary').replaceChildren(
      text,
      ...Object.keys(totals)
        .filter(type => totals[type] > 0)
        .map(type => tag(type, totals[type] + ' ' + LABELS[type].toLowerCase()))
    );
    byId('save').disabled = byId('undo').disabled = total === 0;
  }

  function applyFilters() {
    const query = search.value.trim().toLowerCase();
    const province = $province.val() || '';

    colleges.forEach(college => {
      college.visible =
        (!province || college.province === province) && college.haystack.includes(query) && matchesStatus(college, status);
      college.row.hidden = !college.visible;
    });

    const shown = visibleColleges().length;
    byId('shown').textContent = shown;
    form.querySelector('.pw-colleges-table').hidden = shown === 0;
    byId('empty').hidden = shown > 0;
    statusButtons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.status === status)));
    renderChanges();
  }

  all.addEventListener('change', () => {
    visibleColleges().forEach(college => {
      college.checkbox.checked = all.checked;
    });
    renderChanges();
  });
  colleges.forEach(college => {
    college.checkbox.addEventListener('change', renderChanges);
    college.row.addEventListener('click', event => {
      if (!event.target.closest('input, label')) college.checkbox.click();
    });
  });

  search.addEventListener('input', applyFilters);
  search.addEventListener('keydown', event => {
    if (event.key === 'Enter') event.preventDefault(); // Enter mencari, bukan menyimpan
  });
  $province
    .select2({
      placeholder: $province.data('placeholder'),
      allowClear: true,
      dropdownParent: $province.parent(),
      width: '100%'
    })
    .on('change', applyFilters);
  statusButtons.forEach(button =>
    button.addEventListener('click', () => {
      status = button.dataset.status;
      applyFilters();
    })
  );
  byId('reset').addEventListener('click', () => {
    status = 'all';
    search.value = '';
    $province.val('').trigger('change');
    search.focus();
  });
  byId('undo').addEventListener('click', () => {
    colleges.forEach(college => {
      college.checkbox.checked = college.status === 'own';
    });
    if (status === 'changed') status = 'all';
    applyFilters();
  });

  function confirmSection(title, rows, note) {
    const heading = document.createElement('h6');
    heading.textContent = title;
    const list = document.createElement('ul');
    list.className = 'pw-confirm-list';
    rows.forEach(college => {
      const item = document.createElement('li');
      const small = document.createElement('small');
      small.textContent = note(college);
      item.append(college.name, small);
      list.append(item);
    });
    return [heading, list];
  }

  function submit() {
    const changes = { attach: {}, detach: [] };
    colleges.forEach(college => {
      const change = changeOf(college);
      if (change === 'remove') changes.detach.push(college.id);
      else if (change) changes.attach[college.id] = college.leaderId;
    });
    byId('changes').value = JSON.stringify(changes);
    submitting = true;
    byId('save').disabled = byId('confirm-save').disabled = true;
    form.submit();
  }

  form.addEventListener('submit', event => {
    event.preventDefault();
    if (submitting) return;
    const of = type => colleges.filter(college => changeOf(college) === type);
    const moved = of('move');
    const removed = of('remove');
    const added = of('add');
    if (!moved.length && !removed.length) {
      if (added.length) submit();
      return;
    }

    const content = [];
    if (moved.length) {
      content.push(...confirmSection('Dipindahkan ke ' + leaderName, moved, c => 'Sekarang di ' + c.leaderName));
    }
    if (removed.length) {
      content.push(...confirmSection('Dilepas dari ' + leaderName, removed, () => 'Menjadi belum ada PW'));
    }
    if (added.length) {
      const note = document.createElement('p');
      note.textContent = added.length + ' kampus yang belum punya PW juga akan ditambahkan.';
      content.push(note);
    }
    byId('confirm-body').replaceChildren(...content);
    byId('confirm-save').textContent =
      moved.length && removed.length
        ? 'Pindahkan, lepas, dan simpan'
        : moved.length
          ? 'Pindahkan dan simpan'
          : 'Lepas dan simpan';
    modal.show();
  });
  byId('confirm-save').addEventListener('click', submit);

  window.addEventListener('beforeunload', event => {
    if (!submitting && colleges.some(college => changeOf(college) !== null)) event.preventDefault();
  });
  // Kembali lewat tombol Back browser: halaman dari bfcache masih berstatus "sedang menyimpan".
  window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
  });

  applyFilters();
});
