<{if !$rg.term}><p><{$smarty.const._MD_ROKIGRADES_TERM_MISSING}></p><{else}>
<{include file="db:sub_roki_grades_term.tpl" page="subjects.php"}>
<{assign var=act value="`$rg_base`subjects.php?term=`$rg.term.id`&amp;grade=`$rg.grade`"}>
<p><{$smarty.const._AM_ROKIGRADES_BACKEND_NAMES}><{if $rg.can.permissions}> <a href="<{$rg_base}>admin/index.php?term=<{$rg.term.id}>"><{$smarty.const._AM_ROKIGRADES_BACKEND}></a><{/if}></p>
<h3><{$smarty.const._AM_ROKIGRADES_RULES}></h3>
<ul class="rg-links"><{foreach $rg.grades as $g}><li><a href="<{$rg_base}>subjects.php?term=<{$rg.term.id}>&amp;grade=<{$g}>"<{if $g == $rg.grade}> class="on" aria-current="page"<{/if}>><{$g}> <{$smarty.const._AM_ROKIGRADES_GRADE}></a></li><{/foreach}></ul>
<{if $rg.locked}><div class="rg-note"><{$smarty.const._AM_ROKIGRADES_RULE_LOCKED}></div><{else}><p><{$smarty.const._AM_ROKIGRADES_RULES_HELP}></p><p><{$smarty.const._AM_ROKIGRADES_WEIGHT_HELP}></p><{/if}>
<{if !$rg.subjects}><p><{$smarty.const._AM_ROKIGRADES_RULES_NONE}></p><{else}>
<form method="post" action="<{$act}>"><{$rg_token}><input type="hidden" name="op" value="rule_update">
<fieldset<{if $rg.locked}> disabled<{/if}>>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.term.label}> <{$rg.grade}> <{$smarty.const._AM_ROKIGRADES_GRADE}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.term.label}> <{$rg.grade}> <{$smarty.const._AM_ROKIGRADES_GRADE}></caption>
<thead><tr><th scope="col"><{$smarty.const._AM_ROKIGRADES_BASE}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_SHOWN}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_IS_EXAM}></th><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_WRITTEN}>（%）</th><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_DIVERSE}>（%）</th><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_EXAM_TOTAL}> ×</th><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_CITY_TOTAL}> ×</th><th scope="col"><{$smarty.const._AM_ROKIGRADES_MERGE}></th></tr></thead><tbody>
<{foreach $rg.subjects as $s}><tr><th scope="row"><{$s.base}></th><td><{$s.name}></td><td><label class="rg-cell"><input type="checkbox" name="exam[<{$s.id}>]" value="1" aria-label="<{$s.name}> <{$smarty.const._AM_ROKIGRADES_IS_EXAM}>"<{if $s.is_exam}> checked<{/if}>></label></td>
<td><input class="score" name="written[<{$s.id}>]" value="<{$s.written}>" inputmode="numeric" maxlength="3" aria-label="<{$s.name}> <{$smarty.const._MD_ROKIGRADES_WRITTEN}>"></td><td><input class="score" name="diverse[<{$s.id}>]" value="<{100-$s.written}>" inputmode="numeric" maxlength="3" aria-label="<{$s.name}> <{$smarty.const._MD_ROKIGRADES_DIVERSE}>"></td>
<td><input class="score" name="exam_weight[<{$s.id}>]" value="<{$s.exam_weight}>" inputmode="decimal" maxlength="5" aria-label="<{$s.name}> <{$smarty.const._MD_ROKIGRADES_EXAM_TOTAL}>"></td><td><input class="score" name="city_weight[<{$s.id}>]" value="<{$s.city_weight}>" inputmode="decimal" maxlength="5" aria-label="<{$s.name}> <{$smarty.const._MD_ROKIGRADES_CITY_TOTAL}>"></td>
<td><input class="name" name="merge[<{$s.id}>]" value="<{$s.merge}>" maxlength="20" aria-label="<{$s.name}> <{$smarty.const._AM_ROKIGRADES_MERGE}>"></td></tr><{/foreach}>
</tbody></table></div>
<{if !$rg.locked}><button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button><{/if}></fieldset></form><{/if}>
<h3><{$smarty.const._AM_ROKIGRADES_DISPLAY}></h3>
<form method="post" action="<{$act}>"><{$rg_token}><input type="hidden" name="op" value="display_update">
<fieldset><legend class="fs-5"><{$smarty.const._AM_ROKIGRADES_RANK_RULES}></legend><p><{$smarty.const._AM_ROKIGRADES_RANK_RULES_HELP}></p>
<p class="rg-check"><input id="rg-absent" type="checkbox" name="absent" value="1"<{if $rg.term.rank_absent}> checked<{/if}>><label for="rg-absent"><{$smarty.const._AM_ROKIGRADES_RANK_ABSENT}></label></p>
<p class="rg-check"><input id="rg-makeup" type="checkbox" name="makeup" value="1"<{if $rg.term.rank_makeup}> checked<{/if}>><label for="rg-makeup"><{$smarty.const._AM_ROKIGRADES_RANK_MAKEUP}></label></p></fieldset>
<fieldset><legend class="fs-5"><{$smarty.const._AM_ROKIGRADES_DISPLAY_HOMEROOM}></legend>
<{foreach $rg.homeroom as $o}><p class="rg-check"><input id="rg-homeroom-<{$o.key}>" type="radio" name="homeroom" value="<{$o.key}>" aria-label="<{$o.name}>"<{if $o.chosen}> checked<{/if}>><label for="rg-homeroom-<{$o.key}>"><{$o.name}></label></p><{/foreach}></fieldset>
<fieldset><legend class="fs-5"><{$smarty.const._AM_ROKIGRADES_DISPLAY_FAMILY}></legend><p><{$smarty.const._AM_ROKIGRADES_DISPLAY_FAMILY_HELP}></p>
<{foreach $rg.family as $o}><p class="rg-check"><input id="rg-family-<{$o.key}>" type="checkbox" name="family[]" value="<{$o.key}>" aria-label="<{$o.name}>"<{if $o.chosen}> checked<{/if}>><label for="rg-family-<{$o.key}>"><{$o.name}></label></p><{/foreach}></fieldset>
<button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button></form>
<{/if}>
