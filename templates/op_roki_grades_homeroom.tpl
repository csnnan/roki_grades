<h3><{$rg.term.label}> <{$rg.class.name}></h3>
<p><{$smarty.const._MD_ROKIGRADES_HOMEROOM_HELP}></p>
<ul class="rg-links"><{foreach $rg.scopes as $s}><li><a href="<{$rg_base}>homeroom.php?id=<{$rg.class.id}>&amp;scope=<{$s.id}>"<{if $s.id == $rg.scope}> class="on" aria-current="page"<{/if}>><{$s.name}></a></li><{/foreach}></ul>
<div class="rg-bar"><a class="btn btn-secondary" href="<{$rg_base}>homeroom.php?op=report_export&amp;id=<{$rg.class.id}>&amp;scope=<{$rg.scope}>"><{$smarty.const._MD_ROKIGRADES_EXPORT}></a><{if !$rg.scope}><a class="btn btn-secondary" href="<{$rg_base}>homeroom.php?op=report_print&amp;id=<{$rg.class.id}>" target="_blank" rel="noopener" title="<{$smarty.const._MD_ROKIGRADES_NEW_WINDOW}>"><{$smarty.const._MD_ROKIGRADES_PRINT_CLASS}></a><{/if}></div>
<{if $rg.scope}><form method="get" action="<{$rg_base}>notice.php" target="_blank" class="rg-bar"><input type="hidden" name="op" value="notice_print"><input type="hidden" name="class" value="<{$rg.class.id}>"><input type="hidden" name="scope" value="<{$rg.scope}>">
<label for="rg-seat"><{$smarty.const._MD_ROKIGRADES_NOTICE_SEAT}></label><input id="rg-seat" class="score" type="number" name="seat" min="1" max="999">
<button type="submit" class="btn btn-secondary" name="kind" value="exam" title="<{$smarty.const._MD_ROKIGRADES_NEW_WINDOW}>"><{$smarty.const._MD_ROKIGRADES_PRINT}> <{$smarty.const._MD_ROKIGRADES_NOTICE_EXAM}></button><button type="submit" class="btn btn-secondary" name="kind" value="city" title="<{$smarty.const._MD_ROKIGRADES_NEW_WINDOW}>"><{$smarty.const._MD_ROKIGRADES_PRINT}> <{$smarty.const._MD_ROKIGRADES_NOTICE_CITY}></button></form><{/if}>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.class.name}> <{$rg.scope_name}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.class.name}> <{$rg.scope_name}></caption>
<thead><tr><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_SEAT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><{foreach $rg.table.heads as $h}><th scope="col" class="n"><{$h}></th><{/foreach}></tr></thead>
<tbody><{foreach $rg.table.rows as $r}><tr><td class="n"><{$r.seat_no}></td><th scope="row"><{$r.name}></th><{foreach $r.cells as $x}><td class="n<{if $x.failed}> bad<{/if}>"><{$x.text}></td><{/foreach}></tr><{/foreach}></tbody>
</table></div>
<{if $rg.ranks}><h4><{$smarty.const._MD_ROKIGRADES_CLASS_RANK}></h4><p><{$smarty.const._MD_ROKIGRADES_CLASS_RANK_HELP}></p>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.scope_name}> <{$smarty.const._MD_ROKIGRADES_CLASS_RANK}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.scope_name}> <{$smarty.const._MD_ROKIGRADES_CLASS_RANK}></caption>
<thead><tr><th scope="col"><{$smarty.const._MD_ROKIGRADES_CLASS}></th><{foreach $rg.ranks.names as $h}><th scope="col" class="n"><{$h}></th><{/foreach}></tr></thead>
<tbody><{foreach $rg.ranks.rows as $r}><tr<{if $r.own}> class="own"<{/if}>><th scope="row"><{$r.name}></th><{foreach $r.cells as $x}><td class="n"><{if $x.total}><strong><{$x.rank}></strong> / <{$x.total}><br><small><{$x.average}></small><{/if}></td><{/foreach}></tr><{/foreach}></tbody>
</table></div><{/if}>
<p><a class="btn btn-secondary" href="<{$rg_base}>index.php"><{$smarty.const._MD_ROKIGRADES_BACK}></a></p>
