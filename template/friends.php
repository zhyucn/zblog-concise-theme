{* Template Name:朋友（友情链接） *}
{template:header}
<section class="fr-card fr-pagehead">
  <p class="fr-pagehead-kicker">{$lang['Concise']['friends']}</p>
  <h1 class="fr-pagehead-title">{$lang['Concise']['friends']}</h1>
  <p class="fr-pagehead-sub">{$lang['Concise']['friends_intro']}</p>
</section>

<section class="fr-card fr-friends">
  <h2 class="fr-friends-title">{$lang['Concise']['friends_list']}</h2>
  {php}echo concise_friends_list_html();{/php}
</section>

<section class="fr-card fr-friends" id="apply">
  <h2 class="fr-friends-title">{$lang['Concise']['friends_apply']}</h2>
  <p class="fr-friends-sub">{$lang['Concise']['friends_apply_desc']}</p>
  {php}echo concise_friends_form_html();{/php}
</section>
{template:footer}