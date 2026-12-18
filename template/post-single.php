{* Template Name:文章页文章内容 *}
<article class="fr-card fr-single">
  <nav class="fr-crumbs" aria-label="{$lang['Concise']['breadcrumb']}">
    <a href="{$host}">{$lang['Concise']['home']}</a>
    <span class="fr-crumb-sep" aria-hidden="true">/</span>
    <a href="{$article.Category.Url}">{$article.Category.Name}</a>
  </nav>

  <h1 class="fr-single-title">{$article.Title}</h1>

  <div class="fr-single-meta">
    <span class="fr-meta-avatar" aria-hidden="true">{php}echo concise_esc(concise_initial($article->Author->StaticName));{/php}</span>
    <span class="fr-single-author">{$article.Author.StaticName}</span>
    <time class="fr-single-time" datetime="{$article.Time('c')}">{$article.Time('Y-m-d')}</time>
    <span class="fr-post-sep" aria-hidden="true">·</span>
    <span>{$article.ViewNums} {$lang['Concise']['views']}</span>
    <span class="fr-post-sep" aria-hidden="true">·</span>
    <span>{$article.CommNums} {$lang['Concise']['comments']}</span>
  </div>

  <div class="fr-article">{$article.Content}</div>

  {if count($article.Tags)>0}
  <div class="fr-tags">
    <span class="fr-tags-label">{$lang['msg']['tags']}</span>
    {foreach $article.Tags as $tag}
    <a class="fr-tag" href="{$tag.Url}">{$tag.Name}</a>
    {/foreach}
  </div>
  {/if}
</article>

{if !$article.IsLock}
{template:comments}
{/if}