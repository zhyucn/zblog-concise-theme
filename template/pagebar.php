{* Template Name:分页 *}
{if $pagebar}
{foreach $pagebar.buttons as $k=>$v}
{if $pagebar.isFullLink==false && $pagebar.PageNow==$k}
<span class="fr-pager-link is-current" aria-current="page">{$k}</span>
{else}
<a class="fr-pager-link" href="{$v}" title="{$k}">{$k}</a>
{/if}
{/foreach}
{/if}