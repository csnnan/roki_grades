<h3><{$smarty.const._MD_ROKIGRADES_PARENT_TITLE}></h3>
<{if $rg.error}><div id="rg-error" class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<form method="post" action="<{$rg_base}>parent/index.php"><{$rg_token}>
<p><label for="rg-account"><{$smarty.const._MD_ROKIGRADES_PARENT_ACCOUNT}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-account" class="form-control" name="account" value="<{$rg.account}>" required maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false"></p>
<p><label for="rg-password"><{$smarty.const._MD_ROKIGRADES_PARENT_PASSWORD}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-password" class="form-control" type="password" name="password" required maxlength="72" autocomplete="current-password"></p>
<button type="submit" class="btn btn-primary" name="op" value="login_store"><{$smarty.const._MD_ROKIGRADES_PARENT_LOGIN}></button>
</form>
<p><{$smarty.const._MD_ROKIGRADES_PARENT_LOGIN_HELP}></p>
<p><a class="btn btn-secondary" href="<{$rg_base}>parent/register.php"><{$smarty.const._MD_ROKIGRADES_PARENT_REGISTER}></a></p>
