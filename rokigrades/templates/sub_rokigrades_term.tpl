<form method="get" action="<{$rg_base}><{$page}>" class="rg-bar">
<label for="rg-term"><{$smarty.const._MD_ROKIGRADES_TERM}></label>
<select id="rg-term" class="form-select" name="term"><{foreach $rg.terms as $t}><option value="<{$t.id}>"<{if $t.id == $rg.term.id}> selected<{/if}>><{$t.label}></option><{/foreach}></select>
<button type="submit" class="btn btn-secondary"><{$smarty.const._MD_ROKIGRADES_VIEW}></button>
</form>
