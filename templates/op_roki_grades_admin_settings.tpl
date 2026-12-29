<div class="rg rg-admin"><div class="rg-head"><h3 class="rg-title"><{$smarty.const._MD_ROKIGRADES_TITLE}></h3><span class="rg-version">v<{$rg_version}></span></div>
<{include file="db:sub_roki_grades_simulating.tpl"}>
<{if $rg.error}><div id="rg-error" class="rg-note" role="alert"><{$rg.error|nl2br}></div><{/if}>
<p class="rg-admin-intro"><{$smarty.const._AM_ROKIGRADES_BACKEND_HELP}> <a class="btn btn-secondary" href="<{$rg_base}>index.php"><{$smarty.const._AM_ROKIGRADES_BACKEND_FRONT}></a></p>
<ol class="rg-seq">
<li><a href="#rg-admin-school"><strong>1</strong><span><{$smarty.const._AM_ROKIGRADES_SCHOOL}></span><{if $rg.school}><em class="rg-done"><{$smarty.const._AM_ROKIGRADES_BACKEND_DONE}></em><{else}><em class="rg-todo"><{$smarty.const._AM_ROKIGRADES_BACKEND_TODO}></em><{/if}></a></li>
<{if $rg.term}><li><a href="#rg-admin-level"><strong>2</strong><span><{$smarty.const._AM_ROKIGRADES_LEVEL}></span><em class="rg-done">✓</em></a></li>
<li><a href="#rg-admin-catalog"><strong>3</strong><span><{$smarty.const._AM_ROKIGRADES_CATALOG}></span><{if $rg.catalog}><em class="rg-done"><{$rg.catalog|@count|string_format:$smarty.const._AM_ROKIGRADES_BACKEND_COUNT}></em><{else}><em class="rg-todo"><{$smarty.const._AM_ROKIGRADES_BACKEND_IMPORT}></em><{/if}></a></li>
<li><a href="#rg-admin-subjects"><strong>4</strong><span><{$smarty.const._AM_ROKIGRADES_BACKEND_SUBJECTS}></span><{if $rg.gaps}><em class="rg-todo"><{$smarty.const._AM_ROKIGRADES_BACKEND_GAPS}></em><{else}><em class="rg-done">✓</em><{/if}></a></li><{/if}>
</ol>
<section class="rg-admin-card" aria-labelledby="rg-admin-school">
<h4 id="rg-admin-school"><span class="rg-step-no" aria-hidden="true">1</span><{$smarty.const._AM_ROKIGRADES_SCHOOL}></h4>
<p><{$smarty.const._AM_ROKIGRADES_SCHOOL_HELP}></p>
<form method="post" action="<{$rg_base}>admin/index.php<{if $rg.term}>?term=<{$rg.term.id}><{/if}>" class="rg-bar"><{$rg_token}><input type="hidden" name="op" value="school_update">
<label for="rg-school"><{$smarty.const._AM_ROKIGRADES_SCHOOL}></label><input id="rg-school" name="school" value="<{$rg.school}>" inputmode="numeric" maxlength="6" pattern="\d{6}" autocomplete="off">
<button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button></form>
</section>
<{if !$rg.term}><p><{$smarty.const._MD_ROKIGRADES_TERM_MISSING}></p><{else}>
<section class="rg-admin-card<{if !$rg.school}> is-later<{/if}>" aria-labelledby="rg-admin-level">
<h4><{$smarty.const._AM_ROKIGRADES_BACKEND_TERM}></h4>
<{include file="db:sub_roki_grades_term.tpl" page="admin/index.php"}>
<h4 id="rg-admin-level"><span class="rg-step-no" aria-hidden="true">2</span><{$smarty.const._AM_ROKIGRADES_LEVEL}></h4>
<p><{$smarty.const._AM_ROKIGRADES_LEVEL_HELP}></p>
<form method="post" action="<{$rg_base}>admin/index.php?term=<{$rg.term.id}>" class="rg-bar"><{$rg_token}><input type="hidden" name="op" value="level_update"><label for="rg-level"><{$smarty.const._AM_ROKIGRADES_LEVEL}></label>
<select id="rg-level" name="level"><{foreach $rg.levels as $l}><option value="<{$l.key}>"<{if $l.chosen}> selected<{/if}>><{$l.name}></option><{/foreach}></select><button type="submit" class="btn btn-secondary"><{$smarty.const._AM_ROKIGRADES_SWITCH}></button></form>
</section>
<section class="rg-admin-card<{if !$rg.school}> is-later<{/if}>" aria-labelledby="rg-admin-catalog">
<h4 id="rg-admin-catalog"><span class="rg-step-no" aria-hidden="true">3</span><{$smarty.const._AM_ROKIGRADES_CATALOG}></h4>
<p><{$smarty.const._AM_ROKIGRADES_CATALOG_HELP}></p>
<form method="post" enctype="multipart/form-data" action="<{$rg_base}>admin/index.php?term=<{$rg.term.id}>" class="rg-bar"><{$rg_token}><input type="hidden" name="op" value="catalog_import">
<label for="rg-catalog"><{$smarty.const._MD_ROKIGRADES_FILE}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-catalog" type="file" name="file" accept=".xlsx,.csv" required><button type="submit" class="btn btn-primary"><{$smarty.const._AM_ROKIGRADES_CATALOG_IMPORT}></button></form>
<{if $rg.catalog}><p><a class="btn btn-secondary" href="<{$rg_base}>admin/index.php?op=catalog_export&amp;term=<{$rg.term.id}>"><{$smarty.const._AM_ROKIGRADES_CATALOG_EXPORT}></a></p>
<details><summary><{$rg.catalog|@count|string_format:$smarty.const._AM_ROKIGRADES_CATALOG_VIEW}></summary><div class="rg-grades"><table class="outer">
<caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_CATALOG}></caption>
<thead><tr><{foreach $rg.columns as $c}><th scope="col"><{$c}></th><{/foreach}></tr></thead><tbody>
<{foreach $rg.catalog as $c}><tr><td><{$c.code}></td><th scope="row"><{$c.name}></th><td><{$c.short}></td><td><{$c.english}></td><td><{$c.domain_code}></td><td><{$c.domain}></td><td><{$c.domain_short}></td></tr><{/foreach}>
</tbody></table></div></details><{/if}>
</section>
<section class="rg-admin-card<{if !$rg.school or !$rg.catalog}> is-later<{/if}>" aria-labelledby="rg-admin-subjects">
<h4 id="rg-admin-subjects"><span class="rg-step-no" aria-hidden="true">4</span><{$smarty.const._AM_ROKIGRADES_BACKEND_SUBJECTS}></h4>
<{if !$rg.grades}><p><{$smarty.const._AM_ROKIGRADES_RULES_NONE}></p><{else}>
<p><{$smarty.const._AM_ROKIGRADES_BACKEND_SUBJECTS_HELP}></p><div class="rg-note"><{$smarty.const._AM_ROKIGRADES_UPLOAD_CODES_HELP}></div>
<{if $rg.gaps}><div class="rg-note"><{foreach $rg.gaps as $n}><p><{$n}></p><{/foreach}></div><{/if}>
<form method="post" action="<{$rg_base}>admin/index.php?term=<{$rg.term.id}>"><{$rg_token}><input type="hidden" name="op" value="subject_update">
<div class="rg-grades"><{foreach $rg.grades as $g}><table class="outer">
<caption style="caption-side: top;"><{$g.grade}> <{$smarty.const._AM_ROKIGRADES_GRADE}></caption>
<thead><tr><th scope="col"><{$smarty.const._AM_ROKIGRADES_BASE}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_SHOWN}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_UPLOAD_CODES}></th></tr></thead><tbody>
<{foreach $g.rows as $s}><tr><th scope="row"><{$s.base}></th><td><input class="name" name="title[<{$g.grade}>][<{$s.id}>]" value="<{$s.name}>" maxlength="40" aria-label="<{$g.grade}> <{$smarty.const._AM_ROKIGRADES_GRADE}> <{$s.base}> <{$smarty.const._AM_ROKIGRADES_SHOWN}>"<{if $g.locked}> disabled<{/if}>></td>
<td><{if $s.first}><input class="score" name="code[<{$g.grade}>][<{$s.id}>]" value="<{$s.code}>" inputmode="numeric" maxlength="4" aria-label="<{$g.grade}> <{$smarty.const._AM_ROKIGRADES_GRADE}> <{$s.label}> <{$smarty.const._AM_ROKIGRADES_UPLOAD_CODES}>"><{if $s.merged}> <{$s.label}><{/if}><{else}><{$s.label|string_format:$smarty.const._AM_ROKIGRADES_BACKEND_MERGED}><{/if}></td></tr><{/foreach}>
<{if $g.locked}><tr><td colspan="3"><{$smarty.const._AM_ROKIGRADES_BACKEND_LOCKED}></td></tr><{/if}></tbody></table><{/foreach}></div>
<input type="hidden" name="complete" value="1"><button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button></form><{/if}>
</section><{/if}><{* 隱藏的提示放最後，放前面會使標題不再是第一個子元素而改變間距。 *}>
<{if $rg_op}><div id="rg-old" hidden data-op="<{$rg_op}>" data-field="<{$rg_field}>" data-old="<{$rg_old}>"></div><{/if}>
<{if $rg_login}><div id="rg-expired" data-who="<{$rg_who}>" class="rg-error" role="alert" tabindex="-1" hidden><{$smarty.const._MD_ROKIGRADES_LOGIN_EXPIRED}> <a href="<{$rg_login}>" target="_blank" rel="noopener"><{$smarty.const._MD_ROKIGRADES_LOGIN_AGAIN}></a></div><{/if}>
</div>
