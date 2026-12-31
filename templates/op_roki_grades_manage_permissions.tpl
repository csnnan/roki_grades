<h3><{$smarty.const._AM_ROKIGRADES_PERMISSIONS}></h3>
<p><{$smarty.const._AM_ROKIGRADES_PERMISSIONS_HELP}></p><p><{$smarty.const._AM_ROKIGRADES_PERMISSIONS_NOTE}></p>
<{if $rg.groups}><form method="post" action="<{$rg_base}>permissions.php"><{$rg_token}><input type="hidden" name="op" value="permission_update">
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$smarty.const._AM_ROKIGRADES_PERMISSIONS_GROUPS}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$smarty.const._AM_ROKIGRADES_PERMISSIONS_GROUPS}></caption>
<thead><tr><th scope="col"><{$smarty.const._AM_ROKIGRADES_GROUP}></th><{foreach $rg.features as $f}><th scope="col" class="n"><{$f}></th><{/foreach}></tr></thead><tbody>
<{foreach $rg.groups as $g}><tr><th scope="row"><{$g.name}><{if $g.admin}><br><small><{$smarty.const._AM_ROKIGRADES_GROUP_ADMIN}></small><{elseif !$g.reader}><br><small class="bad"><{$smarty.const._AM_ROKIGRADES_GROUP_NO_READ}></small><{/if}></th>
<{foreach $g.cells as $c}><td><label class="rg-cell"><input type="checkbox" name="rights[<{$g.id}>][]" value="<{$c.key}>" aria-label="<{$g.name}> <{$c.name}>"<{if $c.chosen}> checked<{/if}>></label></td><{/foreach}></tr><{/foreach}>
</tbody></table></div><input type="hidden" name="complete" value="1">
<button type="submit" class="btn btn-primary"><{$smarty.const._MD_ROKIGRADES_SAVE}></button></form>
<{else}><p><{$smarty.const._AM_ROKIGRADES_PERMISSIONS_NONE}></p><{/if}>
<p><{$smarty.const._AM_ROKIGRADES_BACKEND_PLACE}><{if $rg.owner}> <a href="<{$rg_base}>admin/index.php"><{$smarty.const._AM_ROKIGRADES_BACKEND}></a><{/if}></p>
