<?php
/**
 * Concise —— 主题入口文件
 *
 * 职责：
 * 1. 注册主题语言包与后台钩子（左侧菜单、主题管理子菜单）；
 * 2. 提供主题配置的读取、校验与默认值；
 * 3. 输出前台 CSS 变量、作者名片与兜底模块 HTML。
 *
 * @package concise
 * @version 1.0.17
 */

if (!defined('CONCISE_VERSION')) {
    define('CONCISE_VERSION', '1.0.17');
}

RegisterPlugin('Concise', 'ActivePlugin_concise');

/**
 * 主题配置默认值，键名与 manager.php 表单字段一一对应。
 *
 * @return array
 */
function concise_defaults()
{
    return array(
        'color_accent'  => '#24445e',
        'color_accent2' => '#46647a',
        'color_bg'      => '#ffffff',
        'color_text'    => '#17222b',
        'card_alpha'    => '48',
        'card_radius'   => '22',
        'author_show'   => '1',
        'author_avatar' => '',
        'bg_image'      => '',
        'rain_show'     => '0',
        'logo'          => '',
        'brand_mode'    => 'both',
        'beian'         => '',
        'beian_url'     => 'https://beian.miit.gov.cn/',
        'footer_text'   => '',
        'friends_data'  => '[]',
        'friends_enabled' => '1',
        'friends_auto_approve' => '0',
        'friends_check_enabled' => '0',
        'friends_last_check' => '0',
        'friends_label' => '',
        'friends_intro' => '',
        'friends_apply_desc' => '',
        'seo_on'            => '0',
        'seo_title_sep'     => ' - ',
        'seo_keywords'      => '',
        'seo_description'   => '',
        'seo_auto_desc'     => '1',
        'seo_auto_keywords' => '1',
        'seo_canonical'     => '1',
        'seo_og'            => '1',
        'calendar_github'   => '0',
    );
}

/**
 * 读取主题配置（带默认值兜底，单次请求内静态缓存）。
 *
 * @param string|null $key 为空时返回全部配置
 *
 * @return array|string
 */
function concise_opt($key = null)
{
    global $zbp;

    static $opts = null;

    if ($opts === null) {
        $opts = concise_defaults();
        if (isset($zbp)) {
            $cfg = $zbp->Config('Concise');
            $has_brand_mode = isset($cfg->brand_mode) && trim((string) $cfg->brand_mode) !== '';
            foreach (array_keys($opts) as $k) {
                if (!isset($cfg->$k)) {
                    continue;
                }
                $raw = (string) $cfg->$k;
                if ('seo_title_sep' === $k) {
                    // 分隔符可能包含首尾空格，不能被 trim 吃掉。
                    if ($raw !== '') {
                        $opts[$k] = $raw;
                    }
                    continue;
                }
                if (trim($raw) !== '') {
                    $opts[$k] = trim($raw);
                }
            }
            // 兼容旧版「显示 Logo 旁标题」布尔开关：0 视为仅显示 Logo。
            if (!$has_brand_mode && isset($cfg->logo_title_show) && '0' === trim((string) $cfg->logo_title_show)) {
                $opts['brand_mode'] = 'logo';
            }
        }
        if (!in_array($opts['brand_mode'], array('logo', 'title', 'both'), true)) {
            $opts['brand_mode'] = 'both';
        }
    }

    if ($key === null) {
        return $opts;
    }

    return isset($opts[$key]) ? $opts[$key] : '';
}

/**
 * 取一个合法的十六进制颜色，非法时回退默认值。
 *
 * @param string $key 配置键
 *
 * @return string
 */
function concise_color($key)
{
    $value = concise_opt($key);
    $defaults = concise_defaults();

    return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $defaults[$key];
}

/**
 * 取一个被限制在区间内的整数配置。
 *
 * @param string $key   配置键
 * @param int    $min   下限
 * @param int    $max   上限
 * @param int    $fallback 兜底值
 *
 * @return int
 */
function concise_num($key, $min, $max, $fallback)
{
    $value = concise_opt($key);
    if (!preg_match('/^\d+$/', $value)) {
        return $fallback;
    }

    return max($min, min($max, (int) $value));
}

/**
 * 十六进制颜色转 rgba()，用于光斑与描边。
 *
 * @param string $hex   形如 #24455a
 * @param float  $alpha 透明度 0-1
 *
 * @return string
 */
function concise_rgba($hex, $alpha = 0.3)
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6) {
        return 'rgba(36,69,90,' . $alpha . ')';
    }

    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));

    return 'rgba(' . $r . ',' . $g . ',' . $b . ',' . $alpha . ')';
}

/**
 * 将颜色向白色混合，生成浅色底（用于标签底色、悬停背景）。
 *
 * @param string $hex   形如 #24455a
 * @param float  $ratio 混白比例 0-1
 *
 * @return string
 */
function concise_mix_white($hex, $ratio = 0.88)
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6) {
        return '#f2fbfa';
    }

    $r = (int) round(hexdec(substr($hex, 0, 2)) + (255 - hexdec(substr($hex, 0, 2))) * $ratio);
    $g = (int) round(hexdec(substr($hex, 2, 2)) + (255 - hexdec(substr($hex, 2, 2))) * $ratio);
    $b = (int) round(hexdec(substr($hex, 4, 2)) + (255 - hexdec(substr($hex, 4, 2))) * $ratio);

    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

/**
 * 生成前台主题 CSS 变量。
 *
 * @return string
 */
function concise_theme_css()
{
    $accent = concise_color('color_accent');
    $accent2 = concise_color('color_accent2');
    $bg = concise_color('color_bg');
    $text = concise_color('color_text');
    $alpha = concise_num('card_alpha', 25, 90, 48) / 100;
    $radius = concise_num('card_radius', 8, 32, 22);

    $bg_image = concise_bg_image_url();
    if ($bg_image !== '' && strpbrk($bg_image, "\"'\\<> \t\r\n") !== false) {
        $bg_image = '';
    }
    $bg_image_css = ($bg_image !== '') ? 'url("' . $bg_image . '")' : 'none';

    $css = ':root{'
        . '--fr-accent:' . $accent . ';'
        . '--fr-accent-2:' . $accent2 . ';'
        . '--fr-accent-weak:' . concise_mix_white($accent, 0.88) . ';'
        . '--fr-accent-line:' . concise_rgba($accent, 0.28) . ';'
        . '--fr-bg:' . $bg . ';'
        . '--fr-bg-image:' . $bg_image_css . ';'
        . '--fr-text:' . $text . ';'
        . '--fr-card:rgba(255,255,255,' . $alpha . ');'
        . '--fr-card-strong:rgba(255,255,255,' . min(0.86, $alpha + 0.14) . ');'
        . '--fr-radius:' . $radius . 'px;'
        . '--fr-radius-sm:' . max(10, $radius - 8) . 'px;'
        . '}';

    return '<style id="fr-theme-vars">' . $css . '</style>';
}

/**
 * 取页面标题分隔符；SEO 总开关关闭时回退默认值。
 *
 * @return string
 */
function concise_title_sep()
{
    if (concise_opt('seo_on') !== '1') {
        return ' - ';
    }

    $sep = concise_opt('seo_title_sep');

    return ($sep === '') ? ' - ' : $sep;
}

/**
 * 截断纯文本并在超出时追加省略号。
 *
 * @param string $text   纯文本
 * @param int    $length 最大字符数
 *
 * @return string
 */
function concise_truncate_text($text, $length = 150)
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }

    $length = max(10, (int) $length);
    $hasMb = function_exists('mb_strlen') && function_exists('mb_substr');
    $len = $hasMb ? mb_strlen($text, 'UTF-8') : strlen($text);

    if ($len > $length) {
        $text = $hasMb ? mb_substr($text, 0, $length, 'UTF-8') : substr($text, 0, $length);
        $text .= '…';
    }

    return $text;
}

/**
 * 把多个关键词来源拆分、去重并拼接为英文逗号分隔的字符串。
 *
 * @param array $parts 关键词来源
 *
 * @return string
 */
function concise_join_keywords($parts)
{
    $out = array();
    foreach ((array) $parts as $part) {
        $pieces = preg_split('/[,，、;；]+/u', (string) $part);
        if (!is_array($pieces)) {
            $pieces = array((string) $part);
        }
        foreach ($pieces as $piece) {
            $piece = trim(strip_tags($piece));
            if ($piece !== '' && !in_array($piece, $out, true)) {
                $out[] = $piece;
            }
        }
    }

    return implode(',', $out);
}

/**
 * 输出前台 <head> 中由主题管理的 SEO 标签：description、keywords、canonical 与 Open Graph。
 *
 * 总开关关闭时保持旧行为：仅首页输出网站副标题作为 description。
 *
 * @return string
 */
function concise_seo_head()
{
    global $zbp;

    if (!isset($zbp)) {
        return '';
    }

    $tags = array();
    if (isset($zbp->template) && is_object($zbp->template) && method_exists($zbp->template, 'GetTagsAll')) {
        $tags = $zbp->template->GetTagsAll();
    }

    $type = isset($tags['type']) ? (string) $tags['type'] : 'index';
    $page = isset($tags['page']) ? (int) $tags['page'] : 1;

    if (concise_opt('seo_on') !== '1') {
        if ('index' === $type) {
            return '<meta name="description" content="' . concise_esc($zbp->subname) . '">' . "\n";
        }

        return '';
    }

    $site_name = (string) $zbp->name;
    $site_desc = trim(concise_opt('seo_description'));
    if ($site_desc === '') {
        $site_desc = trim((string) $zbp->subname);
    }
    $site_kw = concise_opt('seo_keywords');
    $auto_desc = ('1' === concise_opt('seo_auto_desc'));
    $auto_kw = ('1' === concise_opt('seo_auto_keywords'));

    $article = isset($tags['article']) ? $tags['article'] : null;
    $category = isset($tags['category']) ? $tags['category'] : null;
    $tag = isset($tags['tag']) ? $tags['tag'] : null;
    $author = isset($tags['author']) ? $tags['author'] : null;
    $url = isset($tags['url']) ? (string) $tags['url'] : '';

    $desc = '';
    $kw = '';
    $canonical = '';
    $og_type = 'website';
    $og_image = '';

    $title_var = isset($tags['title']) ? trim(strip_tags((string) $tags['title'])) : '';
    $page_title = ($title_var !== '') ? $site_name . concise_title_sep() . $title_var : $site_name;

    $is_post = in_array($type, array('article', 'page'), true) && is_object($article);

    if ($is_post) {
        $og_type = ('article' === $type) ? 'article' : 'website';
        $canonical = (string) $article->Url;

        if ($auto_desc) {
            $text = concise_plain_text($article->Intro);
            if ($text === '') {
                $text = concise_plain_text($article->Content);
            }
            $desc = concise_truncate_text($text, 150);
        }

        if ($auto_kw && 'article' === $type) {
            $kw = concise_join_keywords(array($article->TagsName));
        }

        if (preg_match('/<img\b[^>]*\bsrc=(["\'])([^"\']+)\1/i', (string) $article->Content, $m)) {
            $og_image = $m[2];
        }
    } elseif ('category' === $type && is_object($category)) {
        if ($auto_desc && trim((string) $category->Intro) !== '') {
            $desc = concise_truncate_text(concise_plain_text($category->Intro), 150);
        }
        if ($auto_kw) {
            $kw = concise_join_keywords(array($category->Name, $site_kw));
        }
        $canonical = (string) $category->Url;
    } elseif ('tag' === $type && is_object($tag)) {
        if ($auto_kw) {
            $kw = concise_join_keywords(array($tag->Name, $site_kw));
        }
        $canonical = (string) $tag->Url;
    } elseif ('author' === $type && is_object($author)) {
        if ($auto_desc && trim((string) $author->Intro) !== '') {
            $desc = concise_truncate_text(concise_plain_text($author->Intro), 150);
        }
        if ($auto_kw) {
            $kw = concise_join_keywords(array($author->StaticName, $site_kw));
        }
        $canonical = (string) $author->Url;
    } elseif ('index' === $type) {
        // 首页：使用站点描述/关键词；分页时标题带页码，描述与关键词沿用站点设置。
        $canonical = ($url !== '') ? $url : (string) $zbp->host;
        if ($page > 1) {
            $page_title = $site_name . concise_title_sep() . (string) $zbp->title;
        }
    }

    if ($desc === '') {
        $desc = $site_desc;
    }
    if ($kw === '') {
        $kw = concise_join_keywords(array($site_kw));
    }

    if ($og_image === '' && function_exists('concise_logo_url')) {
        $og_image = concise_logo_url();
    }
    if ($og_image !== '' && !preg_match('#^(https?:)?//#i', $og_image)) {
        $og_image = rtrim((string) $zbp->host, '/') . '/' . ltrim($og_image, '/');
    }

    $html = '';
    if (in_array($type, array('article', 'page', 'index', 'category', 'tag', 'author', 'date'), true)) {
        if ($desc !== '') {
            $html .= '<meta name="description" content="' . concise_esc($desc) . '">' . "\n";
        }
        if ($kw !== '') {
            $html .= '<meta name="keywords" content="' . concise_esc($kw) . '">' . "\n";
        }
    }

    if ('1' === concise_opt('seo_canonical') && $canonical !== '') {
        $html .= '<link rel="canonical" href="' . concise_esc($canonical) . '">' . "\n";
    }

    if ('1' === concise_opt('seo_og') && 'search' !== $type && '404' !== $type) {
        $html .= '<meta property="og:type" content="' . concise_esc($og_type) . '">' . "\n";
        $html .= '<meta property="og:site_name" content="' . concise_esc($site_name) . '">' . "\n";
        $html .= '<meta property="og:title" content="' . concise_esc($page_title) . '">' . "\n";
        if ($desc !== '') {
            $html .= '<meta property="og:description" content="' . concise_esc($desc) . '">' . "\n";
        }
        if ($canonical !== '') {
            $html .= '<meta property="og:url" content="' . concise_esc($canonical) . '">' . "\n";
        }
        if ($og_image !== '') {
            $html .= '<meta property="og:image" content="' . concise_esc($og_image) . '">' . "\n";
        }
    }

    return $html;
}

/**
 * 转义输出，模板与后台共用。
 *
 * @param string $value 原始值
 *
 * @return string
 */
function concise_esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * 把文章摘要/正文转成纯文本，供列表摘要兜底使用。
 *
 * 图片优先的正文由 Z-Blog 自动生成的 Intro 往往只剩一个 <img>，
 * 这里去掉图片、图注、脚本和样式后再取文字，避免列表出现空摘要。
 *
 * @param string $html 原始 HTML
 *
 * @return string 纯文本
 */
function concise_plain_text($html)
{
    $html = (string) $html;
    $html = str_replace('<!--autointro-->', '', $html);
    $html = preg_replace('/<figure\b[^>]*>.*?<\/figure>/is', '', $html);
    $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $html);
    $html = preg_replace('/<img\b[^>]*>/i', '', $html);
    $html = preg_replace('/<\/?(p|div|br|li|h[1-6]|blockquote|tr|td|th|section|article)\b[^>]*>/i', ' ', $html);
    $html = strip_tags($html);
    $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $html = preg_replace('/[\s\x{00A0}]+/u', ' ', $html);

    return trim((string) $html);
}

/**
 * 生成列表摘要：优先用文章 Intro，图片优先或 Intro 为空时退回正文文字。
 *
 * @param object $article 文章对象
 * @param int    $length  摘要长度（字符）
 *
 * @return string 已转义的纯文本
 */
function concise_excerpt($article, $length = 120)
{
    $length = max(20, (int) $length);
    $text = isset($article->Intro) ? concise_plain_text($article->Intro) : '';

    if ($text === '' && isset($article->Content)) {
        $text = concise_plain_text($article->Content);
    }

    if ($text === '') {
        return '';
    }

    $hasMb = function_exists('mb_strlen') && function_exists('mb_substr');
    $textLength = $hasMb ? mb_strlen($text, 'UTF-8') : strlen($text);

    if ($textLength > $length) {
        $text = $hasMb ? mb_substr($text, 0, $length, 'UTF-8') : substr($text, 0, $length);
        $text .= '…';
    }

    return concise_esc($text);
}

/**
 * 取站点 Logo 的公开 URL；未设置时返回空字符串。
 *
 * @return string
 */
function concise_logo_url()
{
    global $zbp;

    $logo = trim((string) concise_opt('logo'));
    if ($logo === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $logo)) {
        return $logo;
    }

    if (!isset($zbp)) {
        return '';
    }

    return rtrim($zbp->host, '/') . '/' . ltrim($logo, '/');
}

/**
 * 把上传 Logo 的相对路径解析为本地绝对路径；非本地上传目录返回空。
 *
 * @param string|null $logo 相对路径，默认取主题配置
 *
 * @return string
 */
function concise_logo_path($logo = null)
{
    global $zbp;

    if ($logo === null) {
        $logo = concise_opt('logo');
    }

    $logo = ltrim(trim((string) $logo), '/');
    if ($logo === '' || strpos($logo, 'zb_users/upload/') !== 0 || !isset($zbp)) {
        return '';
    }

    return rtrim($zbp->path, '/\\') . '/' . $logo;
}

/**
 * 删除本地上传的 Logo 文件（外部 URL 或非 upload 目录不会删除）。
 *
 * @param string|null $logo 相对路径，默认取主题配置
 *
 * @return void
 */
function concise_logo_delete($logo = null)
{
    $path = concise_logo_path($logo);
    if ($path !== '' && is_file($path)) {
        @unlink($path);
    }
}

/**
 * 取作者名片自定义头像的公开 URL；未上传时返回空字符串。
 *
 * @return string
 */
function concise_author_avatar_url()
{
    global $zbp;

    $avatar = trim((string) concise_opt('author_avatar'));
    if ($avatar === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $avatar)) {
        return $avatar;
    }

    if (!isset($zbp)) {
        return '';
    }

    return rtrim($zbp->host, '/') . '/' . ltrim($avatar, '/');
}

/**
 * 把上传头像的相对路径解析为本地绝对路径；非本地上传目录返回空。
 *
 * @param string|null $avatar 相对路径，默认取主题配置
 *
 * @return string
 */
function concise_author_avatar_path($avatar = null)
{
    global $zbp;

    if ($avatar === null) {
        $avatar = concise_opt('author_avatar');
    }

    $avatar = ltrim(trim((string) $avatar), '/');
    if ($avatar === '' || strpos($avatar, 'zb_users/upload/') !== 0 || !isset($zbp)) {
        return '';
    }

    return rtrim($zbp->path, '/\\') . '/' . $avatar;
}

/**
 * 删除本地上传的作者头像文件（外部 URL 或非 upload 目录不会删除）。
 *
 * @param string|null $avatar 相对路径，默认取主题配置
 *
 * @return void
 */
function concise_author_avatar_delete($avatar = null)
{
    $path = concise_author_avatar_path($avatar);
    if ($path !== '' && is_file($path)) {
        @unlink($path);
    }
}

/**
 * 取自定义背景图片的公开 URL；未设置时返回空字符串。
 *
 * @return string
 */
function concise_bg_image_url()
{
    global $zbp;

    $bg = trim((string) concise_opt('bg_image'));
    if ($bg === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $bg)) {
        return $bg;
    }

    if (!isset($zbp)) {
        return '';
    }

    return rtrim($zbp->host, '/') . '/' . ltrim($bg, '/');
}

/**
 * 把上传背景图片的相对路径解析为本地绝对路径；非本地上传目录返回空。
 *
 * @param string|null $bg 相对路径，默认取主题配置
 *
 * @return string
 */
function concise_bg_image_path($bg = null)
{
    global $zbp;

    if ($bg === null) {
        $bg = concise_opt('bg_image');
    }

    $bg = ltrim(trim((string) $bg), '/');
    if ($bg === '' || strpos($bg, 'zb_users/upload/') !== 0 || !isset($zbp)) {
        return '';
    }

    return rtrim($zbp->path, '/\\') . '/' . $bg;
}

/**
 * 删除本地上传的背景图片文件（外部 URL 或非 upload 目录不会删除）。
 *
 * @param string|null $bg 相对路径，默认取主题配置
 *
 * @return void
 */
function concise_bg_image_delete($bg = null)
{
    $path = concise_bg_image_path($bg);
    if ($path !== '' && is_file($path)) {
        @unlink($path);
    }
}

/**
 * 取站点主人（ID 为 1 的管理员），失败时返回 null。
 *
 * @return Member|null
 */
function concise_author()
{
    global $zbp;

    if (!isset($zbp)) {
        return null;
    }

    $user = $zbp->GetMemberByID(1);
    if ($user && $user->ID > 0) {
        return $user;
    }

    return null;
}

/**
 * 取文本首字，用作无头像时的徽标。
 *
 * @param string $text 文本
 *
 * @return string
 */
function concise_initial($text)
{
    $text = trim((string) $text);
    if ($text === '') {
        return 'F';
    }

    $char = function_exists('mb_substr') ? mb_substr($text, 0, 1, 'UTF-8') : substr($text, 0, 1);

    return (strlen($char) === 1) ? strtoupper($char) : $char;
}

/**
 * 统计文章 / 评论 / 页面数量，用于作者名片。
 *
 * @return array 形如 array('article' => 0, 'comment' => 0, 'page' => 0)
 */
function concise_counts()
{
    global $zbp;

    $counts = array('article' => 0, 'comment' => 0, 'page' => 0);
    if (!isset($zbp)) {
        return $counts;
    }

    if (function_exists('CountNormalArticleNums')) {
        CountNormalArticleNums();
        $counts['article'] = (int) $zbp->cache->normal_article_nums;
    }

    $queries = array(
        'comment' => array($zbp->table['Comment'], array(array('=', 'comm_IsChecking', 0))),
        'page'    => array($zbp->table['Post'], array(array('=', 'log_Type', 1), array('=', 'log_Status', 0))),
    );

    foreach ($queries as $key => $conf) {
        $sql = $zbp->db->sql->Count($conf[0], array(array('COUNT', '*', 'num')), $conf[1]);
        $rows = $zbp->db->Query($sql);
        if (is_array($rows) && isset($rows[0]['num'])) {
            $counts[$key] = (int) $rows[0]['num'];
        }
    }

    return $counts;
}

/**
 * 渲染左侧作者名片。
 *
 * @return string
 */
function concise_author_card()
{
    global $zbp;

    if (concise_opt('author_show') !== '1') {
        return '';
    }

    $user = concise_author();
    $name = $user ? $user->StaticName : $zbp->name;
    $intro = ($user && trim($user->Intro) !== '') ? trim($user->Intro) : $zbp->option['ZC_BLOG_SUBNAME'];
    $avatar = concise_author_avatar_url();
    if ($avatar === '' && $user) {
        $avatar = htmlspecialchars_decode((string) $user->Avatar, ENT_QUOTES);
    }
    $counts = concise_counts();

    $lang = isset($zbp->lang['Concise']) ? $zbp->lang['Concise'] : array();
    $card_label = isset($lang['author_card']) ? $lang['author_card'] : '作者名片';

    $html = '';
    $html .= '<section class="fr-card fr-author" aria-label="' . concise_esc($card_label) . '">';
    $html .= '<div class="fr-author-avatar">';
    $html .= '<span class="fr-author-initial">' . concise_esc(concise_initial($name)) . '</span>';
    if ($avatar !== '') {
        $html .= '<img src="' . concise_esc($avatar) . '" alt="' . concise_esc($name) . '" loading="lazy" data-fr-hide-on-error="1">';
    }
    $html .= '</div>';

    $html .= '<h2 class="fr-author-name">' . concise_esc($name) . '</h2>';
    if ($intro !== '') {
        $html .= '<p class="fr-author-intro">' . concise_esc($intro) . '</p>';
    }

    $stat_labels = array(
        'article' => isset($lang['stat_articles']) ? $lang['stat_articles'] : '文章',
        'comment' => isset($lang['stat_comments']) ? $lang['stat_comments'] : '评论',
        'page'    => isset($lang['stat_pages']) ? $lang['stat_pages'] : '页面',
    );
    $stats = array(
        array($stat_labels['article'], $counts['article']),
        array($stat_labels['comment'], $counts['comment']),
        array($stat_labels['page'], $counts['page']),
    );
    $html .= '<ul class="fr-author-stats">';
    foreach ($stats as $item) {
        $html .= '<li><strong>' . concise_esc($item[1]) . '</strong><span>' . concise_esc($item[0]) . '</span></li>';
    }
    $html .= '</ul>';

    $nav = concise_nav_items();
    if ($nav !== '') {
        $nav_title = isset($lang['nav']) ? $lang['nav'] : '导航';
        $html .= '<nav class="fr-author-nav" aria-label="' . concise_esc($nav_title) . '">';
        $html .= '<ul class="fr-nav-list fr-nav-list-author">' . $nav . '</ul>';
        $html .= '</nav>';
    }

    $html .= '</section>';

    return $html;
}

/**
 * 取系统 navbar 模块的导航条目，嵌进作者名片底部。
 *
 * 去掉条目上的 id 属性，避免与页头导航（移动端）在同一个页面中产生重复 ID。
 *
 * @return string
 */
function concise_nav_items()
{
    global $zbp;

    $content = '';
    if (isset($zbp->modulesbyfilename['navbar'])) {
        $content = trim((string) $zbp->modulesbyfilename['navbar']->Content);
    }
    if ($content !== '') {
        $content = preg_replace('/\s+id=(["\'])[^"\']*\1/i', '', $content);

        // 移除模块中已有的友情链接条目，统一由主题在末尾追加，保证它永远是最后一个。
        $content = preg_replace('~<li\b[^>]*>(?:(?!</li>).)*(?:friends=1|/links(?=["\']?[?#\s>]))(?:(?!</li>).)*</li>~is', '', $content);

        // 删除页面后系统 navbar 模块可能残留空链接条目，过滤掉避免渲染出空白按钮。
        $content = preg_replace_callback(
            '#<li\b[^>]*>.*?</li>#is',
            function ($item) {
                if (!preg_match('#<a\b[^>]*>(.*?)</a>#is', $item[0], $anchor)) {
                    return $item[0];
                }
                $text = html_entity_decode(strip_tags($anchor[1]), ENT_QUOTES, 'UTF-8');
                $text = trim(str_replace("\xc2\xa0", ' ', $text));
                if ($text === '') {
                    return '';
                }

                return $item[0];
            },
            $content
        );
        $content = trim($content);
    }

    // 在导航末尾（留言本等已有条目之后）追加友情链接入口，保证它永远是最后一项。
    if (concise_friends_enabled()) {
        $content .= '<li class="navbar-item"><a href="' . concise_esc(concise_friends_url()) . '">' . concise_esc(concise_friends_label()) . '</a></li>';
    }

    return trim($content);
}

/**
 * 侧栏模块为空时的兜底内容：最新文章。
 *
 * @param int $limit 条数
 *
 * @return string
 */
function concise_latest_card($limit = 6)
{
    global $zbp;

    if (!isset($zbp)) {
        return '';
    }

    $articles = $zbp->GetArticleList(null, null, array('log_PostTime' => 'DESC'), (int) $limit, null, false);
    if (!is_array($articles) || count($articles) === 0) {
        return '';
    }

    $html = '<div class="fr-widget fr-widget-fallback">';
    $html .= '<div class="fr-widget-title">最新文章</div>';
    $html .= '<div class="fr-widget-body"><ul class="fr-widget-list">';
    foreach ($articles as $article) {
        $html .= '<li><a href="' . concise_esc($article->Url) . '">' . concise_esc($article->Title) . '</a></li>';
    }
    $html .= '</ul></div></div>';

    return $html;
}

/**
 * 渲染 GitHub 风格的侧栏「日历」模块：最近 53 周的文章发布热力图。
 *
 * 每列一周（周日起始），每行一天；格子颜色按当天文章数分级，
 * 有文章的格子可点击进入当天归档，悬浮显示日期与篇数。
 *
 * @return string
 */
function concise_calendar()
{
    global $zbp;

    if (!isset($zbp)) {
        return '';
    }

    $today = strtotime('today');
    $dow = (int) date('w', $today);
    $weekStart = strtotime('-' . $dow . ' days', $today);
    $start = strtotime('-52 weeks', $weekStart);
    $end = strtotime('+6 days', $weekStart);
    $weeks = 53;

    // 统计最近一年每天的文章数量。
    $counts = array();
    $sql = $zbp->db->sql->Select(
        $zbp->table['Post'],
        array('log_PostTime'),
        array(
            array('=', 'log_Type', '0'),
            array('=', 'log_Status', '0'),
            array('BETWEEN', 'log_PostTime', $start, $end + 86399),
        ),
        null,
        null
    );
    $rows = $zbp->db->Query($sql);
    if (is_array($rows)) {
        foreach ($rows as $row) {
            $ts = 0;
            if (isset($row['log_PostTime'])) {
                $ts = (int) $row['log_PostTime'];
            } elseif (isset($row[0])) {
                $ts = (int) $row[0];
            }
            if ($ts > 0) {
                $key = date('Y-m-d', $ts);
                $counts[$key] = isset($counts[$key]) ? $counts[$key] + 1 : 1;
            }
        }
    }

    // 日期归档链接规则（与系统日历模块一致，兼容伪静态）。
    $routes = $zbp->GetPostType(0, 'routes');
    $routeKey = 'post_' . $zbp->GetPostType(0, 'name') . '_list_date';
    if (isset($routes[$routeKey]) && !is_null($zbp->GetRoute($routes[$routeKey]))) {
        $urlRule = new UrlRule($zbp->GetRoute($routes[$routeKey]));
    } else {
        $urlRule = new UrlRule($zbp->GetPostType(0, 'list_date_urlrule'));
    }

    $total = 0;
    $monthLabels = array();
    $cells = '';

    for ($w = 0; $w < $weeks; $w++) {
        for ($d = 0; $d < 7; $d++) {
            $ts = strtotime('+' . ($w * 7 + $d) . ' days', $start);
            $date = date('Y-m-d', $ts);
            $isFuture = ($ts > $today);

            if ($isFuture) {
                $cells .= '<span class="fr-hm-cell is-future" aria-hidden="true"></span>';
                continue;
            }

            if ((int) date('j', $ts) === 1 && !isset($monthLabels[$w])) {
                $monthLabels[$w] = (int) date('n', $ts) . '月';
            }

            $count = isset($counts[$date]) ? (int) $counts[$date] : 0;
            $level = 0;
            if ($count > 0) {
                $total += $count;
                if ($count === 1) {
                    $level = 1;
                } elseif ($count <= 3) {
                    $level = 2;
                } elseif ($count <= 6) {
                    $level = 3;
                } else {
                    $level = 4;
                }
            }

            $label = $date . (($count > 0) ? '，发布 ' . $count . ' 篇文章' : '，没有发布文章');

            if ($count > 0) {
                $vdate = new ZbpDate($ts);
                $urlRule->RulesObject = $vdate;
                $urlRule->Rules['{%date%}'] = date($zbp->option['ZC_DATETIME_WITHDAY_RULE'], $ts);
                $urlRule->Rules['{%year%}'] = date('Y', $ts);
                $urlRule->Rules['{%month%}'] = date('n', $ts);
                $urlRule->Rules['{%day%}'] = date('j', $ts);
                $url = $urlRule->Make();
                $cells .= '<a class="fr-hm-cell is-l' . $level . '" href="' . concise_esc($url) . '" data-date="' . $date . '" data-count="' . $count . '" aria-label="' . concise_esc($label) . '"><span class="fr-sr-only">' . (int) $count . '</span></a>';
            } else {
                $cells .= '<span class="fr-hm-cell is-l0" data-date="' . $date . '" data-count="0" aria-hidden="true"></span>';
            }
        }
    }

    if (!empty($monthLabels)) {
        $keys = array_keys($monthLabels);
        if (min($keys) >= 3) {
            $monthLabels = array(0 => (int) date('n', $start) . '月') + $monthLabels;
        }
        ksort($monthLabels);
    } else {
        $monthLabels = array(0 => (int) date('n', $start) . '月');
    }

    $monthsHtml = '';
    foreach ($monthLabels as $col => $text) {
        $monthsHtml .= '<span class="fr-hm-month" style="left:' . ((int) $col * 14) . 'px">' . concise_esc($text) . '</span>';
    }

    $html = '';
    $html .= '<div class="fr-heatmap" data-fr-heatmap>';
    $html .= '<div class="fr-hm-head">';
    $html .= '<span class="fr-hm-summary">过去一年发布 <strong>' . (int) $total . '</strong> 篇文章</span>';
    $html .= '<span class="fr-hm-scrollhint" aria-hidden="true">滑动查看</span>';
    $html .= '</div>';
    $html .= '<div class="fr-hm-wrap">';
    $html .= '<div class="fr-hm-weekdays" aria-hidden="true">';
    $html .= '<span style="grid-row:2">一</span><span style="grid-row:4">三</span><span style="grid-row:6">五</span>';
    $html .= '</div>';
    $html .= '<div class="fr-hm-scroll" tabindex="0" role="region" aria-label="文章发布日历，可横向滚动查看">';
    $html .= '<div class="fr-hm-inner">';
    $html .= '<div class="fr-hm-months" aria-hidden="true">' . $monthsHtml . '</div>';
    $html .= '<div class="fr-hm-grid" role="group" aria-label="最近一年的文章发布情况">' . $cells . '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    $html .= '<div class="fr-hm-foot">';
    $html .= '<span class="fr-hm-foot-hint">点击有文章的格子查看当天归档</span>';
    $html .= '<span class="fr-hm-legend">少<span class="fr-hm-legend-cells" aria-hidden="true">';
    $html .= '<i class="fr-hm-cell is-l0"></i><i class="fr-hm-cell is-l1"></i><i class="fr-hm-cell is-l2"></i><i class="fr-hm-cell is-l3"></i><i class="fr-hm-cell is-l4"></i>';
    $html .= '</span>多</span>';
    $html .= '</div>';
    $html .= '<div class="fr-hm-tip" role="tooltip" hidden></div>';
    $html .= '</div>';

    return $html;
}

/**
 * 页脚备案信息。
 *
 * @return string
 */
function concise_beian()
{
    $beian = trim(concise_opt('beian'));
    if ($beian === '') {
        return '';
    }

    $url = trim(concise_opt('beian_url'));
    if ($url === '') {
        $url = 'https://beian.miit.gov.cn/';
    }

    return '<a class="fr-beian" href="' . concise_esc($url) . '" target="_blank" rel="nofollow noopener">'
        . concise_esc($beian) . '</a>';
}

/**
 * 页脚「Powered by」信息：显示 Z-BlogPHP、作者站点 knmo 与主题 GitHub 仓库。
 *
 * Z-BlogPHP 链接悬停时通过 title 显示完整名称与版本号。
 *
 * @return string
 */
function concise_powered_by()
{
    global $zbp;

    $product = isset($zbp->option['ZC_BLOG_PRODUCT']) && trim($zbp->option['ZC_BLOG_PRODUCT']) !== ''
        ? trim($zbp->option['ZC_BLOG_PRODUCT'])
        : 'Z-BlogPHP';
    $version = isset($zbp->option['ZC_BLOG_VERSION']) ? trim($zbp->option['ZC_BLOG_VERSION']) : '';
    $full_title = trim($product . ' ' . $version);

    $html = '<a href="https://www.zblogcn.com/" title="' . concise_esc($full_title) . '" target="_blank" rel="noopener noreferrer">' . concise_esc($product) . '</a>';
    $html .= '<span class="fr-footer-amp">&amp;</span>';
    $html .= '<a href="https://knmo.cn/" title="knmo.cn" target="_blank" rel="noopener noreferrer">knmo</a>';
    $html .= '<span class="fr-footer-amp">&amp;</span>';
    $html .= '<a href="https://github.com/zhyucn/zblog-concise-theme" title="GitHub：zblog-concise-theme" target="_blank" rel="noopener noreferrer">GitHub</a>';

    return $html;
}

/**
 * 「朋友」页面名称。
 *
 * @return string
 */
function concise_friends_label()
{
    global $zbp;

    $custom = trim((string) concise_opt('friends_label'));
    if ($custom !== '') {
        return $custom;
    }
    if (isset($zbp->lang['Concise']['friends']) && $zbp->lang['Concise']['friends'] !== '') {
        return $zbp->lang['Concise']['friends'];
    }

    return '朋友';
}

function concise_friends_enabled()
{
    return '1' === concise_opt('friends_enabled');
}

/**
 * 是否开启友情链接自动审核。
 *
 * @return bool
 */
function concise_friends_auto_approve()
{
    return '1' === concise_opt('friends_auto_approve');
}

/**
 * 是否开启每周友情链接自动检测。
 *
 * @return bool
 */
function concise_friends_check_enabled()
{
    return '1' === concise_opt('friends_check_enabled');
}

/**
 * 「朋友」页面顶部介绍文字，后台可自定义，留空使用默认文案。
 *
 * @return string
 */
function concise_friends_intro()
{
    global $zbp;

    $custom = trim((string) concise_opt('friends_intro'));
    if ($custom !== '') {
        return $custom;
    }
    if (isset($zbp->lang['Concise']['friends_intro'])) {
        return (string) $zbp->lang['Concise']['friends_intro'];
    }

    return '这里收录了我的朋友们，欢迎申请交换友情链接。';
}

/**
 * 「朋友」页面申请区说明文字，后台可自定义，留空使用默认文案。
 *
 * @return string
 */
function concise_friends_apply_desc()
{
    global $zbp;

    $custom = trim((string) concise_opt('friends_apply_desc'));
    if ($custom !== '') {
        return $custom;
    }
    if (isset($zbp->lang['Concise']['friends_apply_desc'])) {
        return (string) $zbp->lang['Concise']['friends_apply_desc'];
    }

    return '填写你的网站信息提交申请，站长审核通过后会显示在这里。';
}

/**
 * 「朋友」页面地址。
 *
 * @return string
 */
function concise_friends_url()
{
    global $zbp;

    $host = isset($zbp->host) ? (string) $zbp->host : '/';

    return rtrim($host, '/') . '/links';
}

/**
 * 清理友情链接文本字段。
 *
 * @param mixed $value 原始值
 * @param int   $max   最大长度
 *
 * @return string
 */
function concise_friends_text($value, $max)
{
    $value = trim(strip_tags((string) $value));
    $value = preg_replace('/\s+/', ' ', $value);
    if ($value === null) {
        $value = '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max, 'UTF-8');
    }

    return substr($value, 0, $max);
}

/**
 * 校验并补全友情链接地址，只允许 http / https。
 *
 * @param mixed $url 原始地址
 *
 * @return string 合法地址，非法时返回空字符串
 */
function concise_friends_clean_url($url)
{
    $url = trim(strip_tags((string) $url));
    if ($url === '' || strlen($url) > 500) {
        return '';
    }
    if (preg_match('/[\x00-\x20\x7f<>"\'\\\\]/', $url)) {
        return '';
    }
    if (strpos($url, '//') === 0) {
        $url = 'https:' . $url;
    } elseif (!preg_match('#^[a-zA-Z][a-zA-Z0-9+.\-]*:#', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    if (!preg_match('#^https?://#i', $url)) {
        return '';
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['host'])) {
        return '';
    }
    if (isset($parts['user']) || isset($parts['pass'])) {
        return '';
    }
    $scheme = isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : '';
    if ($scheme !== 'http' && $scheme !== 'https') {
        return '';
    }
    if (isset($parts['port'])) {
        $port = (int) $parts['port'];
        if ($port < 1 || $port > 65535) {
            return '';
        }
    }
    $host = strtolower(trim((string) $parts['host'], '[]'));
    $host = rtrim($host, '.');
    if ($host === '') {
        return '';
    }
    $is_ip4 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    $is_ip6 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
    if ($is_ip4 || $is_ip6) {
        if (function_exists('concise_friends_ip_is_public') && !concise_friends_ip_is_public($host)) {
            return '';
        }
    } else {
        if (strlen($host) > 253 || strpos($host, '.') === false) {
            return '';
        }
        $labels = explode('.', $host);
        if (count($labels) < 2) {
            return '';
        }
        foreach ($labels as $label) {
            if ($label === '' || strlen($label) > 63 || !preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $label)) {
                return '';
            }
        }
        $tld = end($labels);
        if (!preg_match('/^[a-z0-9-]{2,63}$/', $tld) || !preg_match('/[a-z]/', $tld)) {
            return '';
        }
        foreach (array('local', 'localhost', 'internal', 'test', 'invalid', 'example') as $reserved_tld) {
            if ($tld === $reserved_tld) {
                // 保留域名仅允许 example.com 这类标准示例域名，拒绝 .local 等本地域名。
                if ($tld !== 'example' || !in_array($host, array('example.com', 'example.org', 'example.net'), true)) {
                    return '';
                }
            }
        }
    }

    return $url;
}

/**
 * 读取全部友情链接（待审核 + 已通过）。
 *
 * @return array
 */
function concise_friends_load()
{
    $raw = (string) concise_opt('friends_data');
    $items = json_decode($raw, true);
    if (!is_array($items)) {
        return array();
    }

    $list = array();
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $name = concise_friends_text(isset($item['name']) ? $item['name'] : '', 60);
        $url = concise_friends_clean_url(isset($item['url']) ? $item['url'] : '');
        if ($name === '' || $url === '') {
            continue;
        }
        $id = isset($item['id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $item['id']) : '';
        if ($id === '') {
            $id = 'f-' . substr(md5($url . $name), 0, 12);
        }
        $list[] = array(
            'id'     => $id,
            'name'   => $name,
            'url'    => $url,
            'desc'   => concise_friends_text(isset($item['desc']) ? $item['desc'] : '', 200),
            'avatar' => concise_friends_clean_url(isset($item['avatar']) ? $item['avatar'] : ''),
            'backlink' => concise_friends_clean_url(isset($item['backlink']) ? $item['backlink'] : ''),
            'status' => (isset($item['status']) && 'approved' === $item['status']) ? 'approved' : 'pending',
            'time'   => isset($item['time']) ? (int) $item['time'] : 0,
            'check_status' => (isset($item['check_status']) && in_array($item['check_status'], array('ok', 'missing', 'error'), true)) ? $item['check_status'] : '',
            'check_time' => isset($item['check_time']) ? (int) $item['check_time'] : 0,
            'check_url' => concise_friends_clean_url(isset($item['check_url']) ? $item['check_url'] : ''),
            'check_message' => concise_friends_text(isset($item['check_message']) ? $item['check_message'] : '', 200),
        );
    }

    return $list;
}

/**
 * 保存友情链接列表到主题配置。
 *
 * @param array $items 列表
 */
function concise_friends_save($items)
{
    global $zbp;

    $cfg = $zbp->Config('Concise');
    $cfg->friends_data = json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $cfg->Save();
    if (isset($zbp)) {
        $zbp->SaveCache();
    }
}

/**
 * 校验新提交的友情链接。
 *
 * @param array  $input 字段：name / url / desc / avatar / backlink
 * @param string $error 错误信息
 *
 * @return array|false
 */
function concise_friends_validate($input, &$error)
{
    $error = '';

    $name = concise_friends_text(isset($input['name']) ? $input['name'] : '', 60);
    $desc = concise_friends_text(isset($input['desc']) ? $input['desc'] : '', 200);
    $url_raw = isset($input['url']) ? trim(strip_tags((string) $input['url'])) : '';
    $avatar_raw = isset($input['avatar']) ? trim(strip_tags((string) $input['avatar'])) : '';
    $backlink_raw = isset($input['backlink']) ? trim(strip_tags((string) $input['backlink'])) : '';

    if ($name === '') {
        $error = '请填写网站名称。';

        return false;
    }
    if ($url_raw === '') {
        $error = '请填写网站地址。';

        return false;
    }

    $url = concise_friends_clean_url($url_raw);
    if ($url === '') {
        $error = '网站地址格式不正确，请填写有效网址（如 https://example.com）。';

        return false;
    }

    $avatar = '';
    if ($avatar_raw !== '') {
        $avatar = concise_friends_clean_url($avatar_raw);
        if ($avatar === '') {
            $error = '头像地址格式不正确，请填写有效图片网址（如 https://example.com/avatar.png）。';

            return false;
        }
    }

    $backlink = '';
    if ($backlink_raw !== '') {
        $backlink = concise_friends_clean_url($backlink_raw);
        if ($backlink === '') {
            $error = '友链页面地址格式不正确，请填写有效网址（如 https://example.com/links）。';

            return false;
        }
    }

    return array(
        'name'     => $name,
        'url'      => $url,
        'desc'     => $desc,
        'avatar'   => $avatar,
        'backlink' => $backlink,
    );
}

/**
 * 判断某个网址是否已提交或已收录。
 *
 * @param string     $url   网址
 * @param array|null $items 现有列表
 *
 * @return bool
 */
function concise_friends_exists($url, $items = null)
{
    if ($items === null) {
        $items = concise_friends_load();
    }
    $target = strtolower(rtrim($url, '/'));
    foreach ($items as $item) {
        if (strtolower(rtrim($item['url'], '/')) === $target) {
            return true;
        }
    }

    return false;
}

/**
 * 新增一条友情链接。
 *
 * @param array  $fields 已校验字段
 * @param string $status pending / approved
 *
 * @return string 新条目 ID
 */
function concise_friends_add($fields, $status = 'pending')
{
    $items = concise_friends_load();
    $id = 'f' . date('YmdHis') . '-' . bin2hex(random_bytes(4));
    $items[] = array(
        'id'     => $id,
        'name'   => $fields['name'],
        'url'    => $fields['url'],
        'desc'   => isset($fields['desc']) ? $fields['desc'] : '',
        'avatar' => isset($fields['avatar']) ? $fields['avatar'] : '',
        'backlink' => isset($fields['backlink']) ? $fields['backlink'] : '',
        'status' => ('approved' === $status) ? 'approved' : 'pending',
        'time'   => time(),
        'check_status' => '',
        'check_time' => 0,
        'check_url' => '',
        'check_message' => '',
    );
    concise_friends_save($items);

    return $id;
}

/**
 * 更新友情链接审核状态。
 *
 * @param string $id     ID
 * @param string $status pending / approved
 *
 * @return bool
 */
function concise_friends_set_status($id, $status)
{
    $items = concise_friends_load();
    $changed = false;
    foreach ($items as $key => $item) {
        if ($item['id'] === $id) {
            $items[$key]['status'] = ('approved' === $status) ? 'approved' : 'pending';
            $changed = true;
            break;
        }
    }
    if ($changed) {
        concise_friends_save($items);
    }

    return $changed;
}

/**
 * 删除一条友情链接。
 *
 * @param string $id ID
 *
 * @return bool
 */
function concise_friends_delete($id)
{
    $items = concise_friends_load();
    $out = array();
    $changed = false;
    foreach ($items as $item) {
        if ($item['id'] === $id) {
            $changed = true;
            continue;
        }
        $out[] = $item;
    }
    if ($changed) {
        concise_friends_save($out);
    }

    return $changed;
}

/**
 * 获取本站可用于友链自动验证的主机名（含 www 变体）。
 *
 * @return array
 */
function concise_friends_site_hosts()
{
    global $zbp;

    $host = parse_url((string) $zbp->host, PHP_URL_HOST);
    if (!$host && isset($_SERVER['HTTP_HOST'])) {
        $host = (string) $_SERVER['HTTP_HOST'];
    }
    $host = strtolower(trim($host));
    if ($host === '') {
        return array();
    }
    $hosts = array($host);
    if (!filter_var($host, FILTER_VALIDATE_IP)) {
        if (strpos($host, 'www.') === 0) {
            $hosts[] = substr($host, 4);
        } else {
            $hosts[] = 'www.' . $host;
        }
    }

    return array_values(array_unique($hosts));
}

/**
 * 判断页面 HTML 中是否出现本站链接主机名。
 *
 * @param string     $html  页面 HTML
 * @param array|null $hosts 主机名列表，默认本站
 *
 * @return bool
 */
function concise_friends_html_has_backlink($html, $hosts = null)
{
    $html = (string) $html;
    if ($html === '') {
        return false;
    }
    if ($hosts === null) {
        $hosts = concise_friends_site_hosts();
    }
    foreach ($hosts as $host) {
        $host = strtolower(trim((string) $host));
        if ($host !== '' && stripos($html, $host) !== false) {
            return true;
        }
    }

    return false;
}

/**
 * 判断 IP 是否为公网地址。
 *
 * @param string $ip IP
 *
 * @return bool
 */
function concise_friends_ip_is_public($ip)
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * 判断目标 URL 是否指向公网主机，避免抓取内网地址。
 *
 * @param string $url URL
 *
 * @return bool
 */
function concise_friends_url_is_public($url)
{
    $host = parse_url((string) $url, PHP_URL_HOST);
    if (!$host) {
        return false;
    }
    $host = strtolower(trim($host, '[]'));
    if ($host === '' || 'localhost' === $host || substr($host, -10) === '.localhost') {
        return false;
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return concise_friends_ip_is_public($host);
    }
    $ips = @gethostbynamel($host);
    if (!is_array($ips) || count($ips) === 0) {
        $ips = array();
        if (function_exists('dns_get_record')) {
            $flags = (defined('DNS_A') ? DNS_A : 1) | (defined('DNS_AAAA') ? DNS_AAAA : 32);
            $records = @dns_get_record($host, $flags);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (!empty($record['ip'])) {
                        $ips[] = $record['ip'];
                    }
                    if (!empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }
    }
    if (!is_array($ips) || count($ips) === 0) {
        return false;
    }
    foreach ($ips as $ip) {
        if (!concise_friends_ip_is_public($ip)) {
            return false;
        }
    }

    return true;
}

/**
 * 解析重定向地址。
 *
 * @param string $base     当前地址
 * @param string $location Location 头
 *
 * @return string
 */
function concise_friends_resolve_url($base, $location)
{
    $location = trim((string) $location);
    if ($location === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $location)) {
        return $location;
    }
    $parts = parse_url($base);
    if (!$parts || empty($parts['host'])) {
        return '';
    }
    $scheme = isset($parts['scheme']) ? $parts['scheme'] : 'https';
    $host = $parts['host'];
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    if (strpos($location, '//') === 0) {
        return $scheme . ':' . $location;
    }
    if (strpos($location, '/') === 0) {
        return $scheme . '://' . $host . $port . $location;
    }
    $path = isset($parts['path']) ? $parts['path'] : '/';
    $dir = preg_replace('#/[^/]*$#', '/', $path);

    return $scheme . '://' . $host . $port . $dir . $location;
}

/**
 * 查找可用的 CA 证书文件，供 HTTPS 抓取验证使用。
 *
 * @return string
 */
function concise_friends_ca_file()
{
    $candidates = array();
    foreach (array('curl.cainfo', 'openssl.cafile') as $key) {
        $value = ini_get($key);
        if ($value) {
            $candidates[] = $value;
        }
    }
    if (function_exists('openssl_get_cert_locations')) {
        $locations = @openssl_get_cert_locations();
        if (is_array($locations)) {
            foreach (array('ini_cafile', 'default_cert_file', 'default_cert_file_env') as $key) {
                if (!empty($locations[$key])) {
                    $candidates[] = $locations[$key];
                }
            }
        }
    }
    $candidates[] = dirname(PHP_BINARY) . '/extras/ssl/cacert.pem';
    $candidates[] = '/etc/ssl/certs/ca-certificates.crt';
    $candidates[] = '/etc/pki/tls/certs/ca-bundle.crt';
    $candidates[] = '/etc/pki/ca-trust/extracted/pem/tls-ca-bundle.pem';
    $candidates[] = '/etc/ssl/cert.pem';
    $candidates[] = '/usr/local/ssl/cert.pem';
    $candidates[] = '/usr/local/share/certs/ca-root-nss.crt';
    $candidates[] = 'C:/Program Files/Git/mingw64/ssl/certs/ca-bundle.crt';
    $candidates[] = 'C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt';
    $candidates[] = 'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt';
    $local = getenv('LOCALAPPDATA');
    if ($local) {
        $candidates[] = $local . '/Programs/MinGit/ucrt64/etc/ssl/certs/ca-bundle.crt';
        $candidates[] = $local . '/Programs/MinGit/mingw64/etc/ssl/certs/ca-bundle.crt';
        $candidates[] = $local . '/Programs/MinGit/usr/ssl/certs/ca-bundle.crt';
    }
    foreach ($candidates as $file) {
        if ($file && @is_file($file) && @is_readable($file)) {
            return $file;
        }
    }

    return '';
}

/**
 * 抓取公网页面内容并返回详细结果，最多跟随 3 次重定向。
 *
 * @param string $url URL
 *
 * @return array
 */
function concise_friends_fetch_url_detail($url)
{
    $result = array('ok' => false, 'body' => '', 'error' => '', 'code' => 0, 'url' => '');
    $url = concise_friends_clean_url($url);
    if ($url === '') {
        $result['error'] = '网址格式不正确';

        return $result;
    }
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';
    for ($hop = 0; $hop <= 3; $hop++) {
        if (!concise_friends_url_is_public($url)) {
            $result['error'] = ($hop === 0) ? '目标地址不是公网地址或域名解析失败' : '重定向后地址不是公网地址';

            return $result;
        }
        $result['url'] = $url;
        if (function_exists('curl_init')) {
            $ca_file = concise_friends_ca_file();
            $body = false;
            $code = 0;
            $errno = 0;
            $errmsg = '';
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $verify = ($attempt === 0);
                $location = '';
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                curl_setopt($ch, CURLOPT_USERAGENT, $ua);
                curl_setopt($ch, CURLOPT_ENCODING, '');
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verify);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verify ? 2 : 0);
                if ($verify && $ca_file !== '') {
                    curl_setopt($ch, CURLOPT_CAINFO, $ca_file);
                }
                if (defined('CURLOPT_PROTOCOLS')) {
                    curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
                    curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
                }
                curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $header) use (&$location) {
                    if (stripos($header, 'Location:') === 0) {
                        $location = trim(substr($header, 9));
                    }

                    return strlen($header);
                });
                $body = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                $errno = curl_errno($ch);
                $errmsg = curl_error($ch);
                curl_close($ch);
                if ($body === false && $attempt === 0 && in_array($errno, array(60, 77), true) && stripos($url, 'https://') === 0) {
                    continue;
                }
                break;
            }
            $result['code'] = $code;
            if ($body === false) {
                $result['error'] = 'cURL 抓取失败' . ($errno ? '（' . $errno . '）' : '') . ($errmsg ? '：' . $errmsg : '');

                return $result;
            }
            if (in_array($code, array(301, 302, 303, 307, 308), true) && $location !== '') {
                $url = concise_friends_resolve_url($url, $location);
                if ($url === '') {
                    $result['error'] = '重定向地址无法解析';

                    return $result;
                }
                continue;
            }
            if ($code < 200 || $code >= 300) {
                $result['error'] = '目标页面返回 HTTP ' . $code;

                return $result;
            }
            if (strlen($body) > 1048576) {
                $body = substr($body, 0, 1048576);
            }
            $result['ok'] = true;
            $result['body'] = (string) $body;

            return $result;
        }
        if (!ini_get('allow_url_fopen')) {
            $result['error'] = '服务器未启用 cURL，且 allow_url_fopen 已关闭';

            return $result;
        }
        $http_options = array(
            'timeout'         => 15,
            'follow_location' => 0,
            'ignore_errors'   => true,
            'user_agent'      => $ua,
            'header'          => "Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8\r\nAccept-Language: zh-CN,zh;q=0.9\r\nConnection: close\r\n",
        );
        $ctx_options = array('http' => $http_options);
        $ca_file = concise_friends_ca_file();
        if ($ca_file !== '') {
            $ctx_options['ssl'] = array(
                'cafile'            => $ca_file,
                'verify_peer'       => true,
                'verify_peer_name'  => true,
            );
        }
        $body = false;
        $headers = array();
        $last_message = '';
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $opts = $ctx_options;
            if ($attempt === 1) {
                $opts['ssl'] = array(
                    'verify_peer'      => false,
                    'verify_peer_name' => false,
                );
            }
            $ctx = stream_context_create($opts);
            if (function_exists('error_clear_last')) {
                error_clear_last();
            }
            $http_response_header = array();
            $body = @file_get_contents($url, false, $ctx);
            $headers = (isset($http_response_header) && is_array($http_response_header)) ? $http_response_header : array();
            if ($body === false) {
                $last = error_get_last();
                $last_message = !empty($last['message']) ? $last['message'] : '';
                if ($attempt === 0 && stripos($url, 'https://') === 0 && preg_match('/certificate|SSL/i', $last_message)) {
                    continue;
                }
            }
            break;
        }
        $code = 0;
        $location = '';
        foreach ($headers as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $header, $m)) {
                $code = (int) $m[1];
            }
            if (stripos($header, 'Location:') === 0) {
                $location = trim(substr($header, 9));
            }
        }
        $result['code'] = $code;
        if ($body === false) {
            $result['error'] = '页面抓取失败' . ($last_message !== '' ? '：' . $last_message : '');

            return $result;
        }
        if (in_array($code, array(301, 302, 303, 307, 308), true) && $location !== '') {
            $url = concise_friends_resolve_url($url, $location);
            if ($url === '') {
                $result['error'] = '重定向地址无法解析';

                return $result;
            }
            continue;
        }
        if ($code < 200 || $code >= 300) {
            $result['error'] = '目标页面返回 HTTP ' . ($code ?: '未知状态');

            return $result;
        }
        if (strlen($body) > 1048576) {
            $body = substr($body, 0, 1048576);
        }
        $result['ok'] = true;
        $result['body'] = (string) $body;

        return $result;
    }
    $result['error'] = '重定向次数超过 3 次';

    return $result;
}

/**
 * 抓取公网页面内容，最多跟随 3 次重定向。
 *
 * @param string $url URL
 *
 * @return string 失败返回空字符串
 */
function concise_friends_fetch_url($url)
{
    $res = concise_friends_fetch_url_detail($url);

    return $res['ok'] ? $res['body'] : '';
}

function concise_friends_verify_backlink($backlink_url)
{
    $url = concise_friends_clean_url($backlink_url);
    if ($url === '') {
        return false;
    }
    $html = concise_friends_fetch_url($url);
    if ($html === '') {
        return false;
    }

    return concise_friends_html_has_backlink($html);
}

/**
 * 获取某条友链用于检测的页面地址：优先用友链页面，没有则用网站首页。
 *
 * @param array $item 友链条目
 *
 * @return string
 */
function concise_friends_check_target($item)
{
    if (!empty($item['backlink'])) {
        return (string) $item['backlink'];
    }

    return isset($item['url']) ? (string) $item['url'] : '';
}

/**
 * 检测一条已收录友链是否仍然保留本站链接。
 *
 * @param string $id 友链 ID
 *
 * @return array
 */
function concise_friends_check_item($id)
{
    $id = (string) $id;
    $result = array(
        'ok'         => false,
        'id'         => $id,
        'status'     => 'error',
        'checked_at' => 0,
        'time_text'  => '',
        'url'        => '',
        'message'    => '没有找到这个友情链接。',
    );
    $items = concise_friends_load();
    foreach ($items as $key => $item) {
        if ($item['id'] !== $id) {
            continue;
        }
        if ('approved' !== $item['status']) {
            $result['message'] = '只能检测已收录的友情链接。';

            return $result;
        }
        $target = concise_friends_check_target($item);
        $status = 'error';
        $check_message = '';
        if ($target === '') {
            $check_message = '未填写检测地址';
        } else {
            $detail = concise_friends_fetch_url_detail($target);
            if (!$detail['ok']) {
                $check_message = $detail['error'];
            } elseif (concise_friends_html_has_backlink($detail['body'])) {
                $status = 'ok';
            } else {
                $status = 'missing';
                $check_message = '页面可访问，但未检测到本站域名';
            }
        }
        $now = time();
        $items[$key]['check_status'] = $status;
        $items[$key]['check_time'] = $now;
        $items[$key]['check_url'] = $target;
        $items[$key]['check_message'] = $check_message;
        concise_friends_save($items);

        return array(
            'ok'            => true,
            'id'            => $id,
            'status'        => $status,
            'checked_at'    => $now,
            'time_text'     => date('Y-m-d H:i', $now),
            'url'           => $target,
            'check_message' => $check_message,
            'message'       => '',
        );
    }

    return $result;
}

/**
 * 跳转回「朋友」页面。
 *
 * @param string $query 追加查询串
 */
function concise_friends_redirect($query)
{
    $target = concise_friends_url();
    if ($query !== '') {
        $sep = (strpos($target, '?') === false) ? '?' : '&';
        $target .= $sep . ltrim($query, '&?');
    }
    header('Location: ' . $target);
    exit;
}

/**
 * 输出已通过审核的友情链接列表。
 *
 * @return string
 */
function concise_friends_list_html()
{
    $approved = array();
    foreach (concise_friends_load() as $item) {
        if ('approved' === $item['status']) {
            $approved[] = $item;
        }
    }
    if (count($approved) === 0) {
        return '<p class="fr-friends-empty">还没有收录朋友，欢迎提交申请。</p>';
    }

    $html = '<ul class="fr-friends-grid">';
    foreach ($approved as $item) {
        $url = concise_esc($item['url']);
        $name = concise_esc($item['name']);
        $html .= '<li class="fr-friend">';
        $html .= '<a class="fr-friend-link" href="' . $url . '" target="_blank" rel="noopener nofollow">';
        $html .= '<span class="fr-friend-avatar">';
        $html .= '<span class="fr-friend-initial" aria-hidden="true">' . concise_esc(concise_initial($item['name'])) . '</span>';
        if ($item['avatar'] !== '') {
            $html .= '<img src="' . concise_esc($item['avatar']) . '" alt="" loading="lazy" data-fr-hide-on-error="1">';
        }
        $html .= '</span>';
        $html .= '<span class="fr-friend-info">';
        $html .= '<strong class="fr-friend-name">' . $name . '</strong>';
        if ($item['desc'] !== '') {
            $html .= '<span class="fr-friend-desc">' . concise_esc($item['desc']) . '</span>';
        }
        $html .= '</span>';
        $html .= '</a>';
        $html .= '</li>';
    }
    $html .= '</ul>';

    return $html;
}

/**
 * 输出友情链接申请表单。
 *
 * @return string
 */
function concise_friends_form_html()
{
    global $zbp;

    $state = (isset($GLOBALS['concise_friends_page']) && is_array($GLOBALS['concise_friends_page']))
        ? $GLOBALS['concise_friends_page']
        : array();
    $notice = isset($state['notice']) ? (string) $state['notice'] : '';
    $notice_type = isset($state['notice_type']) ? (string) $state['notice_type'] : '';
    $form = isset($state['form']) && is_array($state['form'])
        ? $state['form']
        : array('name' => '', 'url' => '', 'desc' => '', 'avatar' => '', 'backlink' => '');
    if (!isset($form['backlink'])) {
        $form['backlink'] = '';
    }

    $html = '';
    if ($notice !== '') {
        $class = ('ok' === $notice_type) ? 'fr-notice fr-notice-ok' : 'fr-notice fr-notice-error';
        $role = ('ok' === $notice_type) ? 'status' : 'alert';
        $html .= '<p class="' . $class . '" role="' . $role . '">' . concise_esc($notice) . '</p>';
    }

    $html .= '<form class="fr-friends-form" method="post" action="' . concise_esc(concise_friends_url()) . '#apply">';
    $html .= '<input type="hidden" name="csrfToken" value="' . concise_esc($zbp->GetCSRFToken('friends')) . '">';
    $html .= '<input type="hidden" name="friends_action" value="apply">';
    $html .= '<div class="fr-hp" aria-hidden="true"><label for="frFriendWebsite">请勿填写</label><input type="text" id="frFriendWebsite" name="website" value="" tabindex="-1" autocomplete="off"></div>';

    $html .= '<div class="fr-form-row"><label for="frFriendName">网站名称<span class="fr-req">*</span></label>';
    $html .= '<input class="fr-input" type="text" id="frFriendName" name="friend_name" value="' . concise_esc($form['name']) . '" maxlength="60" placeholder="例如：knmo 的博客" required></div>';

    $html .= '<div class="fr-form-row"><label for="frFriendUrl">网站地址<span class="fr-req">*</span></label>';
    $html .= '<input class="fr-input" type="text" id="frFriendUrl" name="friend_url" value="' . concise_esc($form['url']) . '" maxlength="300" inputmode="url" placeholder="https://example.com" required></div>';

    $html .= '<div class="fr-form-row"><label for="frFriendDesc">网站介绍</label>';
    $html .= '<textarea class="fr-input fr-friends-desc" id="frFriendDesc" name="friend_desc" maxlength="200" rows="3" placeholder="用一两句话介绍你的网站">' . concise_esc($form['desc']) . '</textarea></div>';

    $html .= '<div class="fr-form-row"><label for="frFriendAvatar">头像地址</label>';
    $html .= '<input class="fr-input" type="text" id="frFriendAvatar" name="friend_avatar" value="' . concise_esc($form['avatar']) . '" maxlength="500" inputmode="url" placeholder="https://example.com/avatar.png（选填）"></div>';

    $html .= '<div class="fr-form-row"><label for="frFriendBacklink">已添加本站链接的页面</label>';
    $html .= '<input class="fr-input" type="text" id="frFriendBacklink" name="friend_backlink" value="' . concise_esc($form['backlink']) . '" maxlength="300" inputmode="url" placeholder="https://example.com/links（选填）">';
    $html .= '<p class="fr-form-hint">填写你网站上展示本站友链的页面地址，开启自动审核时会自动抓取验证，验证通过即直接显示。</p></div>';

    $html .= '<div class="fr-form-actions"><button type="submit" class="fr-btn fr-btn-primary">提交申请</button>';
    $note = concise_friends_auto_approve()
        ? '已开启自动审核：验证通过后自动显示；未通过验证则等待站长人工审核。'
        : '提交后需站长审核通过，才会显示在列表中。';
    $html .= '<p class="fr-form-note">' . concise_esc($note) . '</p></div>';
    $html .= '</form>';

    return $html;
}


/**
 * 友情链接申请频率限制的存储文件路径。
 *
 * @return string
 */
function concise_friends_rate_file()
{
    if (defined('ZBP_PATH')) {
        $dir = rtrim(ZBP_PATH, '/\\') . '/zb_users/cache/';
    } else {
        $dir = dirname(__FILE__) . '/../../../zb_users/cache/';
    }

    return $dir . 'concise_friends_apply_rate.json';
}

/**
 * 查询当前访客距离下次可提交申请还需等待的秒数。
 *
 * @return int 0 表示可以提交
 */
function concise_friends_rate_wait()
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '';
    if ($ip === '') {
        return 0;
    }
    $fp = @fopen(concise_friends_rate_file(), 'c+');
    if (!$fp) {
        return 0;
    }
    if (!@flock($fp, LOCK_EX)) {
        fclose($fp);

        return 0;
    }
    $raw = stream_get_contents($fp);
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        $data = array();
    }
    $now = time();
    $wait = 0;
    if (isset($data[$ip]) && is_numeric($data[$ip])) {
        $diff = $now - (int) $data[$ip];
        if ($diff >= 0 && $diff < 60) {
            $wait = 60 - $diff;
        }
    }
    flock($fp, LOCK_UN);
    fclose($fp);

    return $wait;
}

/**
 * 记录当前访客本次成功提交申请的时间。
 */
function concise_friends_rate_mark()
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '';
    if ($ip === '') {
        return;
    }
    $fp = @fopen(concise_friends_rate_file(), 'c+');
    if (!$fp) {
        return;
    }
    if (!@flock($fp, LOCK_EX)) {
        fclose($fp);

        return;
    }
    $raw = stream_get_contents($fp);
    $data = json_decode((string) $raw, true);
    if (!is_array($data)) {
        $data = array();
    }
    $now = time();
    $clean = array();
    foreach ($data as $key => $time) {
        if (is_numeric($time) && ($now - (int) $time) >= 0 && ($now - (int) $time) < 3600) {
            $clean[$key] = (int) $time;
        }
    }
    $clean[$ip] = $now;
    if (count($clean) > 500) {
        arsort($clean);
        $clean = array_slice($clean, 0, 500, true);
    }
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($clean));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

/**
 * 拦截「朋友」页面请求并渲染独立模板。
 *
 * @param string $original_url 原始 URL
 * @param string $url          路由路径
 *
 * @return void|bool
 */function concise_ViewAuto_Begin($original_url, $url)
{
    global $zbp;

    $path = trim((string) $url, '/');
    $is_friends = ('links' === $path);

    if (!$is_friends) {
        return;
    }
    if (!concise_friends_enabled()) {
        header('Location: ' . (isset($zbp->host) ? $zbp->host : '/'));
        exit;
    }

    $state = array(
        'notice'      => '',
        'notice_type' => '',
        'form'        => array('name' => '', 'url' => '', 'desc' => '', 'avatar' => '', 'backlink' => ''),
    );

    if ('POST' === strtoupper($_SERVER['REQUEST_METHOD'])) {
        $action = (isset($_POST['friends_action']) && !is_array($_POST['friends_action']))
            ? (string) $_POST['friends_action']
            : '';
        if ('apply' === $action) {
            $read = function ($key, $max) {
                if (!isset($_POST[$key]) || is_array($_POST[$key])) {
                    return '';
                }

                return concise_friends_text($_POST[$key], $max);
            };
            $state['form'] = array(
                'name'     => $read('friend_name', 60),
                'url'      => $read('friend_url', 300),
                'desc'     => $read('friend_desc', 200),
                'avatar'   => $read('friend_avatar', 500),
                'backlink' => $read('friend_backlink', 300),
            );
            $token = (isset($_POST['csrfToken']) && !is_array($_POST['csrfToken']))
                ? (string) $_POST['csrfToken']
                : '';
            $hp = (isset($_POST['website']) && !is_array($_POST['website']))
                ? trim((string) $_POST['website'])
                : '';

            if ($hp !== '') {
                // 蜜罐字段被填写，静默按成功处理。
                concise_friends_redirect('sent=1');
            }
            if (!$zbp->VerifyCSRFToken($token, 'friends')) {
                $state['notice'] = '表单已过期，请刷新页面后重新提交。';
                $state['notice_type'] = 'error';
            } else {
                $rate_wait = concise_friends_rate_wait();
                if ($rate_wait > 0) {
                    $state['notice'] = '提交过于频繁，每分钟只能提交一次，请在 ' . $rate_wait . ' 秒后再试。';
                    $state['notice_type'] = 'error';
                } else {
                    $error = '';
                    $fields = concise_friends_validate($state['form'], $error);
                    if ($fields === false) {
                        $state['notice'] = $error;
                        $state['notice_type'] = 'error';
                    } elseif (concise_friends_exists($fields['url'])) {
                        $state['notice'] = '该网站已经申请或已收录，请勿重复提交。';
                        $state['notice_type'] = 'error';
                    } else {
                        $status = 'pending';
                        if (concise_friends_auto_approve() && $fields['backlink'] !== '' && concise_friends_verify_backlink($fields['backlink'])) {
                            $status = 'approved';
                        }
                        concise_friends_add($fields, $status);
                        concise_friends_rate_mark();
                        if ('approved' === $status) {
                            concise_friends_redirect('sent=1&auto=1');
                        }
                        if (concise_friends_auto_approve()) {
                            concise_friends_redirect('sent=1&auto=0');
                        }
                        concise_friends_redirect('sent=1');
                    }
                }
            }
        }
    }

    if (isset($_GET['sent']) && $state['notice'] === '') {
        if (isset($_GET['auto']) && '1' === (string) $_GET['auto']) {
            $state['notice'] = '申请已提交并自动审核通过，已显示在列表中。';
        } elseif (isset($_GET['auto']) && '0' === (string) $_GET['auto']) {
            $state['notice'] = '申请已提交，暂未检测到本站友链，已转入人工审核，站长审核通过后会显示在这里。';
        } else {
            $state['notice'] = '申请已提交，站长审核通过后会显示在这里。';
        }
        $state['notice_type'] = 'ok';
    }

    $GLOBALS['concise_friends_page'] = $state;

    $template = &$zbp->GetTemplate();
    $template->SetTags('type', 'friends');
    $template->SetTags('title', concise_friends_label());
    $template->SetTemplate('friends');
    $template->Display();
    SetPluginSignal('Filter_Plugin_ViewAuto_Begin', __FUNCTION__, PLUGIN_EXITSIGNAL_RETURN);

    return true;
}

/**
 * 后台顶部导航：在「网站设置」后面追加主题设置入口。
 *
 * @param array $topmenus 顶部菜单项集合（引用传递）
 */
function concise_Admin_TopMenu(&$topmenus)
{
    global $zbp;

    $item = MakeTopMenu(
        'root',
        '主题设置',
        $zbp->host . 'zb_users/theme/Concise/manager.php',
        '',
        'topmenu_concise',
        'icon-brush-fill'
    );

    if ($item !== '') {
        $topmenus['topmenu_concise'] = $item;
    }
}

/**
 * 主题管理页的子菜单入口。
 */
function concise_ThemeMng_SubMenu()
{
    global $zbp;

    $url = $zbp->host . 'zb_users/theme/Concise/manager.php';
    if (function_exists('MakeSubMenu')) {
        echo MakeSubMenu('主题设置', $url, 'm-left', '', '', '', 'icon-brush-fill');

        return;
    }

    echo '<a href="' . concise_esc($url) . '">'
        . '<i class="icon-brush-fill"></i>&nbsp;主题设置</a>';
}

/**
 * 主题激活时注册钩子。
 */
function ActivePlugin_concise()
{
    global $zbp;

    $zbp->LoadLanguage('theme', 'Concise');

    Add_Filter_Plugin('Filter_Plugin_Admin_TopMenu', 'concise_Admin_TopMenu');
    Add_Filter_Plugin('Filter_Plugin_Admin_ThemeMng_SubMenu', 'concise_ThemeMng_SubMenu');
    Add_Filter_Plugin('Filter_Plugin_ViewAuto_Begin', 'concise_ViewAuto_Begin');
}

if (isset($zbp)) {
    $zbp->LoadLanguage('theme', 'Concise');
}












