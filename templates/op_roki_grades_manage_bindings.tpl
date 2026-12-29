<h3><{$smarty.const._MD_ROKIGRADES_BINDINGS}></h3>
<p><{$smarty.const._MD_ROKIGRADES_BINDINGS_HELP}></p>
<{assign var=act value="`$rg_base`bindings.php"}><{if $rg.class}><{assign var=act value="`$rg_base`bindings.php?class=`$rg.class.id`"}><{/if}>
<h4><{$smarty.const._MD_ROKIGRADES_BINDING_UPDATE}></h4>
<form method="post" action="<{$act}>" data-confirm="<{$smarty.const._MD_ROKIGRADES_CONFIRM_BINDING}>"><{$rg_token}>
<p><label for="rg-no"><{$smarty.const._MD_ROKIGRADES_STUDENT_NO}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-no" class="form-control" name="student_no" value="<{$rg.input.student_no|default:''}>" required maxlength="30" autocomplete="off"></p>
<p><label for="rg-uname"><{$smarty.const._MD_ROKIGRADES_BINDING_UNAME}></label><input id="rg-uname" class="form-control" name="uname" value="<{$rg.input.uname|default:''}>" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false"></p>
<p><label for="rg-why"><{$smarty.const._MD_ROKIGRADES_BINDING_WHY}> <span class="rg-required" aria-hidden="true"><{$smarty.const._MD_ROKIGRADES_REQUIRED}></span></label><input id="rg-why" class="form-control" name="why" value="<{$rg.input.why|default:''}>" required maxlength="100"></p>
<div class="rg-bar"><button type="submit" class="btn btn-primary" name="op" value="binding_update"><{$smarty.const._MD_ROKIGRADES_BINDING_SUBMIT}></button><button type="submit" class="btn btn-secondary" name="op" value="binding_destroy"><{$smarty.const._MD_ROKIGRADES_BINDING_DESTROY}></button></div>
</form>
<h4><{$smarty.const._MD_ROKIGRADES_PENDING}></h4>
<{if $rg.pending}><{include file="db:sub_roki_grades_filter.tpl" list="rg-pending"}>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$smarty.const._MD_ROKIGRADES_PENDING_CAPTION}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$smarty.const._MD_ROKIGRADES_PENDING_CAPTION}></caption>
<thead><tr><th scope="col"><{$smarty.const._MD_ROKIGRADES_ACCOUNT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_PENDING_CLASS}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_PENDING_REASON}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_PENDING_SEEN}></th></tr></thead><tbody id="rg-pending">
<{foreach $rg.pending as $p}><tr data-grade="<{$p.grade}>"><th scope="row"><{$p.account}></th><td><{$p.name}></td><td><{$p.class_name}></td><td><{$p.reason}></td><td><{$p.seen}></td></tr><{/foreach}>
</tbody></table></div><{else}><p><{$smarty.const._MD_ROKIGRADES_PENDING_NONE}></p><{/if}>
<{if $rg.classes}><h4><{$smarty.const._MD_ROKIGRADES_BINDING_STATUS}></h4>
<form method="get" action="<{$rg_base}>bindings.php" class="rg-bar"><label for="rg-class"><{$smarty.const._MD_ROKIGRADES_CLASS}></label>
<select id="rg-class" class="form-select" name="class"><{foreach $rg.classes as $k}><option value="<{$k.id}>"<{if $rg.class and $k.id == $rg.class.id}> selected<{/if}>><{$k.name}></option><{/foreach}></select>
<button type="submit" class="btn btn-secondary"><{$smarty.const._MD_ROKIGRADES_VIEW}></button></form><{/if}>
<{if $rg.class}><{include file="db:sub_roki_grades_filter.tpl" list="rg-students"}>
<div class="rg-scroll" tabindex="0" role="region" aria-label="<{$rg.class.name}> <{$smarty.const._MD_ROKIGRADES_BINDING_STATUS}>"><table class="table table-bordered">
<caption style="caption-side: top;"><{$rg.class.name}> <{$smarty.const._MD_ROKIGRADES_BINDING_STATUS}></caption>
<thead><tr><th scope="col" class="n"><{$smarty.const._MD_ROKIGRADES_SEAT}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_STUDENT_NO}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_NAME}></th><th scope="col"><{$smarty.const._MD_ROKIGRADES_ACCOUNT}></th></tr></thead><tbody id="rg-students">
<{foreach $rg.students as $s}><tr><td class="n"><{$s.seat_no}></td><td><{$s.student_no}></td><th scope="row"><{$s.name}></th><td><{if $s.account}><{$s.account}><{else}><{$smarty.const._MD_ROKIGRADES_BINDING_NONE}><{/if}></td></tr><{/foreach}>
</tbody></table></div><{/if}>
<p><a class="btn btn-secondary" href="<{$rg_base}>index.php"><{$smarty.const._MD_ROKIGRADES_BACK}></a></p>
