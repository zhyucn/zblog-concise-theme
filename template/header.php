{* Template Name:公共头部 *}
<!DOCTYPE html>
<html lang="{$lang['lang_bcp47']}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="X-UA-Compatible" content="ie=edge">
<meta name="generator" content="{$zblogphp}">
<meta name="renderer" content="webkit">
<title>{if $title}{$name}{php}echo concise_esc(concise_title_sep());{/php}{$title}{else}{$name}{/if}</title>
{php}echo concise_seo_head();{/php}
<link rel="stylesheet" href="{$host}zb_users/theme/{$theme}/style/{$style}.css?v={$themeinfo['version']}">
{php}echo concise_theme_css();{/php}
<script src="{$host}zb_system/script/jquery-latest.min.js?v={$version}"></script>
<script src="{$host}zb_system/script/zblogphp.js?v={$version}"></script>
<script src="{$host}zb_system/script/c_html_js_add.php?{if isset($html_js_hash)}hash={$html_js_hash}&{/if}v={$version}"></script>
<script src="{$host}zb_users/theme/{$theme}/script/custom.js?v={$themeinfo['version']}" defer></script>
{$header}
{if $type=='index'&&$page=='1'}
<link rel="alternate" type="application/rss+xml" href="{$feedurl}" title="{$name}">
{if $option['ZC_XMLRPC_ENABLE']}
<link rel="EditURI" type="application/rsd+xml" title="RSD" href="{$host}zb_system/xml-rpc/?rsd">
<link rel="wlwmanifest" type="application/wlwmanifest+xml" href="{$host}zb_system/xml-rpc/wlwmanifest.xml">
{/if}
{/if}
</head>
<body class="fr-body fr-t-{$type}{php}if ('1' === concise_opt('rain_show')) { echo ' fr-rain-on'; }{/php}">
<a class="fr-skip" href="#frMain">{$lang['Concise']['skip_to_content']}</a>

<header class="fr-header">
  <div class="fr-shell fr-header-inner">
    <a class="fr-brand" href="{$host}" title="{$name}">
      {php}
      $frBrandMode = concise_opt('brand_mode');
      $frLogo = concise_logo_url();
      if ('title' !== $frBrandMode) {
          if ($frLogo !== '') {
              echo '<span class="fr-brand-badge fr-brand-badge-logo" aria-hidden="true"><img src="' . concise_esc($frLogo) . '" alt=""></span>';
          } else {
              echo '<span class="fr-brand-badge" aria-hidden="true">' . concise_esc(concise_initial($GLOBALS['zbp']->name)) . '</span>';
          }
      }
      {/php}
      {if 'logo' !== $frBrandMode}
      {if $type=='index' || $type=='category' || $type=='tag' || $type=='author' || $type=='date'}
      <h1 class="fr-brand-text"><span class="fr-brand-name">{$name}</span></h1>
      {else}
      <span class="fr-brand-text"><strong class="fr-brand-name">{$name}</strong></span>
      {/if}
      {else}
      {if $type=='index' || $type=='category' || $type=='tag' || $type=='author' || $type=='date'}
      <h1 class="fr-sr-only">{$name}</h1>
      {/if}
      {/if}
    </a>

    <form class="fr-search" method="post" action="{$host}zb_system/cmd.php?act=search" role="search">
      <label class="fr-sr-only" for="frSearchInput">{$lang['Concise']['search_placeholder']}</label>
      <input id="frSearchInput" class="fr-search-input" type="text" name="q" value="" placeholder="{$lang['Concise']['search_placeholder']}" autocomplete="off" maxlength="60">
      <button class="fr-search-btn" type="submit" aria-label="{$lang['msg']['search']}">
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.75" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M15.6 15.6 21 21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
      </button>
    </form>

    <div class="fr-header-actions">
      {if $user.ID > 0}
      <a class="fr-login" href="{$host}zb_system/admin/index.php" title="{$lang['Concise']['admin']}">
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="3.6" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M4.8 20c.6-3.7 3.5-5.6 7.2-5.6s6.6 1.9 7.2 5.6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
        <span>{$lang['Concise']['admin']}</span>
      </a>
      {else}
      <a class="fr-login" href="{$host}zb_system/cmd.php?act=login" title="{$lang['Concise']['login']}">
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="3.6" fill="none" stroke="currentColor" stroke-width="2"></circle><path d="M4.8 20c.6-3.7 3.5-5.6 7.2-5.6s6.6 1.9 7.2 5.6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path></svg>
        <span>{$lang['Concise']['login']}</span>
      </a>
      {/if}
      <a class="fr-rss" href="{$feedurl}" target="_blank" rel="nofollow noopener" title="RSS">
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M4 11a9 9 0 0 1 9 9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path><path d="M4 4a16 16 0 0 1 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path><circle cx="5" cy="19" r="2" fill="currentColor"></circle></svg>
        <span>RSS</span>
      </a>
    </div>
  </div>

  <nav class="fr-nav fr-nav-top" aria-label="{$lang['Concise']['main_nav']}">
    <div class="fr-shell">
      <ul class="fr-nav-list">
        {php}echo concise_nav_items();{/php}
      </ul>
    </div>
  </nav>
</header>

<main class="fr-shell fr-layout" id="frMain">
  <aside class="fr-side" aria-label="{$lang['Concise']['site_info']}">
    {php}echo concise_author_card();{/php}
    {template:sidebar}
  </aside>
  <div class="fr-main">