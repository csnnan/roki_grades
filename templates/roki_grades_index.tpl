<div class="rg">
<{if $rg.titled}><div class="rg-head"><h3 class="rg-title"><{$smarty.const._MD_ROKIGRADES_TITLE}></h3><span class="rg-version">v<{$rg_version}></span></div><{/if}>
<{include file="db:sub_roki_grades_simulating.tpl"}>
<div class="rg-shell">
<{if $rg.menu|default:[]}><nav class="rg-nav" aria-label="<{$smarty.const._MD_ROKIGRADES_MANAGE}>">
<div class="rg-menu-group" role="group" aria-label="<{$smarty.const._MD_ROKIGRADES_MENU_WORK}>"><span class="rg-menu-label" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_MENU_WORK}></span><ul class="rg-menu"><li><a href="<{$rg_base}>index.php"<{if $rg.now_op == 'home'}> class="on" aria-current="page"<{/if}>><i class="fa-solid fa-house" aria-hidden="true"></i><{$smarty.const._MD_ROKIGRADES_HOME}></a></li><{foreach $rg.menu as $m}><{if $m.path == 'makeup.php' or $m.path == 'notices.php' or $m.path == 'bindings.php'}><li><a href="<{$rg_base}><{$m.path}>"<{if $m.now}> class="on" aria-current="page"<{/if}>><i class="fa-solid fa-<{$m.icon}>" aria-hidden="true"></i><{$m.name}></a></li><{/if}><{/foreach}></ul></div>
<div class="rg-menu-group" role="group" aria-label="<{$smarty.const._MD_ROKIGRADES_MENU_SETTINGS}>"><span class="rg-menu-label" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_MENU_SETTINGS}></span><ul class="rg-menu"><{foreach $rg.menu as $m}><{if $m.path == 'terms.php' or $m.path == 'roster.php' or $m.path == 'courses.php' or $m.path == 'subjects.php' or $m.path == 'permissions.php'}><li><a href="<{$rg_base}><{$m.path}>"<{if $m.now}> class="on" aria-current="page"<{/if}>><i class="fa-solid fa-<{$m.icon}>" aria-hidden="true"></i><{$m.name}></a></li><{/if}><{/foreach}></ul></div>
<div class="rg-menu-group" role="group" aria-label="<{$smarty.const._MD_ROKIGRADES_MENU_TOOLS}>"><span class="rg-menu-label" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_MENU_TOOLS}></span><ul class="rg-menu"><{foreach $rg.menu as $m}><{if $m.path == 'audit.php' or $m.path == 'simulate.php'}><li><a href="<{$rg_base}><{$m.path}>"<{if $m.now}> class="on" aria-current="page"<{/if}>><i class="fa-solid fa-<{$m.icon}>" aria-hidden="true"></i><{$m.name}></a></li><{/if}><{/foreach}></ul></div>
</nav>
<span id="rg-confirm" hidden data-title="<{$smarty.const._MD_ROKIGRADES_CONFIRM_TITLE}>" data-ok="<{$smarty.const._MD_ROKIGRADES_CONFIRM_OK}>" data-cancel="<{$smarty.const._MD_ROKIGRADES_CONFIRM_CANCEL}>"></span>
<{/if}>
<div class="rg-main">
<{* 沒有選單的頁面由各自的樣板顯示錯誤，這裡再顯示會重複。 *}><{if $rg.menu|default:[] and $rg.error|default:''}><div id="rg-error" class="rg-error" role="alert"><{$rg.error}></div><{/if}>
<{if $rg.done|default:[]}><div class="rg-guide" role="status"><div><p><strong><{$rg.done.text}></strong></p><p><{$smarty.const._MD_ROKIGRADES_IMPORT_NOTES}></p><ul><{foreach $rg.done.notes as $x}><li><{$x}></li><{/foreach}></ul></div></div><{/if}>
<{if $rg.guide|default:[]}><div class="rg-guide"><p><strong><{$rg.guide.text}></strong> <span class="rg-guide-state <{$rg.guide.state}>"><{if $rg.guide.state == 'done'}><{$smarty.const._MD_ROKIGRADES_SETUP_DONE}><{elseif $rg.guide.state == 'check'}><{$smarty.const._MD_ROKIGRADES_SETUP_CHECK}><{else}><{$smarty.const._MD_ROKIGRADES_STATE_INCOMPLETE}><{/if}></span><{if $rg.guide.state != 'done'}><br><small><{$rg.guide.help}></small><{/if}></p><{if $rg.guide.next}><a class="btn btn-primary" href="<{$rg_base}><{$rg.guide.next.path}>"><{$rg.guide.next.name}></a><{/if}></div><{/if}>
<{include file="db:op_roki_grades_`$rg.now_op`.tpl"}>
<{* 隱藏的提示放最後，放前面會使標題不再是第一個子元素而改變間距。 *}>
<{if $rg_op}><div id="rg-old" hidden data-op="<{$rg_op}>" data-field="<{$rg_field}>" data-old="<{$rg_old}>"></div><{/if}>
<{if $rg_login}><div id="rg-expired" data-who="<{$rg_who}>" class="rg-error" role="alert" tabindex="-1" hidden><{$smarty.const._MD_ROKIGRADES_LOGIN_EXPIRED}> <a href="<{$rg_login}>" target="_blank" rel="noopener"><{$smarty.const._MD_ROKIGRADES_LOGIN_AGAIN}></a></div><{/if}>
</div>
</div>
</div>
