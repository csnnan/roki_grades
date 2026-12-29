<h3><{$smarty.const._MD_ROKIGRADES_CLAIM}></h3>
<p><{$smarty.const._MD_ROKIGRADES_CLAIM_HELP}></p>
<{if $rg.error}><div id="rg-error" class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<form method="post" action="<{$rg_base}>claim.php"><{$rg_token}>
<p><label for="rg-code"><{$smarty.const._MD_ROKIGRADES_CLAIM_CODE}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-code" class="form-control" name="code" required maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false"></p>
<p><label for="rg-relation"><{$smarty.const._MD_ROKIGRADES_CLAIM_RELATION}></label><select id="rg-relation" class="form-select" name="relation"><option value=""><{$smarty.const._MD_ROKIGRADES_RELATION_NONE}></option><option value="father"><{$smarty.const._MD_ROKIGRADES_RELATION_FATHER}></option><option value="mother"><{$smarty.const._MD_ROKIGRADES_RELATION_MOTHER}></option><option value="guardian"><{$smarty.const._MD_ROKIGRADES_RELATION_GUARDIAN}></option></select></p>
<button type="submit" class="btn btn-primary" name="op" value="claim_store"><{$smarty.const._MD_ROKIGRADES_CLAIM_SUBMIT}></button>
</form>
