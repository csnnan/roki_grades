<h3><{$rg.title}></h3>
<{if $rg.error}><div id="rg-error" class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<{if $rg.proxy}><div class="rg-note"><{$smarty.const._MD_ROKIGRADES_PROXY_NOTICE}></div><{/if}>
<{if $rg.locked}><div class="rg-note"><{$smarty.const._MD_ROKIGRADES_LOCKED_NOTICE}></div><{else}><p><{$smarty.const._MD_ROKIGRADES_COURSE_HELP}></p><p><{$smarty.const._MD_ROKIGRADES_ENTRY_HELP}></p><{if $rg.is_exam}><p><{$smarty.const._MD_ROKIGRADES_EXAM_ENTRY_HELP}></p><{/if}><{/if}>
<{if $rg.periods}><ul class="rg-legend"><{foreach $rg.periods as $p}><li><strong><{$p.name}></strong>：<{$p.text}></li><{/foreach}></ul><{/if}>
<form method="post" action="<{$rg_base}>course.php?id=<{$rg.id}>"><{$rg_token}>
<input type="hidden" name="op" value="score_update"><input type="hidden" name="base" value="<{$rg.base}>">
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.title}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.title}></caption>
<thead><tr><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_SEAT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_STUDENT_NO}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><{foreach $rg.heads as $h}><th scope="col" class="n"><{$h}></th><{/foreach}><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_FINAL}></th></tr></thead>
<tbody><{foreach $rg.students as $s}><tr><td class="n"><{$s.seat_no}></td><td><{$s.student_no}></td><th scope="row"><{$s.name}></th>
<{foreach $s.cells as $x}><td class="n"><{if $x.locked}><{$x.text}><{else}><input class="score" name="s[<{$s.id}>][<{$x.key}>]" value="<{$x.text}>" autocomplete="off" pattern="\s*((<{$smarty.const._MD_ROKIGRADES_MARK_MAKEUP}>\s*)?(100(\.0{1,2})?|\d{1,2}(\.\d{1,2})?)|<{$smarty.const._MD_ROKIGRADES_MARK_ABSENT}>|<{$smarty.const._MD_ROKIGRADES_MARK_EXCUSED}>)?\s*" aria-label="<{$s.name}> <{$x.name}>"><{/if}></td><{/foreach}>
<td class="n"><{$s.final}></td></tr><{/foreach}></tbody>
</table></div>
<input type="hidden" name="complete" value="1">
<div class="rg-bar"><{if !$rg.locked}><button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button><{/if}>
<a class="btn btn-secondary" href="<{$rg_base}>course.php?op=score_export&amp;id=<{$rg.id}>"><{$smarty.const._MD_ROKIGRADES_EXPORT}></a></div>
</form>
<{if !$rg.locked}><h4><{$smarty.const._MD_ROKIGRADES_IMPORT}></h4><p><{$smarty.const._MD_ROKIGRADES_IMPORT_SCORES_HELP}></p>
<form method="post" enctype="multipart/form-data" action="<{$rg_base}>course.php?id=<{$rg.id}>"><{$rg_token}><input type="hidden" name="op" value="score_import">
<p><label for="rg-file"><{$smarty.const._MD_ROKIGRADES_FILE}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-file" class="form-control" type="file" name="file" accept=".xlsx,.csv" required></p><button type="submit" class="btn btn-secondary"><{$smarty.const._MD_ROKIGRADES_IMPORT}></button></form><{/if}>
<p><a class="btn btn-secondary" href="<{$rg_base}>index.php"><{$smarty.const._MD_ROKIGRADES_BACK}></a></p>
