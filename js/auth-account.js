/* Login, Sign up and Account Center behaviour (NEW file; js/app.js is untouched). */
document.addEventListener('DOMContentLoaded', function () {
  var eyeIcons = {
    show: '<path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="1.8"/>',
    hide: '<path d="M3 3l18 18M10.6 6a9.6 9.6 0 0 1 1.4-.1c6 0 9.5 6.5 9.5 6.5a16 16 0 0 1-3.2 3.9M6.4 7.6A16 16 0 0 0 2.5 12S6 18.5 12 18.5c1.4 0 2.7-.4 3.8-.9M9.9 9.9a3 3 0 0 0 4.2 4.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
  };
  var xIcon = '<svg class="acc-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';

  // Show / hide password (eye button)
  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = button.parentElement.querySelector('input');
      var visible = input.type === 'text';
      input.type = visible ? 'password' : 'text';
      button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
      var svg = button.querySelector('svg');
      if (svg) { svg.innerHTML = visible ? eyeIcons.show : eyeIcons.hide; }
    });
  });

  // Profile: "Edit Profile" unlocks the fields, "Save changes" submits the form
  document.querySelectorAll('[data-edit-form]').forEach(function (form) {
    var toggle = form.querySelector('[data-edit-toggle]');
    var save = form.querySelector('.acc-save');
    var editing = false;
    var setEditing = function (on, quiet) {
      editing = on;
      form.querySelectorAll('[data-editable]').forEach(function (field) {
        if (field.tagName === 'SELECT') { field.disabled = !on; } else { field.readOnly = !on; }
      });
      if (save) { save.hidden = !on; }
      if (toggle) { toggle.hidden = on; }
      if (on && !quiet) {
        var first = form.querySelector('[data-editable]:not([disabled])');
        if (first && first.tagName !== 'SELECT') { first.focus(); }
      }
    };
    if (toggle) { toggle.addEventListener('click', function () { setEditing(true); }); }
    if (form.hasAttribute('data-edit-auto')) { setEditing(true, true); }   // new account without a pet: open unlocked

    // Allergy tags
    var tags = form.querySelector('[data-tags]');
    if (tags) {
      var addTag = function (text) {
        text = text.trim();
        if (!text) { return; }
        var chip = document.createElement('span');
        chip.className = 'acc-chip';
        chip.appendChild(document.createTextNode(text + ' '));
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.setAttribute('data-tag-remove', '');
        remove.setAttribute('aria-label', 'Remove ' + text);
        remove.innerHTML = xIcon;
        var hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = 'allergies[]';
        hidden.value = text;
        chip.appendChild(remove);
        chip.appendChild(hidden);
        tags.insertBefore(chip, tags.querySelector('[data-tag-add]'));
      };
      tags.addEventListener('click', function (e) {
        var remove = e.target.closest('[data-tag-remove]');
        if (remove) { remove.closest('.acc-chip').remove(); setEditing(true); return; }
        var add = e.target.closest('[data-tag-add]');
        if (add) {
          setEditing(true);
          var input = document.createElement('input');
          input.type = 'text';
          input.className = 'acc-chip-input';
          input.maxLength = 40;
          input.placeholder = 'New tag';
          add.hidden = true;
          tags.appendChild(input);
          input.focus();
          var finish = function () { addTag(input.value); input.remove(); add.hidden = false; };
          input.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter') { ev.preventDefault(); finish(); }
            if (ev.key === 'Escape') { input.value = ''; finish(); }
          });
          input.addEventListener('blur', finish);
        }
      });
    }
  });

  // Calendar: reminders on / off (saved in the database through reminder-toggle.php)
  var reminderBox = document.querySelector('[data-reminders]');
  var reminders = document.querySelectorAll('[data-reminder]');
  var saveReminder = function (id, active) {
    if (!reminderBox) { return Promise.resolve(true); }
    var body = new FormData();
    body.append('csrf', reminderBox.getAttribute('data-csrf'));
    body.append('id', id);
    body.append('active', active ? '1' : '0');
    return fetch(reminderBox.getAttribute('data-endpoint'), { method: 'POST', body: body, credentials: 'same-origin' })
      .then(function (response) { return response.json(); })
      .then(function (data) { return !!data.ok; })
      .catch(function () { return false; });
  };
  var setReminder = function (item, off) {
    item.classList.toggle('is-off', off);
    item.querySelector('[data-reminder-toggle]').textContent = off ? 'enable' : 'disable';
  };
  reminders.forEach(function (item) {
    item.querySelector('[data-reminder-toggle]').addEventListener('click', function () {
      var off = !item.classList.contains('is-off');
      saveReminder(item.getAttribute('data-reminder-id'), !off).then(function (ok) {
        if (ok) { setReminder(item, off); } else { alert('Could not save the reminder. Please try again.'); }
      });
    });
  });
  var disableAll = document.querySelector('[data-reminders-disable-all]');
  if (disableAll) {
    disableAll.addEventListener('click', function () {
      var allOff = Array.prototype.every.call(reminders, function (r) { return r.classList.contains('is-off'); });
      saveReminder('all', allOff).then(function (ok) {
        if (!ok) { alert('Could not save the reminders. Please try again.'); return; }
        reminders.forEach(function (item) { setReminder(item, !allOff); });
        disableAll.textContent = allOff ? 'disable all' : 'enable all';
      });
    });
  }

  // "see more": show the items that are hidden by default
  document.querySelectorAll('[data-see-more]').forEach(function (button) {
    button.addEventListener('click', function () {
      button.parentElement.classList.add('show-all');
      button.hidden = true;
    });
  });

  // Calendar: preview filter + details
  var previewButtons = document.querySelectorAll('[data-preview-filter]');
  previewButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var type = button.getAttribute('data-preview-filter');
      previewButtons.forEach(function (b) { b.classList.toggle('active', b === button); });
      document.querySelectorAll('[data-preview]').forEach(function (item) {
        item.hidden = !(type === 'all' || item.getAttribute('data-preview') === type);
      });
    });
  });
  document.querySelectorAll('[data-preview-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var detail = button.parentElement.querySelector('.prev-detail');
      var open = button.getAttribute('aria-expanded') === 'true';
      button.setAttribute('aria-expanded', open ? 'false' : 'true');
      detail.hidden = open;
    });
  });

  // Purchase history: status filter
  var statusButtons = document.querySelectorAll('[data-status-filter]');
  statusButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var status = button.getAttribute('data-status-filter');
      var shown = 0;
      statusButtons.forEach(function (b) { b.classList.toggle('active', b === button); });
      document.querySelectorAll('.order').forEach(function (order) {
        var match = status === 'all' || order.getAttribute('data-status') === status;
        order.hidden = !match;
        if (match) { shown++; }
      });
      var empty = document.querySelector('.orders-empty');
      if (empty) { empty.hidden = shown > 0; }
    });
  });
});
