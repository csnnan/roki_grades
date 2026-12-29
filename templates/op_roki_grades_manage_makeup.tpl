<{if !$rg.term}><p><{$smarty.const._MD_ROKIGRADES_TERM_MISSING}></p><{else}>
<{include file="db:sub_roki_grades_term.tpl" page="makeup.php"}>
<h3><{$smarty.const._MD_ROKIGRADES_FEATURE_MAKEUP}></h3>
<ul class="rg-links"><{foreach $rg.exams as $e}><li><a href="<{$rg_base}>makeup.php?term=<{$rg.term.id}>&amp;exam=<{$e.id}>"<{if $e.id == $rg.scope}> class="on" aria-current="page"<{/if}>><{$e.name}> <{$smarty.const._AM_ROKIGRADES_ABSENCE}></a></li><{/foreach}><li><a href="<{$rg_base}>makeup.php?term=<{$rg.term.id}>"<{if !$rg.scope}> class="on" aria-current="page"<{/if}>><{$smarty.const._AM_ROKIGRADES_MAKEUP_TERM}></a></li></ul>
<{if $rg.scope}><p><{$smarty.const._AM_ROKIGRADES_ABSENCE_HELP}></p>
<{if !$rg.absences.rows}><p><{$smarty.const._AM_ROKIGRADES_ABSENCE_NONE}></p><{else}>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-absences"}>
<form method="post" action="<{$rg_base}>makeup.php?term=<{$rg.term.id}>&amp;exam=<{$rg.scope}>"><{$rg_token}><input type="hidden" name="op" value="absence_update"><input type="hidden" name="base" value="<{$rg.absences.base}>">
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.absences.rows.0.exam}> <{$smarty.const._AM_ROKIGRADES_ABSENCE}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.absences.rows.0.exam}> <{$smarty.const._AM_ROKIGRADES_ABSENCE}></caption>
<thead><tr><th scope="col"><{$smarty.const._MD_ROKIGRADES_CLASS}></th><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_SEAT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_STUDENT_NO}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_SUBJECT}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_KIND}></th><th scope="col" class="n"><{$smarty.const._AM_ROKIGRADES_MAKEUP_SCORE}></th></tr></thead><tbody id="rg-absences">
<{foreach $rg.absences.rows as $r}><tr data-grade="<{$r.grade}>" data-class="<{$r.class_name}>" data-subject="<{$r.subject}>"><td><{$r.class_name}></td><td class="n"><{$r.seat_no}></td><td><{$r.student_no}></td><th scope="row"><{$r.name}></th><td><{$r.subject}></td><td><{$r.item}></td><td class="n"><input class="score" name="a[<{$r.key}>]" value="<{$r.text}>" inputmode="decimal" autocomplete="off" aria-label="<{$r.name}> <{$r.subject}> <{$r.item}> <{$smarty.const._AM_ROKIGRADES_MAKEUP_SCORE}>"></td></tr><{/foreach}>
</tbody></table></div><input type="hidden" name="complete" value="1"><button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button></form><{/if}>
<{else}><p><{$smarty.const._AM_ROKIGRADES_MAKEUP_HELP}></p>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-classes"}>
<ul class="rg-links" id="rg-classes"><{foreach $rg.classes as $k}><li data-grade="<{$k.grade}>"><a href="<{$rg_base}>makeup.php?term=<{$rg.term.id}>&amp;class=<{$k.id}>"<{if $rg.class and $k.id == $rg.class.id}> class="on" aria-current="page"<{/if}>><{$k.name}></a></li><{/foreach}></ul>
<{if $rg.class}><h4><{$rg.class.name}></h4>
<{if !$rg.rows}><p><{$smarty.const._AM_ROKIGRADES_MAKEUP_NONE}></p><{else}>
<{if !$rg.closed}><div class="rg-note"><{$smarty.const._MD_ROKIGRADES_MAKEUP_NEEDS_LOCK}></div><{/if}>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-rows"}>
<form method="post" action="<{$rg_base}>makeup.php?term=<{$rg.term.id}>&amp;class=<{$rg.class.id}>"><{$rg_token}><input type="hidden" name="op" value="makeup_update">
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.class.name}> <{$smarty.const._MD_ROKIGRADES_MAKEUP}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.class.name}> <{$smarty.const._MD_ROKIGRADES_MAKEUP}></caption>
<thead><tr><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_SEAT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_STUDENT_NO}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_DOMAIN}></th><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_ORIGINAL}></th><th scope="col" class="n"><{$smarty.const._AM_ROKIGRADES_MAKEUP_SCORE}></th><th scope="col" class="n"><{$smarty.const._AM_ROKIGRADES_MAKEUP_RESULT}></th></tr></thead><tbody id="rg-rows">
<{foreach $rg.rows as $r}><tr data-domain="<{$r.domain}>"><td class="n"><{$r.seat_no}></td><td><{$r.student_no}></td><th scope="row"><{$r.name}></th><td><{$r.domain}></td><td class="n"><{$r.original}></td><td class="n"><{if $rg.closed}><input class="score" name="m[<{$r.student}>][<{$r.index}>]" value="<{$r.makeup}>" inputmode="decimal" aria-label="<{$r.name}> <{$r.domain}>"><{else}><{$r.makeup}><{/if}></td><td class="n"><{$r.value}></td></tr><{/foreach}>
</tbody></table></div><{if $rg.closed}><button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button><{/if}></form><{/if}><{/if}><{/if}>
<{/if}>
