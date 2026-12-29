// 送出失敗時，把剛才的輸入填回同一個表單，並把錯誤訊息連到出錯的欄位。密碼與 Token 由 Page::old() 剔除，不會回到頁面。
document.addEventListener('DOMContentLoaded', function () {
  var box = document.getElementById('rg-old');
  if (!box) { return; }
  var old = new URLSearchParams(box.dataset.old), op = box.dataset.op, used = {};
  var form = Array.from(document.querySelectorAll('.rg form[method="post"]')).find(function (item) {
    return item.querySelector('input:not([type=hidden]), select, textarea')
      && Array.from(item.elements).some(function (field) { return field.name === 'op' && field.value === op; });
  });
  if (!form) { return; }
  var wrong = box.dataset.field.split(' ');
  Array.from(form.elements).forEach(function (field) {
    if (!field.name || !wrong.includes(field.name) || /^(hidden|submit|button)$/.test(field.type)) { return; }
    field.setAttribute('aria-invalid', 'true');
    field.setAttribute('aria-describedby', 'rg-error');
  });
  // 檔案匯入與須顯示最新資料的頁面沒有可還原的輸入。
  if (!box.dataset.old) { return; }
  Array.from(form.elements).forEach(function (field) {
    if (!field.name || field.matches(':disabled') || field.name === 'XOOPS_TOKEN_REQUEST' || /^(submit|button|file|password)$/.test(field.type)) { return; }
    var sent = old.getAll(field.name);
    if (field.type === 'checkbox' || field.type === 'radio') { field.checked = sent.includes(field.value); return; }
    // 同名欄位（如 weight[]）依出現順序對應；隱藏的 base 也要還原，才能發現別人在這段時間的修改。
    var index = used[field.name] = (used[field.name] ?? -1) + 1;
    if (index < sent.length) { field.value = sent[index]; }
  });
});
