<div class="rg rg-admin"><div class="rg-head"><h3 class="rg-title"><{$smarty.const._MD_ROKIGRADES_TITLE}></h3><span class="rg-version">v<{$rg_version}></span><a class="btn rg-head-btn" href="<{$rg_base}>index.php"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i><{$smarty.const._AM_ROKIGRADES_BACKEND_FRONT}></a></div>
<{include file="db:sub_roki_grades_simulating.tpl"}>
<{if $rg.error}><div id="rg-error" class="rg-note" role="alert"><{$rg.error|nl2br}></div><{/if}>
<p class="rg-admin-intro"><{$smarty.const._AM_ROKIGRADES_BACKEND_HELP}></p>
<ol class="rg-seq">
<li class="<{if $rg.school}>is-done<{else}>is-todo<{/if}>"><a href="#rg-admin-school"><span class="rg-seq-top"><strong aria-hidden="true"><{if $rg.school}>✓<{else}>1<{/if}></strong><{if $rg.school}><em class="rg-done"><{$smarty.const._AM_ROKIGRADES_BACKEND_DONE}></em><{else}><em class="rg-todo"><{$smarty.const._AM_ROKIGRADES_BACKEND_TODO}></em><{/if}></span><span class="rg-seq-title"><{$smarty.const._AM_ROKIGRADES_SCHOOL}></span></a></li>
<{if $rg.term}><li class="is-done"><a href="#rg-admin-level"><span class="rg-seq-top"><strong aria-hidden="true">✓</strong><em class="rg-done"><{foreach $rg.levels as $l}><{if $l.chosen}><{$l.name}><{/if}><{/foreach}></em></span><span class="rg-seq-title"><{$smarty.const._AM_ROKIGRADES_LEVEL}></span></a></li>
<li class="<{if $rg.catalog}>is-done<{else}>is-todo<{/if}>"><a href="#rg-admin-catalog"><span class="rg-seq-top"><strong aria-hidden="true"><{if $rg.catalog}>✓<{else}>3<{/if}></strong><{if $rg.catalog}><em class="rg-done"><{$rg.catalog|@count|string_format:$smarty.const._AM_ROKIGRADES_BACKEND_COUNT}></em><{else}><em class="rg-todo"><{$smarty.const._AM_ROKIGRADES_BACKEND_IMPORT}></em><{/if}></span><span class="rg-seq-title"><{$smarty.const._AM_ROKIGRADES_CATALOG}></span></a></li>
<li class="<{if $rg.gaps or !$rg.grades}>is-todo<{else}>is-done<{/if}>"><a href="#rg-admin-subjects"><span class="rg-seq-top"><strong aria-hidden="true"><{if $rg.gaps or !$rg.grades}>4<{else}>✓<{/if}></strong><em class="<{if $rg.gaps or !$rg.grades}>rg-todo<{else}>rg-done<{/if}>"><{if $rg.gaps}><{$smarty.const._AM_ROKIGRADES_BACKEND_GAPS}><{elseif !$rg.grades}><{$smarty.const._AM_ROKIGRADES_BACKEND_EMPTY}><{else}><{$smarty.const._MD_ROKIGRADES_SETUP_DONE}><{/if}></em></span><span class="rg-seq-title"><{$smarty.const._AM_ROKIGRADES_BACKEND_SUBJECTS}></span></a></li><{/if}>
</ol>
<section class="rg-admin-card<{if !$rg.school}> is-current<{else}> is-done<{/if}>" aria-labelledby="rg-admin-school">
<div class="rg-card-head"><h4 id="rg-admin-school"><span class="rg-step-no" aria-hidden="true"><{if $rg.school}>✓<{else}>1<{/if}></span><{$smarty.const._AM_ROKIGRADES_SCHOOL}></h4><{if $rg.school}><span class="rg-card-tag rg-done"><{$smarty.const._AM_ROKIGRADES_BACKEND_DONE}></span><{else}><span class="rg-card-tag rg-todo"><{$smarty.const._AM_ROKIGRADES_BACKEND_TODO}></span><{/if}></div>
<p><{$smarty.const._AM_ROKIGRADES_SCHOOL_HELP}></p>
<form method="post" action="<{$rg_base}>admin/index.php<{if $rg.term}>?term=<{$rg.term.id}><{/if}>" class="rg-bar"><{$rg_token}><input type="hidden" name="op" value="school_update">
<label for="rg-school"><{$smarty.const._AM_ROKIGRADES_SCHOOL}></label><input id="rg-school" name="school" value="<{$rg.school}>" inputmode="numeric" maxlength="6" pattern="\d{6}" autocomplete="off">
<button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button></form>
</section>
<{if !$rg.term}><p class="rg-note"><{$smarty.const._MD_ROKIGRADES_TERM_MISSING}></p><{else}>
<div class="rg-admin-term" role="region" aria-labelledby="rg-admin-term-title">
<h4 id="rg-admin-term-title"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i><{$smarty.const._AM_ROKIGRADES_BACKEND_TERM}></h4>
<{include file="db:sub_roki_grades_term.tpl" page="admin/index.php"}>
</div>
<section class="rg-admin-card is-done" aria-labelledby="rg-admin-level">
<div class="rg-card-head"><h4 id="rg-admin-level"><span class="rg-step-no" aria-hidden="true">✓</span><{$smarty.const._AM_ROKIGRADES_LEVEL}></h4><span class="rg-card-tag rg-done"><{foreach $rg.levels as $l}><{if $l.chosen}><{$l.name}><{/if}><{/foreach}></span></div>
<p><{$smarty.const._AM_ROKIGRADES_LEVEL_HELP}></p>
<form method="post" action="<{$rg_base}>admin/index.php?term=<{$rg.term.id}>" class="rg-bar"><{$rg_token}><input type="hidden" name="op" value="level_update"><label for="rg-level"><{$smarty.const._AM_ROKIGRADES_LEVEL}></label>
<select id="rg-level" name="level"><{foreach $rg.levels as $l}><option value="<{$l.key}>"<{if $l.chosen}> selected<{/if}>><{$l.name}></option><{/foreach}></select><button type="submit" class="btn btn-secondary"><{$smarty.const._AM_ROKIGRADES_SWITCH}></button></form>
</section>
<section class="rg-admin-card<{if $rg.catalog}> is-done<{elseif $rg.school}> is-current<{/if}>" aria-labelledby="rg-admin-catalog">
<div class="rg-card-head"><h4 id="rg-admin-catalog"><span class="rg-step-no" aria-hidden="true"><{if $rg.catalog}>✓<{else}>3<{/if}></span><{$smarty.const._AM_ROKIGRADES_CATALOG}></h4><{if $rg.catalog}><span class="rg-card-tag rg-done"><{$rg.catalog|@count|string_format:$smarty.const._AM_ROKIGRADES_BACKEND_COUNT}></span><{else}><span class="rg-card-tag rg-todo"><{$smarty.const._AM_ROKIGRADES_BACKEND_IMPORT}></span><{/if}></div>
<p><{$smarty.const._AM_ROKIGRADES_CATALOG_HELP}></p>
<form method="post" enctype="multipart/form-data" action="<{$rg_base}>admin/index.php?term=<{$rg.term.id}>" class="rg-bar"><{$rg_token}><input type="hidden" name="op" value="catalog_import">
<label for="rg-catalog"><{$smarty.const._MD_ROKIGRADES_FILE}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-catalog" type="file" name="file" accept=".xlsx,.csv" required><button type="submit" class="btn btn-primary"><{$smarty.const._AM_ROKIGRADES_CATALOG_IMPORT}></button></form>
<{if $rg.catalog}><div class="rg-admin-tools"><a class="btn btn-secondary" href="<{$rg_base}>admin/index.php?op=catalog_export&amp;term=<{$rg.term.id}>"><{$smarty.const._AM_ROKIGRADES_CATALOG_EXPORT}></a></div>
<details class="rg-admin-details"><summary><{$rg.catalog|@count|string_format:$smarty.const._AM_ROKIGRADES_CATALOG_VIEW}></summary><div class="rg-grades" tabindex="0" role="region" aria-label="<{$rg.catalog|@count|string_format:$smarty.const._AM_ROKIGRADES_CATALOG_VIEW}>"><table class="outer">
<caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_CATALOG}></caption>
<thead><tr><{foreach $rg.columns as $c}><th scope="col"><{$c}></th><{/foreach}></tr></thead><tbody>
<{foreach $rg.catalog as $c}><tr><td><{$c.code}></td><th scope="row"><{$c.name}></th><td><{$c.short}></td><td><{$c.english}></td><td><{$c.domain_code}></td><td><{$c.domain}></td><td><{$c.domain_short}></td></tr><{/foreach}>
</tbody></table></div></details><{/if}>
</section>
<section class="rg-admin-card<{if !$rg.gaps and $rg.grades}> is-done<{elseif $rg.school and $rg.catalog}> is-current<{/if}>" aria-labelledby="rg-admin-subjects">
<div class="rg-card-head"><h4 id="rg-admin-subjects"><span class="rg-step-no" aria-hidden="true"><{if $rg.gaps or !$rg.grades}>4<{else}>✓<{/if}></span><{$smarty.const._AM_ROKIGRADES_BACKEND_SUBJECTS}></h4><span class="rg-card-tag <{if $rg.gaps or !$rg.grades}>rg-todo<{else}>rg-done<{/if}>"><{if $rg.gaps}><{$smarty.const._AM_ROKIGRADES_BACKEND_GAPS}><{elseif !$rg.grades}><{$smarty.const._AM_ROKIGRADES_BACKEND_EMPTY}><{else}><{$smarty.const._MD_ROKIGRADES_SETUP_DONE}><{/if}></span></div>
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
</section><{/if}>
<section class="rg-admin-card" aria-labelledby="rg-admin-managers">
<div class="rg-card-head"><h4 id="rg-admin-managers"><i class="fa-solid fa-user-shield" aria-hidden="true"></i><{$smarty.const._AM_ROKIGRADES_MANAGERS}></h4></div>
<p><{$smarty.const._AM_ROKIGRADES_MANAGERS_HELP}></p>
<{if $rg.managers}><div class="rg-grades"><table class="outer"><caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_MANAGERS_NOW}></caption>
<thead><tr><th scope="col"><{$smarty.const._AM_ROKIGRADES_MANAGERS_ACCOUNT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_ACTION}></th></tr></thead><tbody>
<{foreach $rg.managers as $m}><tr><th scope="row"><{$m.name}></th><td><{$m.real}></td><td><form method="post" action="<{$rg_base}>admin/index.php<{if $rg.term}>?term=<{$rg.term.id}><{/if}>"><{$rg_token}><input type="hidden" name="manager" value="<{$m.id}>"><button type="submit" class="btn btn-secondary" name="op" value="manager_destroy"><{$smarty.const._AM_ROKIGRADES_MANAGERS_REMOVE}><span class="visually-hidden"> <{$m.name}></span></button></form></td></tr><{/foreach}>
</tbody></table></div><{else}><p><{$smarty.const._AM_ROKIGRADES_MANAGERS_NONE}></p><{/if}>
<form method="post" action="<{$rg_base}>admin/index.php<{if $rg.term}>?term=<{$rg.term.id}><{/if}>"><{$rg_token}><input type="hidden" name="op" value="manager_store">
<p><label for="rg-managers"><{$smarty.const._AM_ROKIGRADES_MANAGERS_ADD}></label><textarea id="rg-managers" class="form-control" name="uname" rows="4" maxlength="2000" required></textarea></p>
<button type="submit" class="btn btn-primary"><{$smarty.const._AM_ROKIGRADES_MANAGERS_STORE}></button></form>
<div class="rg-grades"><table class="outer"><caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_MANAGERS_OWNERS}></caption>
<thead><tr><th scope="col"><{$smarty.const._AM_ROKIGRADES_MANAGERS_ACCOUNT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_MANAGERS_FROM}></th></tr></thead><tbody>
<{foreach $rg.owners as $m}><tr><th scope="row"><{$m.name}></th><td><{$m.real}></td><td><{$m.groups}></td></tr><{/foreach}>
</tbody></table></div><p><{$smarty.const._AM_ROKIGRADES_MANAGERS_OWNERS_HELP}></p>
</section><{* 隱藏的提示放最後，放前面會使標題不再是第一個子元素而改變間距。 *}>
<{if $rg_op}><div id="rg-old" hidden data-op="<{$rg_op}>" data-field="<{$rg_field}>" data-old="<{$rg_old}>"></div><{/if}>
<{if $rg_login}><div id="rg-expired" data-who="<{$rg_who}>" class="rg-error" role="alert" tabindex="-1" hidden><{$smarty.const._MD_ROKIGRADES_LOGIN_EXPIRED}> <a href="<{$rg_login}>" target="_blank" rel="noopener"><{$smarty.const._MD_ROKIGRADES_LOGIN_AGAIN}></a></div><{/if}>
</div>
