{* Template Name:搜索页 *}
{template:header}
<section class="fr-card fr-pagehead">
  <p class="fr-pagehead-kicker">{$lang['Concise']['search_result']}</p>
  <h1 class="fr-pagehead-title">{$article.Title}</h1>
  <p class="fr-pagehead-sub">{php}echo sprintf($lang['Concise']['search_result_count'], count($articles));{/php}</p>
</section>

{if count($articles)==0}
<section class="fr-card fr-empty">
  <p class="fr-empty-mark" aria-hidden="true">◌</p>
  <p class="fr-empty-text">{$lang['Concise']['not_found_desc']}</p>
</section>
{else}
<div class="fr-list">
  {foreach $articles as $article}
  {template:post-search}
  {/foreach}
</div>
<nav class="fr-pager" aria-label="{$lang['Concise']['pagination']}">{template:pagebar}</nav>
{/if}
{template:footer}