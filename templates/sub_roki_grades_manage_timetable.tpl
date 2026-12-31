<{assign var=p value=$rg.plan}><h3><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CHECK}></h3>
<p><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CHECK_HELP}></p>
<ul><li><{$smarty.const._AM_ROKIGRADES_TIMETABLE_KIND}><{$p.kind}></li><li><{$p.rooms|string_format:$smarty.const._AM_ROKIGRADES_TIMETABLE_ROOMS}></li>
<{if $p.missing}><li><span class="rg-warn"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_MISSING}></span> <{$p.missing}></li><{/if}>
<{if $p.rest}><li><span class="rg-warn"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_REST}></span> <{$p.rest}></li><{/if}>
<{if $p.none}><li><span class="rg-warn"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_NONE}></span> <{$p.none}></li><{/if}>
<{foreach $p.locked as $x}><li><span class="rg-warn"><{$x}></span></li><{/foreach}>
<{if $p.lost}><li><span class="rg-warn"><{$p.lost|string_format:$smarty.const._AM_ROKIGRADES_TIMETABLE_LOST}></span></li><{/if}><{if $p.moved}><li><span class="rg-warn"><{$p.moved|string_format:$smarty.const._AM_ROKIGRADES_TIMETABLE_LOST_HOMEROOM}></span></li><{/if}></ul>
<form method="post" action="<{$rg_base}><{$page}>?term=<{$rg.term.id}>"><{$rg_token}><input type="hidden" name="op" value="<{if $p.homeroom}>timetable_homerooms<{else}>timetable_courses<{/if}>"><input type="hidden" name="data" value="<{$p.data}>">
<{if !$p.homeroom}>
<{if $p.count}><p class="rg-check"><input id="rg-homeroom-too" type="checkbox" name="homerooms" value="1" checked><label for="rg-homeroom-too"><{$p.count|string_format:$smarty.const._AM_ROKIGRADES_TIMETABLE_HOMEROOM_TOO}></label></p><{/if}>
<h4><{$smarty.const._AM_ROKIGRADES_TIMETABLE_SUBJECTS_TITLE}></h4><p><{$smarty.const._AM_ROKIGRADES_TIMETABLE_SUBJECTS_HELP}></p>
<{if $p.weighted}><p class="rg-check"><input id="rg-weights" type="checkbox" name="weights" value="1" checked><label for="rg-weights"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_WEIGHTS}></label></p><{/if}>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$smarty.const._AM_ROKIGRADES_TIMETABLE_SUBJECTS_TITLE}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_SUBJECTS_TITLE}></caption>
<thead><tr><th scope="col"><{$smarty.const._MD_ROKIGRADES_IMPORT}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_LABEL}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_GRADES}></th><{if $p.weighted}><th scope="col"><{$smarty.const._MD_ROKIGRADES_CITY_TOTAL}></th><{/if}><th scope="col"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_NAME}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_DOMAIN}></th></tr></thead><tbody>
<{foreach $p.subjects as $s}><tr><td><label class="rg-cell"><input type="checkbox" name="pick[<{$s.id}>]" value="1" aria-label="<{$smarty.const._MD_ROKIGRADES_IMPORT}> <{$s.label}>"<{if $s.chosen}> checked<{/if}>></label></td><th scope="row"><{$s.label}></th><td><{$s.grades}></td><{if $p.weighted}><td><{foreach $s.weights as $w}><{$w}><br><{/foreach}></td><{/if}>
<td><input class="name" name="name[<{$s.id}>]" value="<{$s.name}>" maxlength="40" aria-label="<{$s.label}> <{$smarty.const._AM_ROKIGRADES_TIMETABLE_NAME}>"></td><td><input class="name" name="domain[<{$s.id}>]" value="<{$s.domain}>" maxlength="40" aria-label="<{$s.label}> <{$smarty.const._MD_ROKIGRADES_DOMAIN}>"></td></tr><{/foreach}>
</tbody></table></div>
<{if $p.conflicts}><h4><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CONFLICTS}></h4><p><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CONFLICTS_HELP}></p>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$smarty.const._AM_ROKIGRADES_TIMETABLE_CONFLICTS}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CONFLICTS}></caption>
<thead><tr><th scope="col"><{$smarty.const._MD_ROKIGRADES_CLASS}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_SUBJECT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_TEACHER}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_PERIODS}></th></tr></thead><tbody>
<{foreach $p.conflicts as $x}><tr><td><{$x.room}></td><th scope="row"><{$x.subject}></th><td><select class="form-select" name="who[<{$x.key}>]" aria-label="<{$x.room}> <{$x.subject}> <{$smarty.const._MD_ROKIGRADES_TEACHER}>"><{foreach $x.teachers as $t}><option value="<{$t.id}>"><{$t.name}>（<{$t.periods}>）</option><{/foreach}></select></td>
<td><input class="score" name="periods[<{$x.key}>]" value="<{$x.periods}>" inputmode="decimal" maxlength="5" aria-label="<{$x.room}> <{$x.subject}> <{$smarty.const._MD_ROKIGRADES_PERIODS}>"></td></tr><{/foreach}>
</tbody></table></div><{/if}>
<{if $p.changes}><h4><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CHANGES}></h4><ul><{foreach $p.changes as $x}><li><{$x}></li><{/foreach}></ul>
<p class="rg-check"><input id="rg-changes" type="checkbox" name="changes" value="1"><label for="rg-changes"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CHANGES_APPLY}></label></p><{/if}>
<{/if}>
<h4><{$smarty.const._AM_ROKIGRADES_TIMETABLE_TEACHERS}></h4><p><{$smarty.const._AM_ROKIGRADES_TIMETABLE_TEACHERS_HELP}></p>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-teachers"}>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$smarty.const._AM_ROKIGRADES_TIMETABLE_TEACHERS}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_TEACHERS}></caption>
<thead><tr><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_WORK}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_TEACHER_ACCOUNT}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_HINT}></th></tr></thead><tbody id="rg-teachers">
<{foreach $p.teachers as $t}><tr><th scope="row"><{$t.name}></th><td><{if $t.rooms}><{$smarty.const._AM_ROKIGRADES_TIMETABLE_HOMEROOM_OF}><{$t.rooms}><{/if}><{if $t.rooms and !$p.homeroom}><br><{/if}><{if !$p.homeroom}><{$t.count|string_format:$smarty.const._AM_ROKIGRADES_SIMULATE_COURSES}><{/if}></td>
<td><input class="name" name="uname[<{$t.id}>]" value="<{$t.uname}>" maxlength="60" autocomplete="off" aria-label="<{$t.name}> <{$smarty.const._AM_ROKIGRADES_TEACHER_ACCOUNT}>"></td>
<td><{foreach $t.hints as $h}><label class="rg-cell"><input type="checkbox" name="accept[<{$t.id}>]" value="<{$h.uname}>" aria-label="<{$smarty.const._AM_ROKIGRADES_TIMETABLE_USE}> <{$h.uname}>"> <{$smarty.const._AM_ROKIGRADES_TIMETABLE_USE}> <{$h.uname}><{if $h.groups}>（<{$h.groups}>）<{/if}></label><{/foreach}><{if $t.wait}><small class="rg-warn"><{if $t.alone}><{$t.wait|string_format:$smarty.const._AM_ROKIGRADES_TEACHER_WAIT}><{else}><{$t.wait|string_format:$smarty.const._AM_ROKIGRADES_TEACHER_WAIT_MANY}><{/if}></small><{/if}></td></tr><{/foreach}>
</tbody></table></div>
<{include file="db:sub_roki_grades_manage_mask.tpl" id="rg-mask" help=$smarty.const._AM_ROKIGRADES_MASK_TEACHERS}>
<input type="hidden" name="complete" value="1"><button type="submit" class="btn btn-primary"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_SAVE}></button></form>
<p><a class="btn btn-secondary" href="<{$rg_base}><{$page}>?term=<{$rg.term.id}>"><{$smarty.const._AM_ROKIGRADES_TIMETABLE_CANCEL}></a></p>
