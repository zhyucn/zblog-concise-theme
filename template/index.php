{* Template Name:首页及列表页 *}
{template:header}
{if count($articles)==0}
<section class="fr-card fr-empty">
  <p class="fr-empty-mark" aria-hidden="true">◌</p>
  <p class="fr-empty-text">{$lang['Concise']['no_post']}</p>
</section>
{else}
<div class="fr-list">
  {foreach $articles as $article}
  {if $article.TopType}
  {template:post-istop}
  {else}
  {template:post-multi}
  {/if}
  {/foreach}
</div>
<nav class="fr-pager" aria-label="{$lang['Concise']['pagination']}">{template:pagebar}</nav>
{/if}
{template:footer}