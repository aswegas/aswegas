(function () {
  'use strict';

  /* мобильное меню */
  var toggle = document.querySelector('.nav-toggle');
  var navList = document.getElementById('nav-list');
  if (toggle && navList) {
    toggle.addEventListener('click', function () {
      var open = navList.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    navList.addEventListener('click', function (e) {
      if (e.target.tagName === 'A') {
        navList.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* поиск по странице */
  var searchForm = document.getElementById('site-search');
  var searchInput = document.getElementById('search-input');
  if (searchForm && searchInput) {
    var index = [];
    document.querySelectorAll('main section[id]').forEach(function (sec) {
      index.push({ el: sec, text: (sec.textContent || '').toLowerCase().replace(/\s+/g, ' ') });
    });
    searchForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = searchInput.value.trim().toLowerCase();
      if (q.length < 2) {
        window.alert('Введите минимум 2 символа');
        return;
      }
      for (var i = 0; i < index.length; i++) {
        if (index[i].text.indexOf(q) > -1) {
          index[i].el.scrollIntoView({ behavior: 'smooth', block: 'start' });
          return;
        }
      }
      window.alert('Ничего не найдено. Например, попробуйте «поверка» или «цены».');
    });
  }

  /* имя выбранного файла */
  var fileInput = document.getElementById('f-file');
  var fileName = document.getElementById('file-name');
  if (fileInput && fileName) {
    fileInput.addEventListener('change', function () {
      fileName.textContent = fileInput.files.length ? fileInput.files[0].name : 'Файл не выбран';
    });
  }

  /* отправка формы */
  var form = document.getElementById('request-form');
  var status = document.getElementById('form-status');
  if (!form) return;

  function setStatus(text, ok) {
    status.textContent = text;
    status.className = 'form-status ' + (ok ? 'is-ok' : 'is-error');
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();

    var name = form.querySelector('[name=name]');
    var phone = form.querySelector('[name=phone]');
    var consent = form.querySelector('[name=consent]');

    if (!name.value.trim()) { setStatus('Укажите, как к вам обращаться.', false); name.focus(); return; }
    if (phone.value.trim().length < 5) { setStatus('Укажите телефон для связи.', false); phone.focus(); return; }
    if (!consent.checked) { setStatus('Нужно согласие на обработку персональных данных.', false); consent.focus(); return; }

    var file = form.querySelector('[name=file]');
    if (file.files.length && file.files[0].size > 8 * 1024 * 1024) {
      setStatus('Файл больше 8 МБ. Пришлите его на aswegakom@mail.ru.', false);
      return;
    }

    var btn = form.querySelector('button[type=submit]');
    btn.disabled = true;
    setStatus('Отправляем…', true);

    fetch('send.php', { method: 'POST', body: new FormData(form) })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.ok) {
          form.reset();
          if (fileName) fileName.textContent = 'Файл не выбран';
          setStatus('Заявка отправлена. Мы свяжемся с вами в рабочее время.', true);
        } else {
          setStatus('Не удалось отправить. Позвоните: 8 (495) 796-39-58.', false);
        }
      })
      .catch(function () {
        setStatus('Ошибка сети. Позвоните: 8 (495) 796-39-58.', false);
      })
      .then(function () { btn.disabled = false; });
  });
})();