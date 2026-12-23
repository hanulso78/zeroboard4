// 인라인 스크립트 없이 동작하도록 data- 속성으로 처리합니다 (CSP: script-src 'self').
document.addEventListener('click', function (ev) {
  var t = ev.target.closest('[data-confirm]');
  if (t && !window.confirm(t.getAttribute('data-confirm'))) {
    ev.preventDefault();
    return;
  }
  var back = ev.target.closest('[data-back]');
  if (back && window.history.length > 1) {
    ev.preventDefault();
    window.history.back();
  }
});

document.addEventListener('change', function (ev) {
  var name = ev.target.getAttribute && ev.target.getAttribute('data-checkall');
  if (!name) return;
  var form = ev.target.form || document;
  form.querySelectorAll('input[type=checkbox][name="' + name + '"]').forEach(function (c) {
    c.checked = ev.target.checked;
  });
});
