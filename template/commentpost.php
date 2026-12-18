{* Template Name:评论发布框 *}
<div class="fr-reply" id="divCommentPost">
  <a id="comment" class="fr-anchor" aria-hidden="true"></a>
  <div class="fr-reply-head">
    <h3 class="fr-reply-title">
      {if $user.ID>0}{$user.StaticName} · {/if}{$lang['frosted']['add_comment']}
    </h3>
    <a class="fr-reply-cancel" rel="nofollow" id="cancel-reply" href="#divCommentPost" style="display:none;">{$lang['frosted']['cancel_reply']}</a>
  </div>

  <form id="frmSumbit" class="fr-form" target="_self" method="post" action="{$article.CommentPostUrl}">
    <input type="hidden" name="inpId" id="inpId" value="{$article.ID}">
    <input type="hidden" name="inpRevID" id="inpRevID" value="0">
    {if $user.ID>0}
    <input type="hidden" name="inpName" id="inpName" value="{$user.StaticName}">
    <input type="hidden" name="inpEmail" id="inpEmail" value="{$user.Email}">
    <input type="hidden" name="inpHomePage" id="inpHomePage" value="{$user.HomePage}">
    {else}
    <div class="fr-form-cols">
      <div class="fr-form-row">
        <label for="inpName">{$lang['msg']['name']}<span class="fr-req">*</span></label>
        <input type="text" name="inpName" id="inpName" class="fr-input" value="{$user.StaticName}" tabindex="1" autocomplete="nickname">
      </div>
      <div class="fr-form-row">
        <label for="inpEmail">{$lang['msg']['email']}</label>
        <input type="text" name="inpEmail" id="inpEmail" class="fr-input" value="{$user.Email}" tabindex="2" autocomplete="email">
      </div>
      <div class="fr-form-row">
        <label for="inpHomePage">{$lang['msg']['homepage']}</label>
        <input type="text" name="inpHomePage" id="inpHomePage" class="fr-input" value="{$user.HomePage}" tabindex="3" autocomplete="url">
      </div>
    </div>
    <div class="fr-form-row">
      {template:commentpost-verify}
    </div>
    {/if}

    <div class="fr-form-row fr-form-textarea">
      <label for="txaArticle">{$lang['msg']['content']}<span class="fr-req">*</span></label>
      <textarea name="txaArticle" id="txaArticle" class="fr-input" rows="5" tabindex="5"></textarea>
    </div>

    <div class="fr-form-actions">
      <button type="submit" name="sumbit" tabindex="6" value="提交" class="fr-btn fr-btn-primary" onclick="return zbp.comment.post()">{$lang['msg']['submit']}</button>
      <p class="fr-form-note">{$lang['frosted']['reply_notice']}</p>
    </div>
  </form>
</div>