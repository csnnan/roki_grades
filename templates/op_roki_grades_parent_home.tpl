<h3><{$smarty.const._MD_ROKIGRADES_PARENT_TITLE}></h3>
<{if $rg.error}><div id="rg-error" class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<p><{$smarty.const._MD_ROKIGRADES_PARENT_ACCOUNT}> <strong><{$rg.account}></strong></p>
<{foreach $rg.students as $s}>
<p><strong><{$s.name}></strong>（<{$s.relation}>）</p>
<ul class="rg-links"><{foreach $s.terms as $t}><li><a href="<{$rg_base}>parent/card.php?student=<{$s.id}>&amp;term=<{$t.id}>"><span class="visually-hidden"><{$s.name}> </span><{$t.label}></a></li><{/foreach}></ul>
<{foreachelse}><p><{$smarty.const._MD_ROKIGRADES_PARENT_NO_STUDENT}></p><{/foreach}>
<div class="rg-bar"><a class="btn btn-secondary" href="<{$rg_base}>parent/claim.php"><{$smarty.const._MD_ROKIGRADES_PARENT_ADD}></a><a class="btn btn-secondary" href="<{$rg_base}>parent/password.php"><{$smarty.const._MD_ROKIGRADES_PARENT_CHANGE}></a>
<form class="inline" method="post" action="<{$rg_base}>parent/index.php"><{$rg_token}><button type="submit" class="btn btn-secondary" name="op" value="logout_store"><{$smarty.const._MD_ROKIGRADES_PARENT_LOGOUT}></button></form></div>
