{* Template Name:单条评论 *}
<article class="fr-cmt" id="cmt{$comment.ID}">
  <div class="fr-cmt-avatar" aria-hidden="true">
    <span class="fr-cmt-initial">{php}echo frosted_esc(frosted_initial($comment->Author->StaticName));{/php}</span>
    <img src="{$comment.Author.Avatar}" alt="" loading="lazy" onerror="this.parentNode.removeChild(this)">
  </div>
  <div class="fr-cmt-body">
    <header class="fr-cmt-head">
      <a class="fr-cmt-name" href="{$comment.Author.HomePage}" rel="nofollow noopener" target="_blank">{$comment.Author.StaticName}</a>
      <time class="fr-cmt-time">{$comment.Time('Y-m-d H:i')}</time>
      <a class="fr-cmt-reply" href="#comment" rel="nofollow" onclick="zbp.comment.reply('{$comment.ID}');return false;">{$lang['frosted']['reply']}</a>
    </header>
    <div class="fr-cmt-text">{$comment.Content}</div>
    {foreach $comment.Comments as $comment}
    <div class="fr-cmt-children">
      {template:comment}
    </div>
    {/foreach}
  </div>
</article>