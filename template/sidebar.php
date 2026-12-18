{* Template Name:侧栏模板 * Template Type:none *}
{if count($sidebar)>0}
{foreach $sidebar as $module}
{template:module}
{/foreach}
{else}
{php}echo concise_latest_card(6);{/php}
{/if}