<{if !$rg.term}><p><{$smarty.const._MD_ROKIGRADES_TERM_MISSING}></p><{else}>
<{include file="db:sub_roki_grades_term.tpl" page="notices.php"}>
<h3><{$smarty.const._MD_ROKIGRADES_NOTICE_PRINT}></h3>
<{if !$rg.grades or !$rg.exams}><p><{$smarty.const._AM_ROKIGRADES_NOTICE_NEED}></p><{else}><p><{$smarty.const._AM_ROKIGRADES_NOTICE_PRINT_HELP}></p>
<form method="get" action="<{$rg_base}>notice.php" target="_blank" class="rg-filter"><input type="hidden" name="op" value="notice_print"><input type="hidden" name="term" value="<{$rg.term.id}>">
<label for="rg-class"><{$smarty.const._MD_ROKIGRADES_CLASS}><select id="rg-class" class="form-select" name="class"><{foreach $rg.grades as $g => $list}><optgroup label="<{$g}> <{$smarty.const._AM_ROKIGRADES_GRADE}>"><{foreach $list as $k}><option value="<{$k.id}>"><{$k.name}></option><{/foreach}><option value="g<{$g}>"><{$g|string_format:$smarty.const._AM_ROKIGRADES_NOTICE_WHOLE}></option></optgroup><{/foreach}></select></label>
<label for="rg-seat"><{$smarty.const._MD_ROKIGRADES_NOTICE_SEAT}><input id="rg-seat" class="form-control" type="number" name="seat" min="1" max="999"></label>
<label for="rg-scope"><{$smarty.const._AM_ROKIGRADES_NOTICE_EXAM_PICK}><select id="rg-scope" class="form-select" name="scope"><{foreach $rg.exams as $e}><option value="<{$e.id}>"><{$e.name}></option><{/foreach}></select></label>
<label for="rg-kind"><{$smarty.const._AM_ROKIGRADES_NOTICE_KIND}><select id="rg-kind" class="form-select" name="kind"><option value="exam"><{$smarty.const._MD_ROKIGRADES_NOTICE_EXAM}></option><option value="city"><{$smarty.const._MD_ROKIGRADES_NOTICE_CITY}></option></select></label>
<button type="submit" class="btn btn-primary" title="<{$smarty.const._MD_ROKIGRADES_NEW_WINDOW}>"><{$smarty.const._MD_ROKIGRADES_NOTICE_PRINT}></button></form><{/if}>
<h3><{$smarty.const._AM_ROKIGRADES_UPLOAD}></h3>
<{if !$rg.grades or !$rg.exams}><p><{$smarty.const._AM_ROKIGRADES_UPLOAD_NEED}></p><{else}><p><{$smarty.const._AM_ROKIGRADES_UPLOAD_HELP}></p>
<form method="get" action="<{$rg_base}>notices.php" class="rg-filter"><input type="hidden" name="op" value="upload_export"><input type="hidden" name="term" value="<{$rg.term.id}>">
<label for="rg-up-class"><{$smarty.const._AM_ROKIGRADES_UPLOAD_RANGE}><select id="rg-up-class" class="form-select" name="class"><{foreach $rg.grades as $g => $list}><optgroup label="<{$g}> <{$smarty.const._AM_ROKIGRADES_GRADE}>"><option value="g<{$g}>"><{$g|string_format:$smarty.const._AM_ROKIGRADES_NOTICE_WHOLE}></option><{foreach $list as $k}><option value="<{$k.id}>"><{$k.name}></option><{/foreach}></optgroup><{/foreach}></select></label>
<label for="rg-up-scope"><{$smarty.const._AM_ROKIGRADES_NOTICE_EXAM_PICK}><select id="rg-up-scope" class="form-select" name="scope"><{foreach $rg.exams as $e}><option value="<{$e.id}>"><{$e.name}></option><{/foreach}></select></label>
<span class="rg-check"><input id="rg-up-blank" type="checkbox" name="blank" value="1"><label for="rg-up-blank"><{$smarty.const._AM_ROKIGRADES_UPLOAD_BLANK}></label></span>
<button type="submit" class="btn btn-primary"><{$smarty.const._AM_ROKIGRADES_UPLOAD_GET}></button></form>
<{if $rg.gaps}><div class="rg-note"><{foreach $rg.gaps as $n}><p><{$n}></p><{/foreach}><p><{$smarty.const._AM_ROKIGRADES_UPLOAD_WHERE}><{if $rg.can.permissions}> <a href="<{$rg_base}>admin/index.php?term=<{$rg.term.id}>"><{$smarty.const._AM_ROKIGRADES_BACKEND}></a><{/if}></p></div><{/if}><{/if}>
<h3><{$smarty.const._AM_ROKIGRADES_NOTICE_SETTINGS}></h3>
<p><{$smarty.const._AM_ROKIGRADES_NOTICE_SETTINGS_HELP}></p>
<form method="post" action="<{$rg_base}>notices.php?term=<{$rg.term.id}>"><{$rg_token}><input type="hidden" name="op" value="notice_update">
<p><label for="rg-school"><{$smarty.const._AM_ROKIGRADES_NOTICE_SCHOOL}></label><input id="rg-school" class="form-control" name="school" value="<{$rg.settings.school}>" maxlength="40"></p>
<{if $rg.exams}><h4><{$smarty.const._AM_ROKIGRADES_NOTICE_DUES}></h4><p><{$smarty.const._AM_ROKIGRADES_NOTICE_DUES_HELP}></p>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.term.label}> <{$smarty.const._AM_ROKIGRADES_NOTICE_DUES}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.term.label}> <{$smarty.const._AM_ROKIGRADES_NOTICE_DUES}></caption>
<thead><tr><th scope="col"><{$smarty.const._AM_ROKIGRADES_NOTICE_EXAM_PICK}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NOTICE_EXAM}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NOTICE_CITY}></th></tr></thead><tbody>
<{foreach $rg.exams as $e}><tr><th scope="row"><{$e.name}></th><td><input type="date" name="due[<{$e.id}>][exam]" value="<{$e.exam_due}>" aria-label="<{$e.name}> <{$smarty.const._MD_ROKIGRADES_NOTICE_EXAM}>"></td><td><input type="date" name="due[<{$e.id}>][city]" value="<{$e.city_due}>" aria-label="<{$e.name}> <{$smarty.const._MD_ROKIGRADES_NOTICE_CITY}>"></td></tr><{/foreach}>
</tbody></table></div><{/if}>
<p><label for="rg-exam-notes"><{$smarty.const._AM_ROKIGRADES_NOTICE_EXAM_NOTES}></label><textarea id="rg-exam-notes" class="form-control" name="exam_notes" rows="4" maxlength="1000"><{$rg.settings.exam_notes}></textarea></p>
<p><label for="rg-city-notes"><{$smarty.const._AM_ROKIGRADES_NOTICE_CITY_NOTES}></label><textarea id="rg-city-notes" class="form-control" name="city_notes" rows="6" maxlength="1500"><{$rg.settings.city_notes}></textarea></p>
<p><label for="rg-city-school"><{$smarty.const._AM_ROKIGRADES_NOTICE_CITY_SCHOOL}></label><textarea id="rg-city-school" class="form-control" name="city_school" rows="4" maxlength="1000"><{$rg.settings.city_school}></textarea></p>
<p><label for="rg-daily"><{$smarty.const._AM_ROKIGRADES_NOTICE_DAILY_RATIO}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-daily" class="score" type="number" name="daily" value="<{$rg.settings.daily}>" min="0" max="100" required></p><p><{$smarty.const._AM_ROKIGRADES_NOTICE_DAILY_HELP}></p>
<button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button></form>
<{/if}>
