{* Template Name:单条评论 *}
<div class="fr-cmt" id="cmt{$comment.ID}">
  <div class="fr-cmt-avatar" aria-hidden="true">
    <span class="fr-cmt-initial">{php}echo concise_esc(concise_initial($comment->Author->StaticName));{/php}</span>
    <img src="{$comment.Author.Avatar}" alt="" loading="lazy" data-fr-hide-on-error="1">
  </div>
  <div class="fr-cmt-body">
    <header class="fr-cmt-head">
      <a class="fr-cmt-name" href="{$comment.Author.HomePage}" rel="nofollow noopener" target="_blank">{$comment.Author.StaticName}</a>
      <time class="fr-cmt-time" datetime="{$comment.Time('c')}">{$comment.Time('Y-m-d H:i')}</time>
      <a class="fr-cmt-reply" href="#comment" rel="nofollow" data-fr-reply="{$comment.ID}">{$lang['Concise']['reply']}</a>
    </header>
    <div class="fr-cmt-text">{$comment.Content}</div>
    {foreach $comment.Comments as $comment}
    <div class="fr-cmt-children">
      {template:comment}
    </div>
    {/foreach}
  </div>
</div>