{* Template Name:公共底部 *}
  </div><!-- /.fr-main -->
</main>

<footer class="fr-footer">
  <div class="fr-shell fr-footer-inner">
    <p class="fr-footer-line fr-footer-copy">{$copyright}</p>
    {php}$__fr_note = trim(concise_opt('footer_text'));if ($__fr_note !== '') {echo '<p class="fr-footer-line fr-footer-note">' . concise_esc($__fr_note) . '</p>';}{/php}
    <p class="fr-footer-line fr-footer-meta">
      <span>Powered by {php}echo concise_powered_by();{/php}</span>
      {php}$__fr_beian = concise_beian();if ($__fr_beian !== '') {echo '<span class="fr-footer-dot" aria-hidden="true">·</span>' . $__fr_beian;}{/php}
    </p>
  </div>
</footer>

<button class="fr-backtop" type="button" aria-label="{$lang['Concise']['back_top']}" hidden>
  <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12 19V5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path><path d="M5.5 11.5 12 5l6.5 6.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path></svg>
</button>

{$footer}
</body>
</html>