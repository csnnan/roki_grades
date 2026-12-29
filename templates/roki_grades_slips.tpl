<!DOCTYPE html><html lang="zh-Hant"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><{$smarty.const._MD_ROKIGRADES_TITLE}></title>
<style>body{font-family:"Noto Sans TC","Microsoft JhengHei",sans-serif;margin:1rem;color:#111}.noprint button{min-height:44px;font-size:1.1rem;padding:.4rem 1rem}.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(85mm,1fr))}.slip{border:1px dashed #666;padding:5mm;break-inside:avoid;font-size:10.5pt}.slip p{margin:.3em 0;overflow-wrap:anywhere}.code{font:700 17pt Consolas,monospace;letter-spacing:.06em}@page{margin:10mm}@media print{.noprint{display:none}}</style></head><body>
<p class="noprint"><{$smarty.const._AM_ROKIGRADES_CODES_HELP}> <button type="button" onclick="print()"><{$smarty.const._MD_ROKIGRADES_PRINT}></button></p>
<div class="grid"><{foreach $rg.slips as $s}><div class="slip">
<p><strong><{if $rg.kind == 'guardian'}><{$smarty.const._AM_ROKIGRADES_SLIP_GUARDIAN}><{else}><{$smarty.const._AM_ROKIGRADES_SLIP_STUDENT}><{/if}></strong>　<{$rg.class}>　<{$s.seat_no}>　<{$s.name}></p>
<p class="code"><{$s.code}></p>
<{if $rg.kind == 'guardian'}><p><{$smarty.const._AM_ROKIGRADES_SLIP_PARENT}><br><{$rg.register}></p><p><{$smarty.const._AM_ROKIGRADES_SLIP_PARENT_SITE}><br><{$rg.claim}></p><{else}><p><{$rg.site|string_format:$smarty.const._AM_ROKIGRADES_SLIP_STEPS}><br><{$rg.claim}></p><{/if}>
<p><{$smarty.const._AM_ROKIGRADES_SLIP_EXPIRES}> <{$rg.expires}>。<{if $rg.kind == 'guardian'}><{$smarty.const._AM_ROKIGRADES_SLIP_GUARDIAN_NOTE}><{else}><{$smarty.const._AM_ROKIGRADES_SLIP_STUDENT_NOTE}><{/if}></p>
</div><{/foreach}></div></body></html>
