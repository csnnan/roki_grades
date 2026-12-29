<!DOCTYPE html><html lang="zh-Hant"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><{$rg.title}></title>
<link rel="stylesheet" href="<{$rg_base}>assets/notice.css?v=<{$rg_version}>">
<style>@page{size:A4 portrait;margin:10mm 11mm}</style></head><body class="tall">
<div class="bar"><button type="button" onclick="print()"><{$smarty.const._MD_ROKIGRADES_PRINT}></button> <{$rg.count|string_format:$smarty.const._MD_ROKIGRADES_NOTICE_COUNT}><{if $rg.draft}><p class="warn"><{$smarty.const._MD_ROKIGRADES_NOTICE_DRAFT}></p><{/if}><{if $rg.school === ""}><p class="warn"><{$smarty.const._MD_ROKIGRADES_NOTICE_NO_SCHOOL}></p><{/if}></div>
<{foreach $rg.sheets as $s}><section class="sheet">
<h3><{$rg.title}></h3>
<div class="who"><span><{$s.short}>　<{$smarty.const._MD_ROKIGRADES_NOTICE_STUDENT_NAME}>：<{$s.name}></span><span><{$smarty.const._MD_ROKIGRADES_NOTICE_DATE}>：<{$rg.date}></span></div>
<table class="main">
<caption style="caption-side: top;"><span class="off"><{$rg.title}></span></caption>
<thead><tr><th scope="col" class="split"><span><{$smarty.const._MD_ROKIGRADES_NOTICE_SUBJECT}></span><span><{$smarty.const._MD_ROKIGRADES_NOTICE_SCORE_HEAD}></span></th><{foreach $rg.names as $n}><th scope="col"><{$n}></th><{/foreach}><th scope="col"><{$smarty.const._MD_ROKIGRADES_NOTICE_TOTAL}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NOTICE_MEAN}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NOTICE_PR}></th></tr></thead>
<tbody><tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_SCORE}></th><{foreach $s.cells as $x}><td><{$x}></td><{/foreach}><td><{$s.sum}></td><td><{$s.average}></td><td><{$s.pr}></td></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_CLASS_AVERAGE}></th><{foreach $s.class_average as $x}><td><{$x}></td><{/foreach}><td>-</td></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_GRADE_AVERAGE}></th><{foreach $rg.grade_average as $x}><td><{$x}></td><{/foreach}><td>-</td></tr>
<tr class="notes"><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_SCHOOL_NOTE}></th><td class="text" colspan="<{$rg.width}>"><ul><{foreach $rg.notes as $n}><li><{$n|regex_replace:"/__(.+?)__/u":"<u>\$1</u>"}></li><{/foreach}></ul></td></tr></tbody></table>
<div class="pair"><div><table class="small">
<caption style="caption-side: top;"><{$rg.counted|string_format:$smarty.const._MD_ROKIGRADES_NOTICE_BANDS}></caption>
<thead><tr><th scope="col" class="split"><span><{$smarty.const._MD_ROKIGRADES_NOTICE_SUBJECT}></span><span><{$smarty.const._MD_ROKIGRADES_NOTICE_ITEM}></span></th><{foreach $rg.names as $n}><th scope="col" class="narrow"><{$n}></th><{/foreach}></tr></thead>
<tbody><{foreach $rg.bands as $b}><tr><th scope="row"><{$b.name}></th><{foreach $b.cells as $x}><td><{$x}></td><{/foreach}></tr><{/foreach}></tbody></table>
<{if $rg.left}><p><{$rg.left|string_format:$smarty.const._MD_ROKIGRADES_NOTICE_LEFT}></p><{/if}></div>
<div><table class="small">
<caption style="caption-side: top;"><{$smarty.const._MD_ROKIGRADES_NOTICE_NORMS_TITLE}></caption>
<thead><tr><th scope="col" class="split"><span><{$smarty.const._MD_ROKIGRADES_NOTICE_SUBJECT}></span><span><{$smarty.const._MD_ROKIGRADES_NOTICE_ITEM}></span></th><{foreach $rg.names as $n}><th scope="col"><{$n}></th><{/foreach}><th scope="col"><{$smarty.const._MD_ROKIGRADES_NOTICE_TOTAL}></th></tr></thead>
<tbody><{foreach $rg.norms as $b}><tr><th scope="row"><{$b.name}></th><{foreach $b.cells as $x}><td><{$x}></td><{/foreach}></tr><{/foreach}></tbody></table>
<{foreach $rg.help as $n}><p><{$n}></p><{/foreach}></div></div>
<hr>
<div class="receipt"><p class="mid"><{$rg.number|string_format:$smarty.const._MD_ROKIGRADES_NOTICE_RECEIPT}></p>
<p><{$smarty.const._MD_ROKIGRADES_NOTICE_CLASS}><{$s.full}>　<{$smarty.const._MD_ROKIGRADES_NOTICE_NAME}><u><{$s.name}></u></p><p><{$smarty.const._MD_ROKIGRADES_NOTICE_SIGN}><span class="line"></span></p></div>
</section><{/foreach}></body></html>
