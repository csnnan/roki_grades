<{if $rg.students}>
<h4><{$smarty.const._MD_ROKIGRADES_MY_STUDENTS}></h4>
<{foreach $rg.students as $s}>
<p><strong><{$s.name}></strong>（<{$s.relation}>）</p>
<ul class="rg-links"><{foreach $s.terms as $t}><li><a href="<{$rg_base}>card.php?student=<{$s.id}>&amp;term=<{$t.id}>"><span class="visually-hidden"><{$s.name}> </span><{$t.label}></a></li><{/foreach}></ul>
<{/foreach}>
<{/if}>
<{if $rg.courses or $rg.classes or $rg.can.classes or $rg.can.scores}>
<{if $rg.term}><{include file="db:sub_roki_grades_term.tpl" page="index.php"}><{else}><p><{$smarty.const._MD_ROKIGRADES_NO_TERM}></p><{/if}>
<{/if}>
<{if $rg.courses}><h4><{$smarty.const._MD_ROKIGRADES_MY_COURSES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-my-courses"}>
<ul class="rg-links" id="rg-my-courses"><{foreach $rg.courses as $c}><li data-grade="<{$c.grade}>" data-class="<{$c.class_name}>" data-subject="<{$c.subject}>"><a href="<{$rg_base}>course.php?id=<{$c.id}>"><{$c.class_name}> <{$c.subject}></a></li><{/foreach}></ul><{/if}>
<{if $rg.classes}><h4><{$smarty.const._MD_ROKIGRADES_MY_CLASSES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-my-classes"}>
<ul class="rg-links" id="rg-my-classes"><{foreach $rg.classes as $c}><li data-grade="<{$c.grade}>"><a href="<{$rg_base}>homeroom.php?id=<{$c.id}>"><{$c.name}></a></li><{/foreach}></ul><{/if}>
<{if $rg.can.classes and $rg.all}><h4><{$smarty.const._MD_ROKIGRADES_FEATURE_CLASSES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-all"}>
<ul class="rg-links" id="rg-all"><{foreach $rg.all as $k}><li data-grade="<{$k.grade}>"><a href="<{$rg_base}>homeroom.php?id=<{$k.id}>"><{$k.name}></a></li><{/foreach}></ul><{/if}>
<{if $rg.can.scores and $rg.every}><h4 id="rg-scores"><{$smarty.const._MD_ROKIGRADES_FEATURE_SCORES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-every" first=true}>
<ul class="rg-links" id="rg-every"><{foreach $rg.every as $c}><li data-grade="<{$c.grade}>" data-class="<{$c.class_name}>" data-subject="<{$c.subject}>" data-teacher="<{$c.teacher}>"><a href="<{$rg_base}>course.php?id=<{$c.id}>"><{$c.class_name}> <{$c.subject}></a></li><{/foreach}></ul><{/if}>
<{if $rg.pending}><div class="rg-note"><{$smarty.const._MD_ROKIGRADES_PENDING_SELF}></div><{/if}>
<{if !$rg.students and !$rg.courses and !$rg.classes and !$rg.menu and !$rg.can.classes and !$rg.can.scores and !$rg.pending}><p><{$smarty.const._MD_ROKIGRADES_NOTHING}></p><{/if}>
<{if !($rg.simulating and $rg.simulating.plain)}><p><a class="btn btn-secondary" href="<{$rg_base}>claim.php"><{$smarty.const._MD_ROKIGRADES_CLAIM}></a></p><{/if}>
