<h3><{$smarty.const._MD_ROKIGRADES_PARENT_CHANGE}></h3>
<{if $rg.forced}><p><{$smarty.const._MD_ROKIGRADES_PARENT_MUST_CHANGE}></p><{/if}>
<{if $rg.error}><div id="rg-error" class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<form method="post" action="<{$rg_base}>parent/password.php"><{$rg_token}>
<input type="hidden" name="username" value="<{$rg.account}>" autocomplete="username">
<{if !$rg.forced}><p><label for="rg-current"><{$smarty.const._MD_ROKIGRADES_PARENT_PASSWORD_CURRENT}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-current" class="form-control" type="password" name="current" required maxlength="72" autocomplete="current-password"></p><{/if}>
<p><label for="rg-password"><{$smarty.const._MD_ROKIGRADES_PARENT_PASSWORD_NEW}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-password" class="form-control" type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></p>
<p><label for="rg-again"><{$smarty.const._MD_ROKIGRADES_PARENT_PASSWORD_AGAIN}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-again" class="form-control" type="password" name="again" required minlength="8" maxlength="72" autocomplete="new-password"></p>
<button type="submit" class="btn btn-primary" name="op" value="password_update"><{$smarty.const._MD_ROKIGRADES_SAVE}></button>
</form>
<{if !$rg.forced}><p><a class="btn btn-secondary" href="<{$rg_base}>parent/index.php"><{$smarty.const._MD_ROKIGRADES_BACK}></a></p><{/if}>
