<!DOCTYPE html><html lang="zh-Hant"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><{$rg.title}></title>
<link rel="stylesheet" href="<{$rg_base}>assets/notice.css?v=<{$rg_version}>">
<style>@page{size:A4 landscape;margin:9mm 10mm}</style></head><body class="wide">
<div class="bar"><button type="button" onclick="print()"><{$smarty.const._MD_ROKIGRADES_PRINT}></button> <{$rg.count|string_format:$smarty.const._MD_ROKIGRADES_NOTICE_COUNT}><{if $rg.draft}><p class="warn"><{$smarty.const._MD_ROKIGRADES_NOTICE_DRAFT}></p><{/if}><{if $rg.school === ""}><p class="warn"><{$smarty.const._MD_ROKIGRADES_NOTICE_NO_SCHOOL}></p><{/if}></div>
<{foreach $rg.sheets as $s}><section class="sheet">
<h3><{$rg.title}></h3>
<div class="who"><span><{$s.full}>　<{$smarty.const._MD_ROKIGRADES_NOTICE_STUDENT}>：<{$s.name}></span><span><{$smarty.const._MD_ROKIGRADES_NOTICE_DATE}>：<{$rg.date}></span></div>
<table class="main">
<caption style="caption-side: top;"><span class="off"><{$rg.title}></span></caption>
<thead><tr><th scope="row" class="head"><{$smarty.const._MD_ROKIGRADES_NOTICE_DOMAIN}></th><{foreach $s.heads as $h}><th scope="colgroup" colspan="<{$h.span}>"><{$h.name}></th><{/foreach}></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_SUBJECT}></th><{foreach $s.columns as $c}><th scope="col" class="plain"><{$c.name}></th><{/foreach}></tr></thead>
<tbody><tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_PERIODS}></th><{foreach $s.columns as $c}><td><{$c.periods}></td><{/foreach}></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_DAILY}></th><{foreach $s.daily as $x}><td><{$x}></td><{/foreach}></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_REGULAR}></th><{foreach $s.exam as $x}><td><{$x}></td><{/foreach}></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_AVERAGE}></th><{foreach $s.domains as $d}><td class="big" colspan="<{$d.span}>"><{$d.average}></td><{/foreach}></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_NOTE}></th><{foreach $s.domains as $d}><td colspan="<{$d.span}>"><{$d.note}></td><{/foreach}></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_PASSED_HEAD}></th><td class="big" colspan="<{$s.width}>"><{$s.passed|string_format:$smarty.const._MD_ROKIGRADES_NOTICE_PASSED}></td></tr>
<tr><th scope="row"><{$smarty.const._MD_ROKIGRADES_NOTICE_EXPLAIN}></th><td class="text" colspan="<{$s.width}>"><{foreach $rg.explain as $n}><p><{$n|regex_replace:"/__(.+?)__/u":"<u>\$1</u>"}></p><{/foreach}></td></tr></tbody></table>
<hr>
<div class="reply"><div class="label"><{$smarty.const._MD_ROKIGRADES_NOTICE_SCHOOL_NOTE}></div><ol><{foreach $rg.notes as $n}><li><{$n|regex_replace:"/__(.+?)__/u":"<u>\$1</u>"}></li><{/foreach}></ol>
<div class="label"><{$smarty.const._MD_ROKIGRADES_NOTICE_OPINION}></div><div class="opinion"><span><{$s.full}>　<{$smarty.const._MD_ROKIGRADES_NOTICE_STUDENT}>：<{$s.name}></span><span class="sign"><{$smarty.const._MD_ROKIGRADES_NOTICE_SIGN}></span></div></div>
</section><{/foreach}></body></html>
