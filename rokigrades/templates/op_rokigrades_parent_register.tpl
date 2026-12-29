<h3><{$smarty.const._MD_ROKIGRADES_PARENT_REGISTER}></h3>
<p><{$smarty.const._MD_ROKIGRADES_PARENT_REGISTER_HELP}></p>
<{if $rg.error}><div class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<{if $rg.signed_in}><div class="rg-note"><p><{$smarty.const._MD_ROKIGRADES_PARENT_SIGNED_IN}></p><p><a class="btn btn-secondary" href="<{$rg_base}>parent/claim.php"><{$smarty.const._MD_ROKIGRADES_PARENT_ADD}></a></p></div><{/if}>
<form method="post" action="<{$rg_base}>parent/register.php"><{$rg_token}>
<p><label for="rg-code"><{$smarty.const._MD_ROKIGRADES_PARENT_CODE}></label><input id="rg-code" class="form-control" name="code" value="<{$rg.input.code|default:""}>" required maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false"></p>
<p><label for="rg-relation"><{$smarty.const._MD_ROKIGRADES_PARENT_RELATION}></label><select id="rg-relation" class="form-select" name="relation" required><option value=""><{$smarty.const._MD_ROKIGRADES_RELATION_CHOOSE}></option><{foreach ["father" => $smarty.const._MD_ROKIGRADES_RELATION_FATHER, "mother" => $smarty.const._MD_ROKIGRADES_RELATION_MOTHER, "guardian" => $smarty.const._MD_ROKIGRADES_RELATION_GUARDIAN] as $k => $v}><option value="<{$k}>"<{if ($rg.input.relation|default:"") == $k}> selected<{/if}>><{$v}></option><{/foreach}></select></p>
<p><label for="rg-account"><{$smarty.const._MD_ROKIGRADES_PARENT_ACCOUNT_NEW}></label><input id="rg-account" class="form-control" name="account" value="<{$rg.input.account}>" required minlength="6" maxlength="20" autocomplete="username" autocapitalize="none" spellcheck="false"></p>
<p><label for="rg-password"><{$smarty.const._MD_ROKIGRADES_PARENT_PASSWORD_NEW}></label><input id="rg-password" class="form-control" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></p>
<p><label for="rg-again"><{$smarty.const._MD_ROKIGRADES_PARENT_PASSWORD_AGAIN}></label><input id="rg-again" class="form-control" type="password" name="again" required minlength="8" maxlength="72" autocomplete="new-password"></p>
<button type="submit" class="btn btn-primary" name="op" value="parent_store"><{$smarty.const._MD_ROKIGRADES_PARENT_CREATE}></button>
</form>
<p><a class="btn btn-secondary" href="<{$rg_base}>parent/index.php"><{$smarty.const._MD_ROKIGRADES_PARENT_HAVE}></a></p>
