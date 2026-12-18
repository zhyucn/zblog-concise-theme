{* Template Name:所有评论模板 *}
{if $socialcomment}
<section class="fr-card fr-comments">{$socialcomment}</section>
{else}
<section class="fr-card fr-comments" id="comments">
  <header class="fr-comments-head">
    <h2 class="fr-comments-title">{$lang['Concise']['comment_list']}</h2>
    {if $article.CommNums>0}<span class="fr-comments-count">{$article.CommNums}</span>{/if}
  </header>

  <span id="AjaxCommentBegin" aria-hidden="true"></span>

  {if empty($comments)}
  <p class="fr-comments-empty">{$lang['Concise']['no_comments']}</p>
  {/if}

  {foreach $comments as $key => $comment}
  {template:comment}
  {/foreach}

  <nav class="fr-pager fr-pager-comments" aria-label="{$lang['Concise']['pagination']}">{template:pagebar}</nav>

  <span id="AjaxCommentEnd" aria-hidden="true"></span>

  {template:commentpost}
</section>
{/if}