<h3><{$smarty.const._MD_ROKIGRADES_PARENT_ADD}></h3>
<p><{$smarty.const._MD_ROKIGRADES_PARENT_ADD_HELP}></p>
<{if $rg.error}><div id="rg-error" class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<form method="post" action="<{$rg_base}>parent/claim.php"><{$rg_token}>
<p><label for="rg-code"><{$smarty.const._MD_ROKIGRADES_PARENT_CODE}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-code" class="form-control" name="code" value="<{$rg.input.code|default:""}>" required maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false"></p>
<p><label for="rg-relation"><{$smarty.const._MD_ROKIGRADES_PARENT_RELATION}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><select id="rg-relation" class="form-select" name="relation" required><option value=""><{$smarty.const._MD_ROKIGRADES_RELATION_CHOOSE}></option><{foreach ["father" => $smarty.const._MD_ROKIGRADES_RELATION_FATHER, "mother" => $smarty.const._MD_ROKIGRADES_RELATION_MOTHER, "guardian" => $smarty.const._MD_ROKIGRADES_RELATION_GUARDIAN] as $k => $v}><option value="<{$k}>"<{if ($rg.input.relation|default:"") == $k}> selected<{/if}>><{$v}></option><{/foreach}></select></p>
<button type="submit" class="btn btn-primary" name="op" value="claim_store"><{$smarty.const._MD_ROKIGRADES_CLAIM_SUBMIT}></button>
</form>
<p><a class="btn btn-secondary" href="<{$rg_base}>parent/index.php"><{$smarty.const._MD_ROKIGRADES_BACK}></a></p>
