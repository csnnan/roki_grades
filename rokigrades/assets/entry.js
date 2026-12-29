// 成績登錄的鍵盤操作：輸滿 2 位數跳到同一欄的下一位學生；輸入 * 變成 100 並往下跳；Enter、↓、↑ 上下移動。
(function () {
  'use strict';
  var fresh = null, landed = null, busy = false;

  function cell(target) {
    return target instanceof HTMLInputElement && target.matches('.rg input.score[name^="s["]') ? target : null;
  }

  // 同一欄的上一位／下一位；已到最後一位就停在原格，不跳到其他欄。
  function neighbour(input, step) {
    var td = input.closest('td'), row = td.parentElement;
    while ((row = step > 0 ? row.nextElementSibling : row.previousElementSibling)) {
      var next = row.cells[td.cellIndex] && cell(row.cells[td.cellIndex].querySelector('input'));
      if (next) { return next; }
    }
    return null;
  }

  function go(next) {
    landed = {input: next, value: next.value, time: Date.now()};
    next.focus();
    next.select();
  }

  // 一格輸入完成。輸入法還在組字時直接換格，剛打的數字會跟著送進下一格，所以先離開本格結束組字，再前往下一格。
  function finish(input, value, composing) {
    var next = neighbour(input, 1);
    if (!composing) {
      if (input.value !== value) { input.value = value; }
      if (next) { go(next); }
      return;
    }
    busy = true;
    setTimeout(function () {
      input.blur();
      setTimeout(function () {
        input.value = value;
        busy = false;
        if (next) { go(next); } else { input.focus(); input.setSelectionRange(value.length, value.length); }
      }, 20);
    }, 0);
  }

  document.addEventListener('input', function (event) {
    var input = cell(event.target), type = event.inputType || '';
    if (!input || busy) { return; }
    // 剛跳到這一格、使用者還沒按任何鍵就出現的文字，是輸入法遲送的上一格內容：還原並重新反白。
    if (landed && landed.input === input && Date.now() - landed.time < 150) {
      input.value = landed.value;
      input.select();
      return;
    }
    if (!/^insert/.test(type) || type === 'insertFromPaste' || type === 'insertFromDrop') { return; }
    // 中文輸入法可能送出全形數字與＊。
    var text = input.value.replace(/[０-９＊]/g, function (c) { return String.fromCharCode(c.charCodeAt(0) - 0xFEE0); });
    if (text.indexOf('*') !== -1) { finish(input, '100', event.isComposing); }
    else if (/^\d{2}$/.test(text)) { finish(input, text, event.isComposing); }
  });

  document.addEventListener('keydown', function (event) {
    landed = null;
    var input = cell(event.target);
    if (!input || event.isComposing || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) { return; }
    var step = {Enter: 1, ArrowDown: 1, ArrowUp: -1}[event.key];
    if (!step) { return; }
    // Enter 改為往下一位，避免登錄到一半就送出表單。
    event.preventDefault();
    var next = neighbour(input, step);
    if (next) { next.focus(); next.select(); }
  }, true);

  // 進入格子時全選，直接輸入即可覆蓋；再點一次可放游標，用來補小數。
  document.addEventListener('focusin', function (event) {
    var input = cell(event.target);
    if (input) { fresh = input; input.select(); }
  });
  document.addEventListener('mouseup', function (event) {
    if (fresh && event.target === fresh) { event.preventDefault(); }
    fresh = null;
  });
  document.addEventListener('keyup', function () { fresh = null; });
}());
