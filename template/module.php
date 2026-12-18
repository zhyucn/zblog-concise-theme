{* Template Name:单个模块 *}
{if $module.Content}
<dl class="fr-widget" id="{$module.HtmlID}">
{if (!$module.IsHideTitle)&&($module.Name)}
<dt class="fr-widget-title">{$module.Name}</dt>
{/if}
<dd class="fr-widget-body">
{if $module.HtmlID=='divCalendar'}
{php}
if ('1' === frosted_opt('calendar_github')) {
    echo frosted_calendar();
} else {
    echo '<div class="fr-widget-div">' . $module->Content . '</div>';
}
{/php}
{else}
{if $module.Type=='div'}
<div class="fr-widget-div">{$module.Content}</div>
{/if}
{if $module.Type=='ul'}
<ul class="fr-widget-list">{$module.Content}</ul>
{/if}
{/if}
</dd>
</dl>
{/if}