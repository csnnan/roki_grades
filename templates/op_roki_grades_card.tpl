<{assign var=c value=$rg.card}>
<h3><{$c.name}> <{$c.term}></h3>
<p><{$smarty.const._MD_ROKIGRADES_CLASS}> <{$c.class}>　<{$smarty.const._MD_ROKIGRADES_SEAT}> <{$c.seat_no}>　<{$smarty.const._MD_ROKIGRADES_STUDENT_NO}> <{$c.student_no}></p>
<{include file="db:sub_roki_grades_card.tpl" c=$c}>
<{foreach $c.sheets as $k}><h4><{$k.title}></h4>
<{include file="db:sub_roki_grades_sheet.tpl" k=$k}>
<p><a class="btn btn-secondary" href="<{$rg_base}><{$rg.dir}>card.php?op=sheet_print&amp;student=<{$rg.student}>&amp;term=<{$rg.term}>&amp;scope=<{$k.scope}>&amp;kind=<{$k.kind}>" target="_blank" rel="noopener" title="<{$smarty.const._MD_ROKIGRADES_NEW_WINDOW}>"><{$smarty.const._MD_ROKIGRADES_PRINT}> <{$k.title}></a></p><{/foreach}>
<div class="rg-bar"><a class="btn btn-secondary" href="<{$rg_base}><{$rg.dir}>index.php"><{$smarty.const._MD_ROKIGRADES_BACK}></a><a class="btn btn-secondary" href="<{$rg_base}><{$rg.dir}>card.php?op=card_print&amp;student=<{$rg.student}>&amp;term=<{$rg.term}>" target="_blank" rel="noopener" title="<{$smarty.const._MD_ROKIGRADES_NEW_WINDOW}>"><{$smarty.const._MD_ROKIGRADES_PRINT}></a></div>
