{* Template Name:评论验证码 *}
{if $option['ZC_COMMENT_VERIFY_ENABLE'] && !$zbp.CheckRights('NoValidCode')}
<div class="fr-verify">
  <label for="inpVerify">{$lang['msg']['validcode']}<span class="fr-req">*</span></label>
  <input type="text" name="inpVerify" id="inpVerify" class="fr-input" value="" tabindex="4" autocomplete="off" inputmode="text">
  <img class="fr-verify-img" src="{$article.ValidCodeUrl}" alt="{$lang['msg']['validcode']}" title="点击刷新验证码" onclick="javascript:this.src='{$article.ValidCodeUrl}&amp;tm='+Math.random();">
</div>
{/if}