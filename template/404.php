{* Template Name:404错误页 *}
{template:header}
<section class="fr-card fr-404">
  <p class="fr-404-code" aria-hidden="true">404</p>
  <h1 class="fr-404-title">{$lang['Concise']['not_found_title']}</h1>
  <p class="fr-404-desc">{$lang['Concise']['not_found_desc']}</p>
  <form class="fr-search fr-search-wide" method="post" action="{$host}zb_system/cmd.php?act=search" role="search">
    <label class="fr-sr-only" for="frSearch404">{$lang['Concise']['search_placeholder']}</label>
    <input id="frSearch404" class="fr-search-input" type="text" name="q" placeholder="{$lang['Concise']['search_placeholder']}" maxlength="60">
    <button class="fr-search-btn" type="submit" aria-label="{$lang['msg']['search']}">
      <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.75" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M15.6 15.6 21 21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
    </button>
  </form>
  <p class="fr-404-actions"><a class="fr-btn fr-btn-primary" href="{$host}">{$lang['Concise']['back_home']}</a></p>
</section>
{template:footer}