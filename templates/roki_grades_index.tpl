<div class="rg">
<{if $rg.titled}><h3 class="rg-title"><{$smarty.const._MD_ROKIGRADES_TITLE}> <span class="rg-version">v<{$rg_version}></span></h3><{/if}>
<{include file="db:sub_roki_grades_simulating.tpl"}>
<{if $rg.menu|default:[]}><nav class="rg-nav" aria-label="<{$smarty.const._MD_ROKIGRADES_MANAGE}>"><ul class="rg-menu"><li><a href="<{$rg_base}>index.php"<{if $rg.now_op == 'home'}> class="on" aria-current="page"<{/if}>><i class="fa-solid fa-house" aria-hidden="true"></i><{$smarty.const._MD_ROKIGRADES_HOME}></a></li><{foreach $rg.menu as $m}><li><a href="<{$rg_base}><{$m.path}>"<{if $m.now}> class="on" aria-current="page"<{/if}>><i class="fa-solid fa-<{$m.icon}>" aria-hidden="true"></i><{$m.name}></a></li><{/foreach}></ul></nav>
<span id="rg-confirm" hidden data-title="<{$smarty.const._MD_ROKIGRADES_CONFIRM_TITLE}>" data-ok="<{$smarty.const._MD_ROKIGRADES_CONFIRM_OK}>" data-cancel="<{$smarty.const._MD_ROKIGRADES_CONFIRM_CANCEL}>"></span>
<{if $rg.error|default:''}><div class="rg-error" role="alert"><{$rg.error}></div><{/if}><{/if}>
<{include file="db:op_roki_grades_`$rg.now_op`.tpl"}>
</div>
