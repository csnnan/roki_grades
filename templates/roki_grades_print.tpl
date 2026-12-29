<!DOCTYPE html><html lang="zh-Hant"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><{$smarty.const._MD_ROKIGRADES_TITLE}></title>
<link rel="stylesheet" href="<{$rg_base}>assets/grades.css?v=<{$rg_version}>"><style>body{font-family:"Noto Sans TC","Microsoft JhengHei",sans-serif;margin:1rem;color:#111}.sheet{break-after:page}.sheet:last-of-type{break-after:auto}@page{margin:12mm}@media print{.noprint{display:none}.rg{font-size:11pt}.rg table{font-size:10pt;width:100%}.rg th,.rg td{padding:1.5mm;white-space:normal}}</style></head><body class="rg">
<button type="button" class="btn noprint" onclick="print()"><{$smarty.const._MD_ROKIGRADES_PRINT}></button>
<{foreach $rg.cards as $c}><section class="sheet">
<h3><{$c.term}> <{$smarty.const._MD_ROKIGRADES_FINAL}></h3>
<{if $c.draft}><p class="bad"><{$smarty.const._MD_ROKIGRADES_DRAFT}></p><{/if}>
<p><{$smarty.const._MD_ROKIGRADES_CLASS}> <{$c.class}>　<{$smarty.const._MD_ROKIGRADES_SEAT}> <{$c.seat_no}>　<{$smarty.const._MD_ROKIGRADES_STUDENT_NO}> <{$c.student_no}>　<{$smarty.const._MD_ROKIGRADES_NAME}> <{$c.name}></p>
<{include file="db:sub_roki_grades_card.tpl" c=$c}>
</section><{/foreach}></body></html>
