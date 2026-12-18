{* Template Name:所有评论模板 *}
{if $socialcomment}
<section class="fr-card fr-comments">{$socialcomment}</section>
{else}
<section class="fr-card fr-comments" id="comments">
  <header class="fr-comments-head">
    <h2 class="fr-comments-title">{$lang['frosted']['comment_list']}</h2>
    {if $article.CommNums>0}<span class="fr-comments-count">{$article.CommNums}</span>{/if}
  </header>

  <label id="AjaxCommentBegin"></label>

  {if empty($comments)}
  <p class="fr-comments-empty">还没有评论，来说两句吧。</p>
  {/if}

  {foreach $comments as $key => $comment}
  {template:comment}
  {/foreach}

  <nav class="fr-pager fr-pager-comments">{template:pagebar}</nav>

  <label id="AjaxCommentEnd"></label>

  {template:commentpost}
</section>
{/if}