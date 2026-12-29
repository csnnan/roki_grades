<h3><{$smarty.const._MD_ROKIGRADES_FEATURE_SIMULATE}></h3>
<p><{$smarty.const._AM_ROKIGRADES_SIMULATE_HELP}></p>
<h4><{$smarty.const._AM_ROKIGRADES_SIMULATE_ANY}></h4>
<form method="post" action="<{$rg_base}>simulate.php" class="rg-bar"><{$rg_token}><input type="hidden" name="op" value="simulate_account">
<label for="rg-uname"><{$smarty.const._AM_ROKIGRADES_AUDIT_USER}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-uname" class="form-control" name="uname" maxlength="60" autocomplete="off" required>
<button type="submit" class="btn btn-primary"><{$smarty.const._AM_ROKIGRADES_SIMULATE_START}></button></form>
<{if $rg.term}><{include file="db:sub_roki_grades_term.tpl" page="simulate.php"}>
<h4><{$smarty.const._AM_ROKIGRADES_SIMULATE_FAMILY}></h4>
<form method="get" action="<{$rg_base}>simulate.php" class="rg-bar"><input type="hidden" name="term" value="<{$rg.term.id}>"><label for="rg-class"><{$smarty.const._MD_ROKIGRADES_CLASS}></label>
<select id="rg-class" class="form-select" name="class"><{foreach $rg.classes as $k}><option value="<{$k.id}>"<{if $rg.class and $k.id == $rg.class.id}> selected<{/if}>><{$k.name}></option><{/foreach}></select>
<button type="submit" class="btn btn-secondary"><{$smarty.const._AM_ROKIGRADES_SIMULATE_LIST}></button></form>
<{if $rg.class}><div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.class.name}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.class.name}></caption>
<thead><tr><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_SEAT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_STUDENT_NO}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_SIMULATE_STUDENT}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_SIMULATE_PARENT}></th></tr></thead><tbody>
<{foreach $rg.students as $s}><tr><td class="n"><{$s.seat_no}></td><td><{$s.student_no}></td><th scope="row"><{$s.name}></th>
<td><form class="inline" method="post" action="<{$rg_base}>simulate.php"><{$rg_token}><input type="hidden" name="op" value="simulate_start"><input type="hidden" name="kind" value="student"><button type="submit" class="btn btn-secondary" name="id" value="<{$s.id}>"><{$smarty.const._AM_ROKIGRADES_SIMULATE_START}><span class="visually-hidden"> <{$s.name}></span></button></form></td>
<td><{foreach $s.guardians as $g}><form class="inline" method="post" action="<{$rg_base}>simulate.php"><{$rg_token}><input type="hidden" name="op" value="simulate_account"><button type="submit" class="btn btn-secondary" name="uname" value="<{$g.name}>"><span class="visually-hidden"><{$smarty.const._AM_ROKIGRADES_SIMULATE_START}> </span><{$g.name}>（<{$g.relation}>）</button></form><{/foreach}>
<{foreach $s.parents as $p}><{if $p.active}><form class="inline" method="post" action="<{$rg_base}>simulate.php"><{$rg_token}><input type="hidden" name="op" value="simulate_start"><input type="hidden" name="kind" value="parent"><button type="submit" class="btn btn-secondary" name="id" value="<{$p.id}>"><span class="visually-hidden"><{$smarty.const._AM_ROKIGRADES_SIMULATE_START}> </span><{$p.account}>（<{$p.relation}>）</button></form><{/if}><{/foreach}></td></tr><{/foreach}>
</tbody></table></div><{/if}>
<{if $rg.accounts}><h4><{$smarty.const._AM_ROKIGRADES_SIMULATE_STAFF}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-accounts"}>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.term.label}> <{$smarty.const._AM_ROKIGRADES_SIMULATE_STAFF}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.term.label}> <{$smarty.const._AM_ROKIGRADES_SIMULATE_STAFF}></caption>
<thead><tr><th scope="col"><{$smarty.const._AM_ROKIGRADES_AUDIT_USER}></th><th scope="col"><{$smarty.const._AM_ROKIGRADES_SIMULATE_ROLES}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_ACTION}></th></tr></thead><tbody id="rg-accounts">
<{foreach $rg.accounts as $a}><tr><th scope="row"><{$a.name}></th><td class="wrap"><{$a.roles}></td><td><form class="inline" method="post" action="<{$rg_base}>simulate.php"><{$rg_token}><input type="hidden" name="op" value="simulate_start"><input type="hidden" name="kind" value="account"><button type="submit" class="btn btn-secondary" name="id" value="<{$a.id}>"><{$smarty.const._AM_ROKIGRADES_SIMULATE_START}><span class="visually-hidden"> <{$a.name}></span></button></form></td></tr><{/foreach}>
</tbody></table></div><{/if}><{/if}>
