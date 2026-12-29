// 清單篩選：只在瀏覽器端顯示或隱藏已載入的列，不另外向伺服器取資料。沒有 JavaScript 時顯示完整清單。
(function () {
  'use strict';
  var MIN = 6, NONE = '\u0000';

  function plain(text) { return text.normalize('NFKC').toLowerCase(); }

  // 關鍵字只比對資料，不比對按鈕文字。
  function words(row) {
    var copy = row.cloneNode(true);
    copy.querySelectorAll('button, .btn, .visually-hidden').forEach(function (node) { node.remove(); });
    var input = Array.prototype.map.call(row.querySelectorAll('input.score'), function (node) { return node.value; });
    return plain(copy.textContent + ' ' + Object.values(row.dataset).join(' ') + ' ' + input.join(' '));
  }

  function setup(bar) {
    var list = document.getElementById(bar.dataset.list);
    if (!list) { return; }
    var rows = Array.prototype.map.call(list.children, function (row) { return {node: row, text: words(row)}; });
    if (rows.length < MIN) { return; }
    var word = bar.querySelector('input'), output = bar.querySelector('output'), selects = [];
    // 會影響版面的整個區塊（表格外框或清單本身）。
    var block = list.closest('.rg-scroll') || list;

    bar.querySelectorAll('select').forEach(function (select) {
      var key = select.dataset.key, values = [];
      rows.forEach(function (row) {
        var value = row.node.dataset[key];
        if (value !== undefined && values.indexOf(value) === -1) { values.push(value); }
      });
      if (values.length < 2) { return; }
      var empty = values.indexOf('');
      if (empty !== -1) { values.splice(empty, 1); }
      if (key === 'grade' || key === 'teacher' || key === 'homeroom') { values.sort(function (a, b) { return a.localeCompare(b, 'zh-Hant', {numeric: true}); }); }
      values.forEach(function (value) { select.add(new Option(value, value)); });
      if (empty !== -1) { select.add(new Option(bar.dataset.none, NONE)); }
      select.parentElement.hidden = false;
      selects.push(select);
    });

    function apply() {
      var terms = plain(word.value).split(/\s+/).filter(Boolean), shown = 0;
      var active = terms.length > 0 || selects.some(function (select) { return select.value !== ''; });
      rows.forEach(function (row) {
        var match = selects.every(function (select) {
          var want = select.value;
          return want === '' || row.node.dataset[select.dataset.key] === (want === NONE ? '' : want);
        }) && terms.every(function (term) { return row.text.indexOf(term) !== -1; });
        row.node.hidden = !match;
        if (match) { shown++; }
      });
      var wait = !!bar.dataset.first && !active;
      block.hidden = wait;
      output.textContent = (wait ? bar.dataset.first : bar.dataset.count).replace('{n}', shown).replace('{all}', rows.length);
    }

    bar.addEventListener('input', apply);
    // 重新整理或返回上一頁時，瀏覽器可能還原先前的選項。
    window.addEventListener('pageshow', apply);
    bar.querySelector('button').addEventListener('click', function () {
      selects.forEach(function (select) { select.value = ''; });
      word.value = '';
      apply();
      word.focus();
    });
    bar.hidden = false;
    apply();
  }

  function start() { document.querySelectorAll('.rg-filter').forEach(setup); }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
}());
