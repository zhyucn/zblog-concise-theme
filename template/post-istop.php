{* Template Name:列表页单条置顶文章 *}
{php}
$thumb = '';
$thumbEsc = '';
if (preg_match('/<img\b[^>]*\bsrc=(["\'])([^"\']+)\1/i', $article->Content, $m)) {
    $thumb = $m[2];
    $thumbEsc = htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8');
}
$intro = frosted_excerpt($article, 120);
$postClass = 'fr-card fr-post fr-post-top fr-post-has-thumb';
{/php}
<article class="{$postClass}">
  <div class="fr-post-body">
    <header class="fr-post-head">
      <span class="fr-chip fr-chip-top">{$lang['frosted']['pinned']}</span>
      <a class="fr-chip fr-chip-plain" href="{$article.Category.Url}">{$article.Category.Name}</a>
      <time class="fr-post-date" datetime="{$article.Time('c')}">{$article.Time('Y-m-d')}</time>
    </header>
    <h2 class="fr-post-title"><a href="{$article.Url}">{$article.Title}</a></h2>
    <div class="fr-post-intro">{$intro}</div>
    <footer class="fr-post-foot">
      <span class="fr-post-author">{$article.Author.StaticName}</span>
      <span class="fr-post-sep" aria-hidden="true">·</span>
      <span>{$article.ViewNums} {$lang['frosted']['views']}</span>
      <span class="fr-post-sep" aria-hidden="true">·</span>
      <span>{$article.CommNums} {$lang['frosted']['comments']}</span>
      <a class="fr-more" href="{$article.Url}">{$lang['frosted']['read_more']}<span aria-hidden="true">›</span></a>
    </footer>
  </div>
  {if $thumb}
  <a class="fr-post-thumb" href="{$article.Url}" tabindex="-1" aria-hidden="true">
    <img src="{$thumbEsc}" alt="{$article.Title}" loading="lazy" width="600" height="400">
  </a>
  {else}
  <a class="fr-post-thumb fr-post-thumb-empty" href="{$article.Url}" tabindex="-1" aria-hidden="true">
    <span>{$article.Category.Name}</span>
  </a>
  {/if}
</article>



