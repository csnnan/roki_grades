// 需確認的表單：以 TadTools 的 SweetAlert 詢問，確認後仍用原表單 POST 送出，保留 XOOPS Token。
document.addEventListener('submit', function (event) {
  var form = event.target, text = form.getAttribute('data-confirm');
  if (!text) { return; }
  event.preventDefault();
  var button = event.submitter;
  var words = document.getElementById('rg-confirm').dataset;
  window.swal({title: words.title, text: text, type: 'warning', showCancelButton: true, confirmButtonText: words.ok, cancelButtonText: words.cancel, closeOnConfirm: true}, function (ok) {
    if (ok === false) { return; }
    if (button && button.name) {
      var input = document.createElement('input');
      input.type = 'hidden'; input.name = button.name; input.value = button.value;
      form.appendChild(input);
    }
    form.submit();
  });
});
