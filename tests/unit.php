<?php
// 純邏輯測試：php tests/unit.php
error_reporting(-1);
set_error_handler(static function ($n, $m, $f, $l) { throw new ErrorException($m, 0, $n, $f, $l); });
require __DIR__ . '/../rokigrades/preloads/autoloader.php';
require __DIR__ . '/../rokigrades/language/tchinese_utf8/main.php';
use XoopsModules\Rokigrades\{Calculator as C, Catalog, Failure, Gradebook, Notice, Upload, Openid, Parents, Periods, Ranking, Sheet, Subjects};
$n = 0; $bad = 0;
$is = static function ($name, $got, $want) use (&$n, &$bad) { $n++; if ($got !== $want) { $bad++; echo "FAIL $name: ", var_export($got, true), ' != ', var_export($want, true), "\n"; } };
$fails = static function ($name, callable $f, $part = '') use (&$n, &$bad) { $n++; try { $f(); } catch (Failure $e) { if ($part === '' || str_contains($e->getMessage(), $part)) { return; } echo $e->getMessage(); } $bad++; echo "FAIL $name\n"; };
$comp = [['id' => 1, 'weight' => '40.00'], ['id' => 2, 'weight' => '30'], ['id' => 3, 'weight' => '30']];
$v = static fn($s, $m = '') => ['score' => $s, 'mark' => $m];
$is('加權', C::subject($comp, [1 => $v('80'), 2 => $v('90'), 3 => $v('70')], 0), ['state' => 'ok', 'value' => 8000]);
$is('59.5 進位', C::subject([['id' => 1, 'weight' => '100']], [1 => $v('59.50')], 0)['value'], 6000);
$is('59.49 不進位', C::subject([['id' => 1, 'weight' => '100']], [1 => $v('59.49')], 0)['value'], 5900);
$is('一位小數', C::subject([['id' => 1, 'weight' => '100']], [1 => $v('59.45')], 1)['value'], 5950);
$is('缺考零分', C::subject($comp, [1 => $v('100'), 2 => $v('100'), 3 => $v(null, 'absent')], 0)['value'], 7000);
$is('免計分攤', C::subject($comp, [1 => $v('80'), 2 => $v('90'), 3 => $v(null, 'excused')], 2)['value'], 8429);
$is('空白未完成', C::subject($comp, [1 => $v('80')], 0)['state'], 'incomplete');
$is('全部免計', C::subject([['id' => 1, 'weight' => '100']], [1 => $v(null, 'excused')], 0)['state'], 'exempt');
$is('領域節數', C::weighted([['state' => 'ok', 'value' => 8000, 'periods' => 500], ['state' => 'ok', 'value' => 6000, 'periods' => 300]], 0)['value'], 7300);
$is('補考及格', C::makeup(4000, 8500, 6000), 6000);
$is('補考擇優', C::makeup(4000, 5500, 6000), 5500);
$is('補考較低', C::makeup(4000, 3000, 6000), 4000);
$is('已及格不變', C::makeup(7000, 9000, 6000), 7000);
$is('等第', array_map([C::class, 'letter'], [9000, 8999, 7000, 6000, 5999]), ['excellent', 'good', 'fair', 'pass', 'fail']);
foreach (['101', '-1', '85.555', 'abc', '1e2', '８５'] as $x) { $fails("拒絕 $x", static fn() => Gradebook::parse($x)); }
$is('定期 50:50', C::exam($v('85'), $v('90'), 50), ['state' => 'ok', 'value' => 8750]);
$is('定期 70:30', C::exam($v('80'), $v('95.5'), 70)['value'], 8465);
$is('定期缺多元未完成', C::exam($v('80'), null, 50)['state'], 'incomplete');
$is('定期筆試缺考', C::exam($v(null, 'absent'), $v('80'), 50)['value'], 4000);
$is('定期多元免計', [C::exam($v('80'), $v(null, 'excused'), 50)['value'], C::exam($v(null, 'excused'), $v(null, 'excused'), 50)['state']], [8000, 'exempt']);
$is('定期全採筆試', C::exam($v('80'), null, 100)['value'], 8000);
// 依預設規則取得某年級某科的倍數，再計算加權。
$t = static fn($name, $x, $grade = 7, $kind = 'city', $p = 100, $s = 'ok') => ['state' => $s, 'value' => $x, 'periods' => $p, 'weight' => Subjects::defaults($name, $grade, 'junior')[$kind . '_weight'], 'merge' => Subjects::defaults($name, $grade, 'junior')['merge_name']];
$sum = static fn($items) => array_diff_key(C::total($items), ['lines' => 0]);
$seven = ['國文' => 8000, '數學' => 9000, '英語' => 7000, '生物' => 6000, '歷史' => 5000, '地理' => 6000, '公民與社會' => 7000];
$list = static function (array $scores, $grade, $kind) use ($t) { $o = []; foreach ($scores as $n => $x) { $o[] = $t($n, $x, $grade, $kind); } return $o; };
$is('段考加權', $sum($list($seven, 7, 'exam')), ['state' => 'ok', 'value' => 7200, 'sum' => 108000]);
$is('臺南市加權', $sum($list($seven + ['健康教育' => 8000, '體育' => 9000, '音樂' => 10000, '資訊科技' => 9000], 7, 'city')), ['state' => 'ok', 'value' => 7739, 'sum' => 178000]);
foreach ([7 => 64750, 8 => 64750, 9 => 64000] as $grade => $want) { $is("綜合活動 $grade 年級", $sum([$t('輔導', 9000, $grade), $t('童軍', 6000, $grade), $t('家政', 9000, $grade, 'city', 200), $t('國文', 8000, $grade)])['sum'], $want); }
$is('加權未完成與免計', [$sum([$t('數學', null, 7, 'city', 100, 'incomplete'), $t('國文', 8000)])['state'], $sum([$t('數學', null, 7, 'city', 100, 'exempt'), $t('體育', 8000)])], ['incomplete', ['state' => 'ok', 'value' => 8000, 'sum' => 16000]]);
$is('倍數 0 不列入', $sum([['weight' => '0', 'state' => 'incomplete'] + $t('國文', null), $t('體育', 8000)])['sum'], 16000);
$is('逐科明細', array_column(C::total([$t('國文', 8000), $t('輔導', 9000), $t('童軍', 6000)])['lines'], 'weighted'), [40000, 22500]);
$is('科目類別', array_map([Subjects::class, 'category'], ['國文', '英語', '數學', '生物', '理化', '地球科學', '公民與社會', '健康教育', '體育', '本土語文', '童軍', '社會']), ['chinese', 'english', 'math', 'science', 'science', 'science', 'civics', 'health', 'pe', 'other', 'general', 'social']);
$is('自然科一律顯示自然', array_map(static fn($n) => Subjects::defaults($n, 9, 'junior')['title'], ['理化', '地球科學', '國文']), ['自然', '自然', '']);
$is('國小預設', array_map(static fn($n) => array_values(array_intersect_key(Subjects::defaults($n, 5, 'elementary'), ['is_exam' => 0, 'exam_weight' => 0, 'city_weight' => 0])), ['國語', '社會', '體育']), [[1, '1', '1'], [1, '1', '1'], [0, '1', '1']]);
$is('學制年級', [Subjects::checkGrade(['level' => 'junior'], '9'), Subjects::checkGrade(['level' => 'elementary'], '1')], [9, 1]);
foreach (['junior' => '6', 'elementary' => '7'] as $level => $x) { $fails("學制外年級 $level", static fn() => Subjects::checkGrade(['level' => $level], $x)); }
$is('補考記號', [Gradebook::parse('補85'), Gradebook::cellText(Gradebook::parse('補 85.50'))], [['score' => '85', 'mark' => 'makeup'], '補85.5']);
foreach (['補', '補101', '補缺', '補補8'] as $x) { $fails("補考格式 $x", static fn() => Gradebook::parse($x)); }
$is('組距邊界', array_map([Ranking::class, 'band'], [10000, 9000, 8999, 6000, 5999, 4000, 3999, 0]), [0, 0, 1, 3, 4, 5, 6, 6]);
$is('解析', array_map(static fn($x) => Gradebook::cellText(Gradebook::parse($x)), ['85.50', '0', '100', '缺', '免', '']), ['85.5', '0', '100', '缺', '免', '']);
// 成績通知單：以實際的報表計算產生，再驗證兩張通知單的規則。項目 1、2 為第一次平時與定期，3、4 為第二次。
$parts = [['id' => 1, 'is_exam' => 0, 'weight' => '20'], ['id' => 2, 'is_exam' => 1, 'weight' => '30'], ['id' => 3, 'is_exam' => 0, 'weight' => '20'], ['id' => 4, 'is_exam' => 1, 'weight' => '30']];
$term = ['id' => 1, 'pass_score' => '60.00', 'decimals' => 0, 'rank_absent' => 0, 'rank_makeup' => 0, 'label' => ''];
$report = static function (array $subjects, array $scores, array $change = [], int $class = 1) use ($parts, &$term) {
    $rules = $courses = $students = $cells = []; $i = 0;
    foreach ($subjects as $name => [$domain, $periods, $exam]) {
        $rule = Subjects::defaults($name, 7, 'junior'); $id = ++$i;
        $rules[$id] = ['id' => $id, 'base' => $name, 'name' => $rule['title'] ?: $name, 'is_exam' => $exam, 'written' => 50, 'exam_weight' => $rule['exam_weight'], 'city_weight' => $rule['city_weight'], 'merge' => $rule['merge_name']];
        $courses[] = ['subject_id' => $id, 'domain' => $domain, 'periods' => $periods];
        foreach ($scores as $s => $row) { $cells[$s][$id] = array_map(static fn($text) => Gradebook::parse((string)$text), $change[$s][$name] ?? $row[$name]); }
    }
    foreach (array_keys($scores) as $s) { $students[] = ['id' => $s, 'student_no' => "$s", 'name' => "學生$s", 'seat_no' => $s % 100, 'active' => 1]; }
    return (new ReflectionMethod(Gradebook::class, 'report'))->invoke(null, ['id' => $class, 'name' => '70' . $class, 'grade' => 7], $term, $parts, $rules, $courses, $students, $cells, []);
};
$plan = ['國文' => ['語文', 5, 0], '英語' => ['語文', 3, 0], '數學' => ['數學', 4, 0], '歷史' => ['社會', 1, 0], '地理' => ['社會', 1, 0], '公民與社會' => ['社會', 1, 0], '本土語文' => ['語文', 1, 0], '生物' => ['自然科學', 3, 0],
    '音樂' => ['藝術', 1, 0], '視覺藝術' => ['藝術', 1, 0], '表演藝術' => ['藝術', 1, 0], '家政' => ['綜合活動', 1, 0], '童軍' => ['綜合活動', 1, 0], '輔導' => ['綜合活動', 1, 0], '資訊科技' => ['科技', 1, 0], '生活科技' => ['科技', 1, 0], '健康教育' => ['健康與體育', 1, 0], '體育' => ['健康與體育', 2, 0]];
$d = static fn($a, $b) => [3 => $a, 4 => $b];
$one = ['國文' => $d(78, 65), '英語' => $d(77, 88), '本土語文' => $d(89, 93), '數學' => $d(55, 58), '生物' => $d(71, 53), '歷史' => $d(65, 48), '地理' => $d(71, 51), '公民與社會' => $d(54, 33), '健康教育' => $d(88, 93), '體育' => $d(84, 82),
    '視覺藝術' => $d(88, 70), '音樂' => $d(92, 95), '表演藝術' => $d(93, 93), '家政' => $d(86, 86), '童軍' => $d(86, 86), '輔導' => $d(86, 86), '生活科技' => $d(75, 28), '資訊科技' => $d(90, 91)];
$city = static fn($change = [], $percent = 50) => Notice::city([$report($plan, [1 => $one], [1 => $change])], 4, $percent)['sheets'][0];
$x = $city();
$is('定期通知單領域與欄數', array_column($x['heads'], 'span', 'name'), ['語文' => 3, '數學' => 1, '自然' => 1, '社會' => 3, '健教與體育' => 2, '藝術與人文' => 3, '綜合活動' => 3, '科技' => 2]);
$is('定期通知單科目順序', implode(',', array_column($x['columns'], 'name')), '國文,英語,本土,數學,自然,歷史,地理,公民,健教,體育,視覺,音樂,表演,綜合,,,生科,資科');
$is('綜合活動合併為 3 節', $x['columns'][13], ['name' => '綜合', 'periods' => '3']);
$is('領域平均', array_column($x['domains'], 'average'), ['77.78', '57', '62', '54', '85.67', '88.67', '86', '71.5']);
$is('領域註記', implode(',', array_column($x['domains'], 'note')) . $x['passed'], '及格,不及格,及格,不及格,及格,及格,及格,及格6');
$is('年班座號', [$x['full'], $x['short']], ['一年1班1號', '1年1班1號']);
$is('比例可改', array_column($city([], 0)['domains'], 'average')[1] . '/' . array_column($city([], 100)['domains'], 'average')[1], '58/55');
$x = $city(['國文' => $d(78, '缺'), '數學' => $d('免', '補58'), '歷史' => $d('', 48), '家政' => $d(86, '缺'), '生物' => $d('免', '免')]);
$is('通知單標示缺考補考免計未完成', [$x['exam'][0], $x['daily'][3], $x['exam'][3], $x['daily'][5], $x['exam'][13], $x['daily'][4]], ['缺', '免', '補58', '未完成', '57.33（缺）', '免']);
$is('缺考以零分計、免計由另一項計算', array_column($x['domains'], 'average'), ['59.44', '58', '—', '—', '85.67', '88.67', '72', '71.5']);
$is('未完成與免計不算及格', [$x['domains'][2]['note'], $x['domains'][3]['note'], $x['passed']], ['免計', '未完成', 4]);
$pair = static fn($list, $scope) => array_column(Notice::regular(array_map(static fn($k, $i) => ['id' => $i + 1, 'is_exam' => (int)($k === 'e')], str_split($list), array_keys(str_split($list))), $scope), 'id');
$is('平時項目對應', [$pair('rerere', 4), $pair('erer', 3), $pair('rrerere', 3), $pair('rrerere', 5), $pair('rrreee', 5), $pair('ee', 2), $pair('ree', 3)], [[3], [4], [1, 2], [4], [2], [], [1]]);
$plan = ['國文' => ['語文', 5, 1], '英語' => ['語文', 3, 1], '數學' => ['數學', 4, 1], '歷史' => ['社會', 1, 1], '地理' => ['社會', 1, 1], '公民與社會' => ['社會', 1, 1], '生物' => ['自然科學', 3, 1], '體育' => ['健體', 2, 0]];
$w = static fn(...$v) => array_combine(['國文', '英語', '數學', '生物', '歷史', '地理', '公民與社會', '體育'], array_map(static fn($n) => [4 => $n, '4d' => 80], [...$v, 90]));
$many = [1 => $w(50, 82, 47, 30, 25, 30, 30)]; for ($i = 2; $i <= 8; $i++) { $many[$i] = $w(...array_fill(0, 7, 10 * $i + 20)); }
$exam = static fn($change = []) => Notice::exam([$report($plan, array_slice($many, 0, 5, true), $change), $report($plan, array_slice($many, 5, null, true), $change, 2)], 4);
$x = $exam(); $first = $x['sheets'][0];
$is('紙筆通知單科目順序', $x['names'], ['國文', '英語', '數學', '自然', '歷史', '地理', '公民']);
$is('加權總分與總平均', [$first['sum'], $first['average'], $first['pr']], ['712', '47.47', '12']);
$is('採計說明', $x['used'], '成績採計：國文*3、英語*3、數學*3、自然（生物）*3、歷史*1、地理*1、公民*1，總分為 1500 分。');
$is('年級平均', $x['grade_average'], ['67.50', '71.50', '67.13', '65.00', '64.38', '65.00', '65.00', '1008', '67.18']);
$is('班級人數過少不顯示平均', [$x['sheets'][0]['class_average'][0], $x['sheets'][7]['class_average'][0]], ['54.00', '—']);
$is('組距總數等於應考人數', [$x['counted'], $x['left'], array_sum(array_column(array_column($x['bands'], 'cells'), 0)), $x['bands'][0]['name'], $x['bands'][10]['name']], [8, 0, 8, '100', '0–9']);
$is('均標等於年級平均', $x['norms'][2]['cells'][0], '67.5');
$x = $exam([1 => ['國文' => [4 => '缺', '4d' => 80]], 2 => ['數學' => [4 => '補40', '4d' => 80]], 3 => ['歷史' => ['4d' => 80]]]);
$is('缺考補考未完成不列入統計', [$x['counted'], $x['left'], array_column(array_slice($x['sheets'], 0, 4), 'pr')], [5, 3, ['不列入', '不列入', '不列入', '0']]);
$is('紙筆通知單標示', [$x['sheets'][0]['cells'][0], $x['sheets'][1]['cells'][2], $x['sheets'][2]['cells'][4], $x['sheets'][2]['sum']], ['缺', '補40', '未完成', '未完成']);
$term['rank_absent'] = $term['rank_makeup'] = 1; $is('可設定缺考補考列入', $exam([1 => ['國文' => [4 => '缺', '4d' => 80]], 2 => ['數學' => [4 => '補40', '4d' => 80]]])['counted'], 8); $term['rank_absent'] = $term['rank_makeup'] = 0;
$is('組距', Notice::bands([10000, 9999, 9000, 8999, 1000, 999, 0]), [1, 2, 1, 0, 0, 0, 0, 0, 0, 1, 2]);
$is('五標', Notice::norms([1000, 2000, 3000, 4000, 5000, 6000, 7000, 8000]), ['75.0', '65.0', '45.0', '25.0', '15.0']);
$is('五標人數進位', Notice::norms([1000, 2000, 3000, 4000, 5000]), ['45.0', '40.0', '30.0', '20.0', '15.0']);
$is('人數過少不顯示', [Notice::norms([1, 2, 3, 4])[0], Notice::bands([1])[0], Notice::pr([1, 2], 2)], ['—', '—', '—']);
$is('PR 領先百分比', [Notice::pr(range(1, 100), 61), Notice::pr(range(1, 100), 1), Notice::pr([5, 5, 5, 1, 2], 5)], ['60', '0', '40']);
$is('平均進位', [Notice::mean([5995, 6000], 1), Notice::mean([99950], 0), Notice::mean([5005], 1), Notice::mean([], 1)], ['60.0', '1000', '50.1', '—']);
$is('通知單設定預設與沿用', [Notice::settings([])['daily'], Notice::carry(null), json_decode(Notice::carry('{"school":"甲","due":{"3":{"exam":"2026-12-28"}}}'), true)], [50, null, ['due' => [], 'school' => '甲']]);
// 上傳教育局 CSV：只有平時與定期兩項，取整數，依代號數字排序。
$upSubject = static fn($r, $rm, $state, $v, $p = '1') => ['regular' => [1 => ['score' => $r, 'mark' => $rm]], 'exams' => [2 => ['state' => $state, 'value' => $v]], 'periods' => $p];
$upReport = ['class' => ['name' => '701'], 'components' => [['id' => 1, 'is_exam' => 0, 'weight' => '40'], ['id' => 2, 'is_exam' => 1, 'weight' => '60']],
    'students' => [['student_no' => '0012', 'subjects' => [7 => $upSubject('72.5', '', 'ok', 6749), 8 => $upSubject(null, 'absent', 'exempt', null), 9 => $upSubject(null, '', 'incomplete', null)]]]];
$upRules = []; foreach ([5, 7, 8, 9] as $i) { $upRules[$i] = ['base' => "s$i", 'name' => "s$i", 'merge' => '']; }
$up = Upload::rows([$upReport], 2, Upload::groups($upRules, [8 => '10', 7 => '2', 9 => '16', 5 => '1']));
$is('教育局 CSV 內容', $up, ['rows' => [['0012', '2', '73', '67'], ['0012', '10', '0', ''], ['0012', '16', '', '']], 'missing' => ['701' => 2]]);
// 七、八年級輔導、童軍、家政合成綜合一科，依節數平均；九年級各自一列。
$upGeneral = $upReport; $upGeneral['students'] = [['student_no' => '0012', 'subjects' => [7 => $upSubject('90', '', 'ok', 9000), 8 => $upSubject('60', '', 'ok', 6000), 9 => $upSubject('90', '', 'ok', 9000, '2')]]];
$upMerged = $upRules; foreach ([7, 8, 9] as $i) { $upMerged[$i]['merge'] = '綜合'; }
$is('教育局 CSV 綜合合併', Upload::rows([$upGeneral], 2, Upload::groups($upMerged, [7 => '12']))['rows'], [['0012', '12', '83', '83']]);
$is('教育局 CSV 三科分開', array_column(Upload::rows([$upGeneral], 2, Upload::groups($upRules, [7 => '12', 8 => '13', 9 => '14']))['rows'], 1), ['12', '13', '14']);
// 好成績科目代碼檔（示範資料）
$cat = Catalog::parse([1 => ['科目代碼', '科目名稱', '科目簡稱', '英文名稱', '領域代碼', '領域名稱', '領域簡稱'], 2 => ['4', '自然科學', '自然', 'Science', '4', '自然科學', '自然'], 3 => ['', '', '', '', '', '', ''], 4 => ['18', '本土語', '本土', '', '10', '', ''], 5 => ['19', '綜合活動', '綜合', '', '', '', ''], 6 => ['15', '輔導', '輔導', '', '0', '', '']]);
$is('科目代碼依名稱帶入', array_map(static fn($n) => Catalog::match($cat, $n), ['自然', '自然科學', '本土語文', '綜合', '輔導活動', '體育']), ['4', '4', '18', '19', '15', '']);
$is('科目代碼檔輸出', array_slice(Catalog::sheet($cat), 0, 3), [['科目代碼', '科目名稱', '科目簡稱', '英文名稱', '領域代碼', '領域名稱', '領域簡稱'], [4, '自然科學', '自然', 'Science', 4, '自然科學', '自然'], [18, '本土語', '本土', '', 10, '', '']]);
foreach ([['重複', ['4', 'a'], ['4', 'b']], ['1–9999', ['0', 'a'], ['5', 'b']], ['field_required', ['4', ''], ['5', 'b']]] as [$why, $x1, $x2]) { try { Catalog::parse([1 => ['科目代碼', '科目名稱'], 2 => $x1, 3 => $x2]); $got = ''; } catch (Failure $e) { $got = $e->getMessage(); } $is("科目代碼檔檢查 $why", str_contains($got, $why), true); }
$is('教育局 CSV 格式', Upload::csv([['0012', '2', '73', '67'], ['a,b', '3', '', '']]), "\xEF\xBB\xBF0012,2,73,67\r\n\"a,b\",3,,\r\n");
$person = ['contact/email' => 'ST1234567@cloud.tn.edu.tw', 'namePerson' => '王小明', 'tw/school/id' => '213999', 'du.tw/school/classStr' => "[{sid:\'213999\',gradeId:\'7\',classId:\'12\',classTitle:\'7年12班\'}]"];
$is('OpenID 學生', Openid::person($person), ['account' => 'st1234567', 'name' => '王小明', 'school' => '213999', 'grade' => 7, 'class_no' => 12]);
$is('OpenID 另一種班級欄位', Openid::person(['du.tw/school/classStr' => '', '.tw/axschema/grade' => '8', '.tw/axschema/class' => '03'] + $person)['class_no'], 3);
foreach (['教師' => ['contact/email' => 'st1234567@tn.edu.tw'], '六碼' => ['contact/email' => 'st123456@cloud.tn.edu.tw'], '缺姓名' => ['namePerson' => ''], '缺班級' => ['du.tw/school/classStr' => '']] as $k => $x) { $is('OpenID 拒絕' . $k, Openid::person($x + $person), null); }
$is('只採用已簽章屬性', Openid::attributes(['openid_signed' => 'ax.type.a,ax.value.a,ax.type.b', 'openid_ax_type_a' => 'http://axschema.org/namePerson', 'openid_ax_value_a' => '甲', 'openid_ax_type_b' => 'http://axschema.org/contact/email', 'openid_ax_value_b' => 'x@y', 'openid_sreg_fullname' => '乙']), ['namePerson' => '甲']);
$is('班級名稱對應', array_map(static fn($x) => Openid::class_no($x, 7), ['701', '0712', '7年3班', '801', '忠班', '1701']), [1, 12, 3, 0, 0, 0]);
$is('姓名比對', [Openid::same_name('王 小　明', '王小明'), Openid::same_name('', ''), Openid::same_name('王o明', '王小明')], [true, false, false]);
foreach (['12345678', '87654321', 'aaaaaaaa', 'family_a1', 'password', 'short', str_repeat('長', 25)] as $x) { $fails("弱密碼 $x", static fn() => Parents::password($x, $x, 'family_a')); }
$is('密碼原樣雜湊', password_verify('  <b>安全 pass', Parents::password('  <b>安全 pass', '  <b>安全 pass', 'family_a')), true);
$tmp = tempnam(sys_get_temp_dir(), 'rgt');
$rows = [['學號', '姓名', '分數'], ['0012', '王<小>&明', 85.5], ['0013', '=1+1', ''], ['0014', '𡋾', 100]];
file_put_contents($tmp, Sheet::build($rows));
$is('XLSX 往返', Sheet::read($tmp), [1 => ['學號', '姓名', '分數'], 2 => ['0012', '王<小>&明', '85.5'], 3 => ['0013', '=1+1', ''], 4 => ['0014', '𡋾', '100']]);
if (isset($argv[1])) { copy($tmp, $argv[1]); }
file_put_contents($tmp, mb_convert_encoding("學號,姓名\r\n01,\"許,功蓋\"\r\n", 'CP950', 'UTF-8'));
$is('Big5 CSV', Sheet::read($tmp), [1 => ['學號', '姓名'], 2 => ['01', '許,功蓋']]);
file_put_contents($tmp, "\xEF\xBB\xBF學號,姓名\n\n01,甲\n");
$is('空列保留列號', array_keys(Sheet::read($tmp)), [1, 3]);
file_put_contents($tmp, "\xD0\xCF\x11\xE0xxxx"); $fails('xls', static fn() => Sheet::read($tmp), '.xls');
$z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE); $z->addFromString('xl/workbook.xml', '<!DOCTYPE a [<!ENTITY b SYSTEM "file:///etc/passwd">]><a>&b;</a>'); $z->close();
$fails('XXE', static fn() => Sheet::read($tmp), '無法讀取');
$fails('缺欄', static fn() => Sheet::records([1 => ['姓名'], 2 => ['x']], ['student_no' => '學號'], ['student_no']), '學號');
unlink($tmp);
// 段次：分段、狀態推算與時間
$c = static fn($id, $e) => ['id' => $id, 'is_exam' => $e, 'name' => ($e ? '段考' : '平時') . $id];
$ids = static fn($list) => array_map(static fn($p) => array_column($p, 'id'), Periods::split($list));
$is('分段：平時、段考交錯', $ids([$c(1, 0), $c(2, 1), $c(3, 0), $c(4, 1)]), [1 => [1, 2], 2 => [3, 4]]);
$is('分段：最後的平時併入', $ids([$c(1, 0), $c(2, 1), $c(3, 1), $c(4, 0)]), [1 => [1, 2], 2 => [3, 4]]);
$is('分段：沒有段考', [$ids([$c(1, 0), $c(2, 0)]), Periods::split([])], [[1 => [1, 2]], []]);
$is('段次名稱', Periods::name([$c(1, 0), $c(2, 1), $c(3, 0)]), '段考2');
$st = static function (array $row, int $now) { $s = Periods::state($row, $now); return ($s['locked'] ? '鎖' : ($s['waiting'] ? '等' : '開')) . ($s['published'] ? '公' : '') . ($s['visible'] ? '見' : '') . ($s['ended'] ? '過' : '') . ($s['draft'] ? '稿' : ''); };
$is('沒有設定', $st([], 1000), '開稿');
$is('手動鎖定', $st(['locked' => 1, 'locked_at' => 900], 1000), '鎖稿');
$is('手動鎖定並公布', $st(['locked' => 1, 'locked_at' => 900, 'published' => 1, 'published_at' => 950], 1000), '鎖公見');
$is('公布後取消鎖定就看不到', $st(['locked' => 0, 'locked_at' => 960, 'published' => 1, 'published_at' => 950], 1000), '開公稿');
$w = ['entry_from' => 1000, 'entry_to' => 2000, 'view_from' => 3000, 'view_to' => 4000];
$is('時間到自動切換', array_map(static fn($t) => $st($w, $t), [999, 1000, 2059, 2060, 2999, 3000, 4059, 4060]), ['等稿', '開稿', '開稿', '鎖稿', '鎖稿', '鎖公見', '鎖公見', '鎖過']);
$is('登錄期間手動鎖定', array_map(static fn($t) => $st(['locked' => 1, 'locked_at' => 1500] + $w, $t), [1400, 1500, 2500]), ['開稿', '鎖稿', '鎖稿']);
$is('截止後手動開放，查詢時間到仍不公布', array_map(static fn($t) => $st(['locked' => 0, 'locked_at' => 2500] + $w, $t), [2400, 2500, 3500]), ['鎖稿', '開稿', '開公稿']);
$is('提早手動公布', array_map(static fn($t) => $st(['published' => 1, 'published_at' => 2500] + $w, $t), [2500, 3500, 4060]), ['鎖公見', '鎖公見', '鎖過']);
$is('手動取消公布不會又自動公布', array_map(static fn($t) => $st(['published' => 0, 'published_at' => 3500] + $w, $t), [3400, 3500, 3900]), ['鎖公見', '鎖稿', '鎖稿']);
$is('查詢開始前取消公布，時間到仍自動公布', array_map(static fn($t) => $st(['published' => 0, 'published_at' => 2500] + $w, $t), [2600, 3000]), ['鎖稿', '鎖公見']);
$is('查詢結束後可手動再公布', $st(['published' => 1, 'published_at' => 5000] + $w, 5000), '鎖公見');
$is('查詢沒有結束時間', $st(['view_to' => 0] + $w, 2000000000), '鎖公見');
$is('臺灣時間', [Periods::time('2026-11-04T23:59'), Periods::time('')], [gmmktime(15, 59, 0, 11, 4, 2026), 0]);
foreach (['2026-02-30T00:00', '2026-11-04', '115-11-04T00:00', '2026-11-04T24:00', '1999-12-31T00:00', 'x'] as $x) { $fails("時間格式 $x", static fn() => Periods::time($x), '格式'); }
$ver = static fn(...$t) => static fn() => Periods::verify(array_combine(['entry_from', 'entry_to', 'view_from', 'view_to'], $t), '甲');
foreach ([[1, 0, 0, 0, '一起填'], [0, 1, 0, 0, '一起填'], [0, 0, 0, 1, '查詢開始'], [2, 1, 0, 0, '早於'], [0, 0, 2, 1, '早於'], [1, 2, 2, 3, '晚於']] as $t) { $m = array_pop($t); $fails('時間不合理 ' . implode(',', $t), $ver(...$t), $m); }
$ver(1, 2, 3, 0)(); $ver(0, 0, 0, 0)(); $ver(0, 0, 5, 9)();
echo "$n checks, $bad failed\n"; exit($bad ? 1 : 0);
