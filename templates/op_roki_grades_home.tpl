<{if $rg.menu}><details class="rg-setup"<{if !$rg.term}> open<{/if}>>
<summary id="rg-setup-title"><{$smarty.const._MD_ROKIGRADES_SETUP_TITLE}></summary>
<p class="rg-setup-intro"><{$smarty.const._MD_ROKIGRADES_SETUP_INTRO}></p>
<ol class="rg-steps">
<li<{if $rg.term}> class="done"<{else}> class="current"<{/if}>><a href="<{$rg_base}>terms.php"><span class="rg-step-no" aria-hidden="true"><{if $rg.term}>✓<{else}>1<{/if}></span><span><strong><{$smarty.const._MD_ROKIGRADES_SETUP_1}></strong><small><{$smarty.const._MD_ROKIGRADES_SETUP_1_HELP}><{if $rg.term}>（<{$smarty.const._MD_ROKIGRADES_SETUP_DONE}>）<{else}>（<{$smarty.const._MD_ROKIGRADES_SETUP_FIRST}>）<{/if}></small></span></a></li>
<li><a href="<{$rg_base}>roster.php"><span class="rg-step-no" aria-hidden="true">2</span><span><strong><{$smarty.const._MD_ROKIGRADES_SETUP_2}></strong><small><{$smarty.const._MD_ROKIGRADES_SETUP_2_HELP}></small></span></a></li>
<li><a href="<{$rg_base}>courses.php"><span class="rg-step-no" aria-hidden="true">3</span><span><strong><{$smarty.const._MD_ROKIGRADES_SETUP_3}></strong><small><{$smarty.const._MD_ROKIGRADES_SETUP_3_HELP}></small></span></a></li>
<li><a href="<{$rg_base}>subjects.php"><span class="rg-step-no" aria-hidden="true">4</span><span><strong><{$smarty.const._MD_ROKIGRADES_SETUP_4}></strong><small><{$smarty.const._MD_ROKIGRADES_SETUP_4_HELP}></small></span></a></li>
<li><a href="<{$rg_base}>permissions.php"><span class="rg-step-no" aria-hidden="true">5</span><span><strong><{$smarty.const._MD_ROKIGRADES_SETUP_5}></strong><small><{$smarty.const._MD_ROKIGRADES_SETUP_5_HELP}></small></span></a></li>
<li><a href="<{$rg_base}>notices.php"><span class="rg-step-no" aria-hidden="true">6</span><span><strong><{$smarty.const._MD_ROKIGRADES_SETUP_6}></strong><small><{$smarty.const._MD_ROKIGRADES_SETUP_6_HELP}></small></span></a></li>
</ol>
<p class="rg-setup-note"><{$smarty.const._MD_ROKIGRADES_SETUP_NOTE}></p>
</details><{/if}>
<{if $rg.students}>
<section class="rg-section" aria-labelledby="rg-home-students">
<h4 id="rg-home-students"><{$smarty.const._MD_ROKIGRADES_MY_STUDENTS}></h4>
<{foreach $rg.students as $s}>
<p><strong><{$s.name}></strong>（<{$s.relation}>）</p>
<ul class="rg-links"><{foreach $s.terms as $t}><li><a href="<{$rg_base}>card.php?student=<{$s.id}>&amp;term=<{$t.id}>"><span class="visually-hidden"><{$s.name}> </span><{$t.label}></a></li><{/foreach}></ul>
<{/foreach}>
</section>
<{/if}>
<{if $rg.courses or $rg.classes or $rg.can.classes or $rg.can.scores}>
<{if $rg.term}><{include file="db:sub_roki_grades_term.tpl" page="index.php"}><{else}><p><{$smarty.const._MD_ROKIGRADES_NO_TERM}></p><{/if}>
<{/if}>
<{if $rg.courses}><section class="rg-section" aria-labelledby="rg-home-courses"><h4 id="rg-home-courses"><{$smarty.const._MD_ROKIGRADES_MY_COURSES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-my-courses"}>
<ul class="rg-links" id="rg-my-courses"><{foreach $rg.courses as $c}><li data-grade="<{$c.grade}>" data-class="<{$c.class_name}>" data-subject="<{$c.subject}>"><a href="<{$rg_base}>course.php?id=<{$c.id}>"><{$c.class_name}> <{$c.subject}></a></li><{/foreach}></ul></section><{/if}>
<{if $rg.classes}><section class="rg-section" aria-labelledby="rg-home-classes"><h4 id="rg-home-classes"><{$smarty.const._MD_ROKIGRADES_MY_CLASSES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-my-classes"}>
<ul class="rg-links" id="rg-my-classes"><{foreach $rg.classes as $c}><li data-grade="<{$c.grade}>"><a href="<{$rg_base}>homeroom.php?id=<{$c.id}>"><{$c.name}></a></li><{/foreach}></ul></section><{/if}>
<{if $rg.can.classes and $rg.all}><section class="rg-section" aria-labelledby="rg-home-all-classes"><h4 id="rg-home-all-classes"><{$smarty.const._MD_ROKIGRADES_FEATURE_CLASSES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-all"}>
<ul class="rg-links" id="rg-all"><{foreach $rg.all as $k}><li data-grade="<{$k.grade}>"><a href="<{$rg_base}>homeroom.php?id=<{$k.id}>"><{$k.name}></a></li><{/foreach}></ul></section><{/if}>
<{if $rg.can.scores and $rg.every}><section class="rg-section" aria-labelledby="rg-scores"><h4 id="rg-scores"><{$smarty.const._MD_ROKIGRADES_FEATURE_SCORES}></h4>
<{include file="db:sub_roki_grades_filter.tpl" list="rg-every" first=true}>
<ul class="rg-links" id="rg-every"><{foreach $rg.every as $c}><li data-grade="<{$c.grade}>" data-class="<{$c.class_name}>" data-subject="<{$c.subject}>" data-teacher="<{$c.teacher}>"><a href="<{$rg_base}>course.php?id=<{$c.id}>"><{$c.class_name}> <{$c.subject}></a></li><{/foreach}></ul></section><{/if}>
<{if $rg.pending}><div class="rg-note"><{$smarty.const._MD_ROKIGRADES_PENDING_SELF}></div><{/if}>
<{if !$rg.students and !$rg.courses and !$rg.classes and !$rg.menu and !$rg.can.classes and !$rg.can.scores and !$rg.pending}><p><{$smarty.const._MD_ROKIGRADES_NOTHING}></p><{/if}>
<{if !($rg.simulating and $rg.simulating.plain)}><p><a class="btn btn-secondary" href="<{$rg_base}>claim.php"><{$smarty.const._MD_ROKIGRADES_CLAIM}></a></p><{/if}>
