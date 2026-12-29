// 送出前先確認登入仍有效；失效就留在原頁，輸入（含已選的檔案與密碼）不會因轉到登入頁而遺失。
// 伺服器端由 Page::alive() 回應。沒有 JavaScript 或查詢失敗時照原本方式送出。
document.addEventListener('submit', function (event) {
  var form = event.target, note = document.getElementById('rg-expired');
  if (!note || form.method !== 'post' || !form.closest('.rg') || !form.querySelector('input:not([type=hidden]), select, textarea')) { return; }
  if (form.dataset.alive === 'yes') { delete form.dataset.alive; return; }
  event.preventDefault();
  event.stopImmediatePropagation();
  if (form.dataset.alive) { return; }
  form.dataset.alive = 'wait';
  var button = event.submitter;
  function send() { note.hidden = true; form.dataset.alive = 'yes'; form.requestSubmit(button); }
  fetch(form.action, {headers: {'X-Rg-Alive': '1'}, redirect: 'manual', cache: 'no-store', credentials: 'same-origin'}).then(function (reply) {
    var token = reply.headers.get('X-Rg-Token');
    if (!token && reply.status < 500) {
      delete form.dataset.alive;
      form.before(note);
      note.hidden = false;
      note.focus();
      return;
    }
    // 重新登入後原本的 Token 已失效，換成新的，才不必再送一次而遺失檔案與密碼。
    if (token && !note.hidden) { form.elements.XOOPS_TOKEN_REQUEST.value = token; }
    send();
  }, send);
}, true);
