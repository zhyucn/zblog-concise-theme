{* Template Name:页面页页面内容 *}
<article class="fr-card fr-single">
  <nav class="fr-crumbs" aria-label="{$lang['Concise']['breadcrumb']}">
    <a href="{$host}">{$lang['Concise']['home']}</a>
    <span class="fr-crumb-sep" aria-hidden="true">/</span>
    <span>{$article.Title}</span>
  </nav>

  <h1 class="fr-single-title">{$article.Title}</h1>

  <div class="fr-article">{$article.Content}</div>
</article>

{if !$article.IsLock}
{template:comments}
{/if}