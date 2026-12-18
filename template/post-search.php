{* Template Name:搜索结果页文章 *}
<article class="fr-card fr-post fr-post-compact">
  <h2 class="fr-post-title"><a href="{$article.Url}">{$article.Title}</a></h2>
  <div class="fr-post-intro">{$article.Intro}</div>
  <footer class="fr-post-foot">
    <a class="fr-chip fr-chip-plain" href="{$article.Category.Url}">{$article.Category.Name}</a>
    <time class="fr-post-date" datetime="{$article.Time('c')}">{$article.Time('Y-m-d')}</time>
    <span class="fr-post-sep" aria-hidden="true">·</span>
    <span>{$article.ViewNums} {$lang['Concise']['views']}</span>
    <a class="fr-more" href="{$article.Url}">{$lang['Concise']['read_more']}<span aria-hidden="true">›</span></a>
  </footer>
</article>