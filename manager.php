<?php
/**
 * Concise 主题设置页
 * 入口：后台 → 外观/主题管理 → 主题设置（左侧菜单同名项）
 *
 * @package frosted
 */

require dirname(__FILE__) . '/../../../zb_system/function/c_system_base.php';
require dirname(__FILE__) . '/../../../zb_system/function/c_system_admin.php';

$zbp->Load();

$action = 'ThemeMng';
$blogtitle = '主题设置';

if (!$zbp->CheckRights('root')) {
    if (empty($zbp->user->ID)) {
        header('Location: ' . $zbp->cmdurl . '?act=login');
        exit;
    }
    $zbp->ShowError(6, __FILE__, __LINE__);
    die();
}

$defaults = frosted_defaults();
$cfg = $zbp->Config('frosted');
$error = '';
$presets = array(
    'navywhite' => array('name' => '藏蓝白', 'accent' => '#24445e', 'accent2' => '#46647a', 'bg' => '#ffffff', 'text' => '#17222b'),
);

/**
 * 接收并保存后台上传的图片（Logo / 作者头像 / 背景图片），成功返回相对路径，失败返回空字符串并写入错误。
 *
 * @param array|null $file   $_FILES 中的单文件数组
 * @param string     $prefix 文件名前缀（logo / avatar / bg）
 * @param string     $label  提示文案中的名称
 * @param string     $error  错误信息
 *
 * @return string
 */
function frosted_admin_upload_image($file, $prefix, $label, &$error)
{
    global $zbp;

    $error = '';

    if (!is_array($file) || !isset($file['error'])) {
        $error = '请选择要上传的' . $label . '图片。';

        return '';
    }

    if ((int) $file['error'] === UPLOAD_ERR_INI_SIZE || (int) $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $error = '图片超过服务器允许的上传大小。';

        return '';
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        $error = '图片上传失败，请重试。';

        return '';
    }

    if ((int) $file['size'] > 2 * 1024 * 1024) {
        $error = $label . '不能超过 2 MB。';

        return '';
    }

    $tmp = isset($file['tmp_name']) ? $file['tmp_name'] : '';
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        $error = '没有检测到有效的上传文件。';

        return '';
    }

    $info = @getimagesize($tmp);
    $types = array(
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF  => 'gif',
    );

    if (!$info || !isset($types[$info[2]])) {
        $error = '只支持 PNG、JPG、WebP 或 GIF 图片。';

        return '';
    }

    $sub = 'zb_users/upload/' . date('Y/m');
    $dir = rtrim($zbp->path, '/\\') . '/' . $sub;

    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        $error = '无法创建上传目录，请检查 zb_users/upload 的写入权限。';

        return '';
    }

    $name = $prefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $types[$info[2]];
    $target = $dir . '/' . $name;

    if (!@move_uploaded_file($tmp, $target)) {
        $error = '图片保存失败，请检查目录写入权限。';

        return '';
    }

    return $sub . '/' . $name;
}

/**
 * 接收并保存 Logo 上传，成功返回相对路径，失败返回空字符串并写入错误。
 *
 * @param array|null $file  $_FILES 中的单文件数组
 * @param string     $error 错误信息
 *
 * @return string
 */
function frosted_admin_upload_logo($file, &$error)
{
    return frosted_admin_upload_image($file, 'logo', 'Logo', $error);
}

/**
 * 接收并保存作者头像上传，成功返回相对路径，失败返回空字符串并写入错误。
 *
 * @param array|null $file  $_FILES 中的单文件数组
 * @param string     $error 错误信息
 *
 * @return string
 */
function frosted_admin_upload_avatar($file, &$error)
{
    return frosted_admin_upload_image($file, 'avatar', '头像', $error);
}

/**
 * 接收并保存背景图片上传，成功返回相对路径，失败返回空字符串并写入错误。
 *
 * @param array|null $file  $_FILES 中的单文件数组
 * @param string     $error 错误信息
 *
 * @return string
 */
function frosted_admin_upload_bg($file, &$error)
{
    return frosted_admin_upload_image($file, 'bg', '背景', $error);
}

if ('POST' === strtoupper($_SERVER['REQUEST_METHOD'])) {
    $do = (string) GetVars('do', 'POST');

    if (!CheckCSRFTokenValid()) {
        $error = '页面已过期，请刷新后重新提交。';
    } elseif ('reset' === $do) {
        // 恢复默认只重置配色与面板参数，保留 Logo、作者头像、背景图片、SEO 设置、备案信息与页脚说明。
        $keep = array('logo', 'author_avatar', 'bg_image', 'beian', 'beian_url', 'footer_text', 'seo_on', 'seo_title_sep', 'seo_keywords', 'seo_description', 'seo_auto_desc', 'seo_auto_keywords', 'seo_canonical', 'seo_og');
        foreach ($defaults as $key => $value) {
            if (in_array($key, $keep, true)) {
                continue;
            }
            $cfg->$key = $value;
        }
        $cfg->Save();
        $zbp->SaveCache();
        header('Location: manager.php?reset=1');
        exit;
    } elseif ('upload_logo' === $do) {
        $uploadError = '';
        $uploaded = frosted_admin_upload_logo(isset($_FILES['logo_file']) ? $_FILES['logo_file'] : null, $uploadError);

        if ($uploaded === '') {
            $error = $uploadError;
        } else {
            $oldLogo = (string) $cfg->logo;
            $cfg->logo = $uploaded;
            $cfg->Save();
            frosted_logo_delete($oldLogo);
            $zbp->SaveCache();
            header('Location: manager.php?logo=1');
            exit;
        }
    } elseif ('remove_logo' === $do) {
        frosted_logo_delete();
        $cfg->logo = '';
        $cfg->Save();
        $zbp->SaveCache();
        header('Location: manager.php?logo_removed=1');
        exit;
    } elseif ('upload_avatar' === $do) {
        $uploadError = '';
        $uploaded = frosted_admin_upload_avatar(isset($_FILES['avatar_file']) ? $_FILES['avatar_file'] : null, $uploadError);

        if ($uploaded === '') {
            $error = $uploadError;
        } else {
            $oldAvatar = (string) $cfg->author_avatar;
            $cfg->author_avatar = $uploaded;
            $cfg->Save();
            frosted_author_avatar_delete($oldAvatar);
            $zbp->SaveCache();
            header('Location: manager.php?avatar=1');
            exit;
        }
    } elseif ('remove_avatar' === $do) {
        frosted_author_avatar_delete();
        $cfg->author_avatar = '';
        $cfg->Save();
        $zbp->SaveCache();
        header('Location: manager.php?avatar_removed=1');
        exit;
    } elseif ('upload_bg' === $do) {
        $uploadError = '';
        $uploaded = frosted_admin_upload_bg(isset($_FILES['bg_file']) ? $_FILES['bg_file'] : null, $uploadError);

        if ($uploaded === '') {
            $error = $uploadError;
        } else {
            $oldBg = (string) $cfg->bg_image;
            $cfg->bg_image = $uploaded;
            $cfg->Save();
            frosted_bg_image_delete($oldBg);
            $zbp->SaveCache();
            header('Location: manager.php?bg=1');
            exit;
        }
    } elseif ('remove_bg' === $do) {
        frosted_bg_image_delete();
        $cfg->bg_image = '';
        $cfg->Save();
        $zbp->SaveCache();
        header('Location: manager.php?bg_removed=1');
        exit;
    } else {
        foreach ($defaults as $key => $value) {
            if ('logo' === $key || 'author_avatar' === $key || 'bg_image' === $key) {
                continue;
            }

            $raw = (string) GetVars($key, 'POST');
            $input = trim($raw);

            if (0 === strpos($key, 'color_')) {
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $input)) {
                    $input = $value;
                } else {
                    $input = strtolower($input);
                }
            } elseif ('card_alpha' === $key) {
                $input = (string) max(25, min(90, (int) $input));
            } elseif ('card_radius' === $key) {
                $input = (string) max(8, min(32, (int) $input));
            } elseif ('author_show' === $key || 'rain_show' === $key || 'calendar_github' === $key
                || 'seo_on' === $key || 'seo_auto_desc' === $key || 'seo_auto_keywords' === $key
                || 'seo_canonical' === $key || 'seo_og' === $key) {
                $input = ('1' === $input) ? '1' : '0';
            } elseif ('seo_title_sep' === $key) {
                $input = preg_replace('/[\r\n\t]+/', ' ', strip_tags($raw));
                if (trim($input) === '') {
                    $input = $value;
                } elseif (function_exists('mb_substr')) {
                    $input = mb_substr($input, 0, 8, 'UTF-8');
                } else {
                    $input = substr($input, 0, 8);
                }
            } elseif ('seo_keywords' === $key) {
                $input = frosted_join_keywords(array(trim(strip_tags($input))));
                if (function_exists('mb_substr')) {
                    $input = mb_substr($input, 0, 200, 'UTF-8');
                } else {
                    $input = substr($input, 0, 200);
                }
            } elseif ('seo_description' === $key) {
                $input = trim(strip_tags($input));
                if (function_exists('mb_substr')) {
                    $input = mb_substr($input, 0, 240, 'UTF-8');
                } else {
                    $input = substr($input, 0, 240);
                }
            } elseif ('beian_url' === $key) {
                $input = trim(strip_tags($input));
                if ('' !== $input && !preg_match('#^https?://#i', $input)) {
                    $input = 'https://' . ltrim($input, '/');
                }
            } else {
                $input = trim(strip_tags($input));
                if (function_exists('mb_substr')) {
                    $input = mb_substr($input, 0, 120, 'UTF-8');
                }
            }

            $cfg->$key = $input;
        }
        $cfg->Save();
        header('Location: manager.php?saved=1');
        exit;
    }
}

$val = array();
foreach ($defaults as $key => $value) {
    $stored = isset($cfg->$key) ? (string) $cfg->$key : '';
    if ('seo_title_sep' !== $key) {
        $stored = trim($stored);
    }
    $val[$key] = ('' === $stored) ? $value : $stored;
}
$logo_url = frosted_logo_url();
$avatar_url = frosted_author_avatar_url();
$bg_image_url = frosted_bg_image_url();
$founder = frosted_author();
$founder_name = $founder ? $founder->StaticName : $zbp->name;

$fields = array(
    'color_accent'  => array('主色', '按钮、链接、分类标签、强调元素'),
    'color_accent2' => array('辅色', '次要按钮、标签与悬停态'),
    'color_bg'      => array('页面底色', '半透明面板背后的衬色'),
    'color_text'    => array('文字颜色', '标题与正文的基础色'),
);

require ZBP_PATH . 'zb_system/admin/admin_header.php';
require ZBP_PATH . 'zb_system/admin/admin_top.php';
?>
<style>
#fmPage { --fm-line: #e5e9ee; --fm-muted: #6c7885; max-width: 1180px; font-size: 13px; }
#fmPage .fm-head { margin: 0 0 18px; }
#fmPage .fm-head h2 { margin: 0 0 6px; font-size: 19px; color: #1b2733; }
#fmPage .fm-head p { margin: 0; color: var(--fm-muted); line-height: 1.8; }
#fmPage .fm-grid { display: grid; grid-template-columns: minmax(0, 1fr) 348px; gap: 20px; align-items: start; }
#fmPage .fm-card { background: #fff; border: 1px solid var(--fm-line); border-radius: 14px; padding: 20px 22px 22px; margin-bottom: 18px; }
#fmPage .fm-card:last-child { margin-bottom: 0; }
#fmPage .fm-card h3 { margin: 0 0 4px; font-size: 15px; color: #1b2733; }
#fmPage .fm-block + .fm-block { margin-top: 18px; padding-top: 16px; border-top: 1px dashed #e6ebf0; }
#fmPage .fm-block-title { margin: 0 0 4px; font-size: 13.5px; font-weight: 600; color: #2b3947; }
#fmPage .fm-block-title::before { content: ""; display: inline-block; width: 3px; height: 12px; margin-right: 8px; border-radius: 2px; background: #24455a; vertical-align: -1px; }
#fmPage .fm-text-short { flex: 0 0 96px; width: 96px; text-align: center; }
#fmPage .fm-submit { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; background: #fff; border: 1px solid var(--fm-line); border-radius: 14px; padding: 14px 22px; }
#fmPage .fm-sub { margin: 0 0 14px; font-size: 12px; color: var(--fm-muted); line-height: 1.7; }
#fmPage .fm-presets { display: flex; flex-wrap: wrap; gap: 10px; }
#fmPage .fm-preset { display: flex; align-items: center; gap: 9px; padding: 8px 14px 8px 8px; border: 1px solid var(--fm-line); border-radius: 999px; background: #fff; cursor: pointer; transition: border-color .18s ease, box-shadow .18s ease; }
#fmPage .fm-preset:hover { border-color: #b9c4d0; box-shadow: 0 4px 12px rgba(30, 60, 80, .06); }
#fmPage .fm-preset.is-active { border-color: #24455a; box-shadow: 0 0 0 2px rgba(47, 93, 122, .18); }
#fmPage .fm-dot { width: 22px; height: 22px; border-radius: 50%; background: var(--c1); box-shadow: inset 0 0 0 6px var(--c2), inset 0 0 0 7px rgba(255,255,255,.9); }
#fmPage .fm-preset-name { font-size: 12.5px; color: #34424f; }
#fmPage .fm-row { display: flex; align-items: center; gap: 12px; padding: 9px 0; border-bottom: 1px dashed #eef2f5; }
#fmPage .fm-row:last-of-type { border-bottom: 0; }
#fmPage .fm-label { flex: 0 0 132px; }
#fmPage .fm-label b { display: block; font-size: 13px; font-weight: 600; color: #2b3947; }
#fmPage .fm-label span { display: block; margin-top: 2px; font-size: 11px; color: #93a0ac; line-height: 1.5; }
#fmPage .fm-swatch { flex: none; width: 38px; height: 32px; padding: 0; border: 1px solid var(--fm-line); border-radius: 8px; background: none; cursor: pointer; }
#fmPage .fm-hex { width: 108px; height: 32px; padding: 0 10px; border: 1px solid var(--fm-line); border-radius: 8px; font-family: Consolas, monospace; font-size: 12.5px; color: #34424f; }
#fmPage .fm-text { flex: 1 1 auto; min-width: 0; height: 32px; padding: 0 11px; border: 1px solid var(--fm-line); border-radius: 8px; font-size: 13px; color: #34424f; }
#fmPage .fm-range { -webkit-appearance: none; appearance: none; flex: 1 1 auto; min-width: 0; height: 6px; border-radius: 999px; background: #24455a; outline: none; }
#fmPage .fm-range::-webkit-slider-thumb { -webkit-appearance: none; width: 18px; height: 18px; border-radius: 50%; background: #fff; border: 3px solid #24455a; box-shadow: 0 2px 6px rgba(16, 32, 48, .22); cursor: pointer; }
#fmPage .fm-range::-moz-range-thumb { width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 3px solid #24455a; box-shadow: 0 2px 6px rgba(16, 32, 48, .22); cursor: pointer; }
#fmPage .fm-range:focus-visible { box-shadow: 0 0 0 3px rgba(47, 93, 122, .25); }
#fmPage .fm-num { flex: none; width: 62px; height: 30px; padding: 0 8px; border: 1px solid var(--fm-line); border-radius: 8px; font-size: 12.5px; color: #34424f; text-align: center; }
#fmPage .fm-switch { position: relative; flex: none; width: 46px; height: 26px; cursor: pointer; }
#fmPage .fm-switch input { position: absolute; opacity: 0; width: 0; height: 0; }
#fmPage .fm-switch i { position: absolute; inset: 0; border-radius: 999px; background: #dfe5ea; transition: background .18s ease; }
#fmPage .fm-switch i::after { content: ""; position: absolute; left: 3px; top: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(16, 32, 48, .22); transition: transform .18s ease; }
#fmPage .fm-switch input:checked + i { background: #24455a; }
#fmPage .fm-switch input:checked + i::after { transform: translateX(20px); }
#fmPage .fm-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 6px; }
#fmPage .fm-tabbar { display: flex; flex-wrap: wrap; gap: 6px; padding: 6px; margin-bottom: 16px; background: #fff; border: 1px solid var(--fm-line); border-radius: 14px; }
#fmPage .fm-tab { flex: 1 1 0; min-width: 108px; height: 36px; padding: 0 14px; border: 0; border-radius: 9px; background: transparent; color: #5b6a78; font-size: 13px; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background .18s ease, color .18s ease; }
#fmPage .fm-tab:hover { background: #f2f6f9; color: #24455a; }
#fmPage .fm-tab.is-active { background: #24455a; color: #fff; box-shadow: 0 4px 10px -4px rgba(36, 69, 90, .45); }
#fmPage .fm-tab:focus-visible { outline: 2px solid #24455a; outline-offset: 2px; }
#fmPage .fm-panel { display: none; }
#fmPage .fm-panel.is-active { display: block; }
#fmPage .fm-submit { margin-top: 16px; }
#fmPage .fm-btn { height: 36px; padding: 0 20px; border-radius: 8px; font-size: 13px; cursor: pointer; }
#fmPage .fm-btn-primary { background: #24455a !important; border: 1px solid #1d3a4c !important; color: #fff !important; }
#fmPage .fm-btn-plain { background: #fff !important; border: 1px solid #e0bfba !important; color: #a3392f !important; }
#fmPage .fm-hint { font-size: 12px; color: var(--fm-muted); }
#fmPage .fm-preview { position: sticky; top: 16px; background: #fff; border: 1px solid var(--fm-line); border-radius: 14px; padding: 14px; }
#fmPage .fm-preview h3 { margin: 0 0 10px; font-size: 13px; color: #6c7885; font-weight: 600; }
#fmPage .fm-pv { border-radius: 12px; overflow: hidden; padding: 10px; background: var(--pv-bg); border: 1px solid #eef1f4; }
#fmPage .fm-pv-header { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 10px; background: rgba(255,255,255,.55); border: 1px solid rgba(255,255,255,.86); }
#fmPage .fm-pv-badge { width: 22px; height: 22px; border-radius: 7px; background: var(--pv-accent); color: #fff; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; }
#fmPage .fm-pv-title { font-size: 11.5px; font-weight: 700; color: var(--pv-text); }
#fmPage .fm-pv-search { margin-left: auto; width: 92px; height: 20px; border-radius: 999px; background: #fff; border: 1px solid #e8edf0; }
#fmPage .fm-pv-grid { display: grid; grid-template-columns: 88px 1fr; gap: 8px; margin-top: 9px; }
#fmPage .fm-pv-side { display: flex; flex-direction: column; align-items: center; gap: 5px; padding: 10px 6px; border-radius: 10px; background: rgba(255,255,255,.55); border: 1px solid rgba(255,255,255,.9); }
#fmPage .fm-pv-avatar { width: 30px; height: 30px; border-radius: 50%; background: var(--pv-accent2); overflow: hidden; }
#fmPage .fm-pv-avatar img { display: block; width: 100%; height: 100%; object-fit: cover; }
#fmPage .fm-pv-name { font-size: 9.5px; font-weight: 700; color: var(--pv-text); }
#fmPage .fm-pv-line { width: 100%; height: 5px; border-radius: 3px; background: rgba(47,62,70,.12); }
#fmPage .fm-pv-line.short { width: 62%; }
#fmPage .fm-pv-post { padding: 10px 11px; border-radius: 10px; background: rgba(255,255,255,.72); border: 1px solid rgba(255,255,255,.9); }
#fmPage .fm-pv-chip { display: inline-block; padding: 1px 7px; border-radius: 999px; background: var(--pv-weak); color: var(--pv-accent); font-size: 8.5px; font-weight: 700; }
#fmPage .fm-pv-post-title { margin: 6px 0 5px; font-size: 11px; font-weight: 700; line-height: 1.4; color: var(--pv-text); }
#fmPage .fm-pv-post .fm-pv-line { margin-bottom: 4px; }
#fmPage .fm-pv-foot { display: flex; gap: 8px; margin-top: 9px; padding: 8px 10px; border-radius: 10px; background: rgba(255,255,255,.5); border: 1px solid rgba(255,255,255,.85); font-size: 8px; color: rgba(47,62,70,.55); }
#fmPage .fm-pv-foot i { font-style: normal; color: var(--pv-accent); }
#fmPage .fm-pv-tip { margin: 10px 2px 0; font-size: 11px; line-height: 1.7; color: var(--fm-muted); }
#fmPage .fm-logo-row { display: flex; align-items: center; gap: 18px; padding: 4px 0 2px; }
#fmPage .fm-logo-preview { flex: none; width: 280px; height: 100px; border-radius: 0; border: 0; background: transparent; display: flex; align-items: center; justify-content: center; overflow: hidden; color: #93a0ac; font-size: 13px; font-weight: 600; letter-spacing: .08em; }
#fmPage .fm-logo-preview.has-logo { border: 0; background: transparent; box-shadow: none; }
#fmPage .fm-logo-preview img { width: 100%; height: 100%; object-fit: contain; padding: 0; }
#fmPage .fm-logo-fields { flex: 1 1 auto; min-width: 0; }
#fmPage .fm-logo-buttons { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
#fmPage .fm-file { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; }
#fmPage .fm-upload { display: inline-flex; align-items: center; justify-content: center; height: 36px; padding: 0 16px; border-radius: 8px; border: 1px dashed #b9c7d2; background: #f8fbfc; color: #3c5261; font-size: 13px; cursor: pointer; transition: border-color .18s ease, color .18s ease, background .18s ease; }
#fmPage .fm-upload:hover { border-color: #24455a; color: #24455a; background: #fff; }
#fmPage .fm-pv-badge img { width: 100%; height: 100%; object-fit: contain; border-radius: inherit; }
#fmPage .fm-avatar-row { display: flex; align-items: center; gap: 20px; padding: 4px 0 2px; }
#fmPage .fm-avatar-preview { flex: none; box-sizing: border-box; width: 88px; height: 88px; padding: 3px; border-radius: 50%; background: #24455a; }
#fmPage .fm-avatar-preview > span,
#fmPage .fm-avatar-preview > img { display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; border-radius: 50%; background: #fff; }
#fmPage .fm-avatar-preview > span { color: #24455a; font-size: 30px; font-weight: 700; }
#fmPage .fm-avatar-preview > img { object-fit: cover; }
#fmPage .fm-bg-row { display: flex; align-items: center; gap: 20px; padding: 4px 0 2px; }
#fmPage .fm-bg-preview { flex: none; box-sizing: border-box; width: 200px; height: 112px; border: 1px solid var(--fm-line); border-radius: 10px; background: #f3f6f9; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #93a0ac; font-size: 12px; font-weight: 600; letter-spacing: .04em; }
#fmPage .fm-bg-preview img { display: block; width: 100%; height: 100%; object-fit: cover; }
#fmPage .fm-row-rain { margin-top: 14px; border-top: 1px dashed #eef2f5; border-bottom: 0; }
@media (max-width: 1080px) { #fmPage .fm-grid { grid-template-columns: 1fr; } #fmPage .fm-preview { position: static; } }
@media (max-width: 640px) { #fmPage .fm-logo-row, #fmPage .fm-avatar-row, #fmPage .fm-bg-row { flex-direction: column; align-items: flex-start; } #fmPage .fm-logo-preview { width: 100%; max-width: 280px; height: auto; aspect-ratio: 14 / 5; } #fmPage .fm-bg-preview { width: 100%; max-width: 320px; height: auto; aspect-ratio: 16 / 9; } }
</style>

<div id="divMain" class="fm-page">
<div id="fmPage">
  <div class="fm-head">
    <h2>Concise 主题设置</h2>
    <p>设置项已按类别整理为标签页，右侧为实时预览；保存后全站生效。恢复默认只重置配色与面板参数，Logo、作者头像、背景图片、SEO 设置、备案信息与页脚说明会保留。</p>
  </div>

  <?php
  if ('' !== $error) {
      $zbp->ShowHint('bad', $error);
  }
  if (isset($_GET['saved'])) {
      $zbp->ShowHint('good', '主题设置已保存');
  }
  if (isset($_GET['reset'])) {
      $zbp->ShowHint('good', '已恢复默认配色与面板参数，Logo、作者头像、背景图片、SEO 设置、备案号、备案链接与页脚说明已保留');
  }
  if (isset($_GET['logo'])) {
      $zbp->ShowHint('good', 'Logo 已上传并保存');
  }
  if (isset($_GET['logo_removed'])) {
      $zbp->ShowHint('good', 'Logo 已移除');
  }
  if (isset($_GET['avatar'])) {
      $zbp->ShowHint('good', '作者头像已上传并保存');
  }
  if (isset($_GET['avatar_removed'])) {
      $zbp->ShowHint('good', '作者头像已移除，已恢复为默认头像');
  }
  if (isset($_GET['bg'])) {
      $zbp->ShowHint('good', '背景图片已上传并保存');
  }
  if (isset($_GET['bg_removed'])) {
      $zbp->ShowHint('good', '背景图片已移除，已恢复为纯色底');
  }
  ?>

  <form method="post" id="fmForm" autocomplete="off" enctype="multipart/form-data">
    <input type="hidden" name="csrfToken" value="<?php echo $zbp->GetCSRFToken(); ?>">
    <input type="hidden" name="do" value="save" id="fmDo">

    <div class="fm-grid">
      <div>
        <div class="fm-tabbar" role="tablist" aria-label="设置分类">
          <button type="button" class="fm-tab is-active" role="tab" id="fmTabLook" aria-selected="true" aria-controls="fmPanelLook" data-tab="look">配色与面板</button>
          <button type="button" class="fm-tab" role="tab" id="fmTabAssets" aria-selected="false" aria-controls="fmPanelAssets" data-tab="assets">Logo 与背景</button>
          <button type="button" class="fm-tab" role="tab" id="fmTabLayout" aria-selected="false" aria-controls="fmPanelLayout" data-tab="layout">布局与页脚</button>
          <button type="button" class="fm-tab" role="tab" id="fmTabSeo" aria-selected="false" aria-controls="fmPanelSeo" data-tab="seo">SEO 设置</button>
        </div>

        <div class="fm-panel" id="fmPanelAssets" role="tabpanel" aria-labelledby="fmTabAssets" data-panel="assets">
        <section class="fm-card">
          <h3>站点 Logo</h3>
          <p class="fm-sub">显示在页头站点名左侧。推荐 280 × 100 px 的 PNG / WebP 透明图，2 MB 以内；其他比例会等比缩放，不裁切、不拉伸。</p>
          <div class="fm-logo-row">
            <div class="fm-logo-preview<?php echo ('' !== $logo_url) ? ' has-logo' : ''; ?>">
              <?php if ('' !== $logo_url) { ?>
              <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="当前 Logo">
              <?php } else { ?>
              <span>280 × 100</span>
              <?php } ?>
            </div>
            <div class="fm-logo-fields">
              <div class="fm-logo-buttons">
                <input type="file" name="logo_file" id="fmLogoFile" class="fm-file" accept="image/png,image/jpeg,image/webp,image/gif">
                <label class="fm-upload" for="fmLogoFile">选择图片</label>
                <button type="submit" class="fm-btn fm-btn-primary" onclick="document.getElementById('fmDo').value='upload_logo';return true;">上传 Logo</button>
                <?php if ('' !== $logo_url) { ?>
                <button type="submit" class="fm-btn fm-btn-plain" onclick="document.getElementById('fmDo').value='remove_logo';return true;">移除</button>
                <?php } ?>
              </div>
              <p class="fm-hint" id="fmLogoName">PNG / JPG / WebP / GIF，≤ 2 MB；上传后立即生效。</p>
            </div>
          </div>
        </section>

        <section class="fm-card">
          <h3>作者头像</h3>
          <p class="fm-sub">显示在左侧作者名片的圆形头像，上传后立即替换。支持 PNG / JPG / WebP / GIF，2 MB 以内；建议上传 200 × 200 px 以上的正方形图片，非正方形会自动裁切居中显示。移除后恢复为站点创始人（ID 1）的头像。</p>
          <div class="fm-avatar-row">
            <div class="fm-avatar-preview<?php echo ('' !== $avatar_url) ? ' has-avatar' : ''; ?>">
              <?php if ('' !== $avatar_url) { ?>
              <img src="<?php echo htmlspecialchars($avatar_url); ?>" alt="当前作者头像">
              <?php } else { ?>
              <span aria-hidden="true"><?php echo frosted_esc(frosted_initial($founder_name)); ?></span>
              <?php } ?>
            </div>
            <div class="fm-logo-fields">
              <div class="fm-logo-buttons">
                <input type="file" name="avatar_file" id="fmAvatarFile" class="fm-file" accept="image/png,image/jpeg,image/webp,image/gif">
                <label class="fm-upload" for="fmAvatarFile">选择图片</label>
                <button type="submit" class="fm-btn fm-btn-primary" onclick="document.getElementById('fmDo').value='upload_avatar';return true;">上传头像</button>
                <?php if ('' !== $avatar_url) { ?>
                <button type="submit" class="fm-btn fm-btn-plain" onclick="document.getElementById('fmDo').value='remove_avatar';return true;">移除</button>
                <?php } ?>
              </div>
              <p class="fm-hint" id="fmAvatarName">PNG / JPG / WebP / GIF，≤ 2 MB；上传后立即生效。</p>
            </div>
          </div>
        </section>

        <section class="fm-card">
          <h3>背景图片与下雨特效</h3>
          <p class="fm-sub">上传的图片作为整页背景固定铺满窗口并居中显示，位于半透明面板之下。支持 PNG / JPG / WebP / GIF，2 MB 以内；建议使用简洁的横图（如 1920 × 1080 px）。图片较花时可在下方适当提高「卡片不透明度」以保证文字清晰；移除后恢复为页面底色。</p>
          <div class="fm-bg-row">
            <div class="fm-bg-preview">
              <?php if ('' !== $bg_image_url) { ?>
              <img src="<?php echo htmlspecialchars($bg_image_url); ?>" alt="当前背景图片">
              <?php } else { ?>
              <span>未设置背景图片</span>
              <?php } ?>
            </div>
            <div class="fm-logo-fields">
              <div class="fm-logo-buttons">
                <input type="file" name="bg_file" id="fmBgFile" class="fm-file" accept="image/png,image/jpeg,image/webp,image/gif">
                <label class="fm-upload" for="fmBgFile">选择图片</label>
                <button type="submit" class="fm-btn fm-btn-primary" onclick="document.getElementById('fmDo').value='upload_bg';return true;">上传背景</button>
                <?php if ('' !== $bg_image_url) { ?>
                <button type="submit" class="fm-btn fm-btn-plain" onclick="document.getElementById('fmDo').value='remove_bg';return true;">移除</button>
                <?php } ?>
              </div>
              <p class="fm-hint" id="fmBgName">PNG / JPG / WebP / GIF，≤ 2 MB；上传后立即生效。</p>
            </div>
          </div>

          <div class="fm-row fm-row-rain">
            <div class="fm-label"><b>下雨特效</b><span>背景上的雨丝动画，位于面板之下，默认关闭</span></div>
            <label class="fm-switch">
              <input type="hidden" name="rain_show" value="0">
              <input type="checkbox" name="rain_show" value="1" id="in_rain_show"<?php echo ('1' === $val['rain_show']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmRainTxt"><?php echo ('1' === $val['rain_show']) ? '已开启' : '已关闭'; ?></span>
          </div>
        </section>
        </div>

        <div class="fm-panel is-active" id="fmPanelLook" role="tabpanel" aria-labelledby="fmTabLook" data-panel="look">
        <section class="fm-card">
          <h3>配色与面板</h3>
          <p class="fm-sub">统一管理默认配色、主题颜色与透明面板参数；颜色会写入 CSS 变量，深浅底与标签底色由主色自动派生。</p>

          <div class="fm-block">
            <h4 class="fm-block-title">默认配色</h4>
            <p class="fm-sub">当前版本只保留「藏蓝白」这一套默认配色，点击可一键恢复；下方仍可单独微调颜色。</p>
            <div class="fm-presets">
              <?php foreach ($presets as $key => $preset) {
                  $preset_active = strcasecmp($cfg->color_accent, $preset['accent']) === 0
                      && strcasecmp($cfg->color_accent2, $preset['accent2']) === 0
                      && strcasecmp($cfg->color_bg, $preset['bg']) === 0
                      && strcasecmp($cfg->color_text, $preset['text']) === 0;
              ?>
              <button type="button" class="fm-preset<?php echo $preset_active ? ' is-active' : ''; ?>" data-preset="<?php echo $key; ?>"
                data-accent="<?php echo $preset['accent']; ?>"
                data-accent2="<?php echo $preset['accent2']; ?>"
                data-bg="<?php echo $preset['bg']; ?>"
                data-text="<?php echo $preset['text']; ?>">
                <span class="fm-dot" style="--c1:<?php echo $preset['accent']; ?>;--c2:<?php echo $preset['accent2']; ?>"></span>
                <span class="fm-preset-name"><?php echo htmlspecialchars($preset['name']); ?></span>
              </button>
              <?php } ?>
            </div>
          </div>

          <div class="fm-block">
            <h4 class="fm-block-title">主题颜色</h4>
            <p class="fm-sub">颜色会写入 CSS 变量，深浅底与标签底色由主色自动派生。</p>
            <?php foreach ($fields as $key => $meta) { ?>
            <div class="fm-row">
              <div class="fm-label">
                <b><?php echo htmlspecialchars($meta[0]); ?></b>
                <span><?php echo htmlspecialchars($meta[1]); ?></span>
              </div>
              <input type="color" class="fm-swatch" value="<?php echo htmlspecialchars($val[$key]); ?>" data-sync="<?php echo $key; ?>" aria-label="<?php echo htmlspecialchars($meta[0]); ?>">
              <input type="text" class="fm-hex" name="<?php echo $key; ?>" id="in_<?php echo $key; ?>" value="<?php echo htmlspecialchars($val[$key]); ?>" maxlength="7" spellcheck="false">
            </div>
            <?php } ?>
          </div>

          <div class="fm-block">
            <h4 class="fm-block-title">透明面板与圆角</h4>
            <p class="fm-sub">面板使用半透明纯色填充，不做背景模糊，也不使用渐变。数值越低越通透，过低会影响文字对比度。</p>

            <div class="fm-row">
              <div class="fm-label"><b>卡片不透明度</b><span>25 - 90 %</span></div>
              <input type="range" class="fm-range" min="25" max="90" step="1" value="<?php echo (int) $val['card_alpha']; ?>" data-range="card_alpha" aria-label="卡片不透明度">
              <input type="number" class="fm-num" name="card_alpha" id="in_card_alpha" value="<?php echo (int) $val['card_alpha']; ?>" min="25" max="90">
            </div>

            <div class="fm-row">
              <div class="fm-label"><b>圆角大小</b><span>8 - 32 px</span></div>
              <input type="range" class="fm-range" min="8" max="32" step="1" value="<?php echo (int) $val['card_radius']; ?>" data-range="card_radius" aria-label="圆角大小">
              <input type="number" class="fm-num" name="card_radius" id="in_card_radius" value="<?php echo (int) $val['card_radius']; ?>" min="8" max="32">
            </div>
          </div>
        </section>
        </div>

        <div class="fm-panel" id="fmPanelLayout" role="tabpanel" aria-labelledby="fmTabLayout" data-panel="layout">
        <section class="fm-card">
          <h3>作者名片与页脚</h3>
          <p class="fm-sub">作者名片的头像可在上方「作者头像」中上传替换，昵称、签名与统计取站点创始人（ID 1）；页脚信息留空则不显示。</p>

          <div class="fm-row">
            <div class="fm-label"><b>显示作者名片</b><span>关闭后左栏只保留模块</span></div>
            <label class="fm-switch">
              <input type="hidden" name="author_show" value="0">
              <input type="checkbox" name="author_show" value="1" id="in_author_show"<?php echo ('1' === $val['author_show']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmAuthorTxt"><?php echo ('1' === $val['author_show']) ? '已显示' : '已隐藏'; ?></span>
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>页脚说明</b><span>如：本站内容采用 CC BY-NC 4.0</span></div>
            <input type="text" class="fm-text" name="footer_text" value="<?php echo htmlspecialchars($val['footer_text']); ?>" placeholder="选填，一行文字" maxlength="120">
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>备案号</b><span>如：蜀ICP备2026000000号-1</span></div>
            <input type="text" class="fm-text" name="beian" value="<?php echo htmlspecialchars($val['beian']); ?>" placeholder="选填" maxlength="60">
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>备案链接</b><span>留空默认指向工信部</span></div>
            <input type="text" class="fm-text" name="beian_url" value="<?php echo htmlspecialchars($val['beian_url']); ?>" placeholder="https://beian.miit.gov.cn/" maxlength="120">
          </div>
        </section>

        <section class="fm-card">
          <h3>侧栏日历</h3>
          <p class="fm-sub">控制侧栏「日历」模块的展示样式；关闭后恢复为 Z-Blog 默认的月历表格。</p>

          <div class="fm-row">
            <div class="fm-label"><b>GitHub 风格日历</b><span>以文章发布热力图展示最近一年的发文情况，默认关闭</span></div>
            <label class="fm-switch">
              <input type="hidden" name="calendar_github" value="0">
              <input type="checkbox" name="calendar_github" value="1" id="in_calendar_github"<?php echo ('1' === $val['calendar_github']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmCalendarGithubTxt"><?php echo ('1' === $val['calendar_github']) ? '已开启' : '已关闭'; ?></span>
          </div>
        </section>
        </div>

        <div class="fm-panel" id="fmPanelSeo" role="tabpanel" aria-labelledby="fmTabSeo" data-panel="seo">
        <section class="fm-card">
          <h3>SEO 设置</h3>
          <p class="fm-sub">输出到前台 &lt;head&gt;：标题分隔符、关键词、描述、canonical 与 Open Graph 分享标签。若站点已安装 SEO 插件，可关闭总开关避免重复输出。</p>

          <div class="fm-row">
            <div class="fm-label"><b>启用主题 SEO</b><span>关闭后只保留首页描述，不输出其它 SEO 标签，默认关闭</span></div>
            <label class="fm-switch">
              <input type="hidden" name="seo_on" value="0">
              <input type="checkbox" name="seo_on" value="1" id="in_seo_on"<?php echo ('1' === $val['seo_on']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmSeoOnTxt"><?php echo ('1' === $val['seo_on']) ? '已启用' : '已关闭'; ?></span>
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>标题分隔符</b><span>站点名与页面标题之间的连接符</span></div>
            <input type="text" class="fm-text fm-text-short" name="seo_title_sep" id="in_seo_title_sep" value="<?php echo htmlspecialchars($val['seo_title_sep']); ?>" maxlength="8" placeholder=" - ">
            <span class="fm-hint">如「 - 」「 | 」「 · 」</span>
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>站点关键词</b><span>首页与列表页 keywords，多个用逗号分隔</span></div>
            <input type="text" class="fm-text" name="seo_keywords" id="in_seo_keywords" value="<?php echo htmlspecialchars($val['seo_keywords']); ?>" placeholder="如：博客, 技术, 随笔" maxlength="200">
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>站点描述</b><span>首页与列表页 description，留空使用网站副标题</span></div>
            <input type="text" class="fm-text" name="seo_description" id="in_seo_description" value="<?php echo htmlspecialchars($val['seo_description']); ?>" placeholder="一句话介绍你的站点，建议 80 字以内" maxlength="240">
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>自动提取描述</b><span>文章/页面取摘要或正文，分类/作者取简介</span></div>
            <label class="fm-switch">
              <input type="hidden" name="seo_auto_desc" value="0">
              <input type="checkbox" name="seo_auto_desc" value="1" id="in_seo_auto_desc"<?php echo ('1' === $val['seo_auto_desc']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmSeoAutoDescTxt"><?php echo ('1' === $val['seo_auto_desc']) ? '已开启' : '已关闭'; ?></span>
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>自动提取关键词</b><span>文章页用标签，分类/标签/作者页用名称</span></div>
            <label class="fm-switch">
              <input type="hidden" name="seo_auto_keywords" value="0">
              <input type="checkbox" name="seo_auto_keywords" value="1" id="in_seo_auto_keywords"<?php echo ('1' === $val['seo_auto_keywords']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmSeoAutoKeywordsTxt"><?php echo ('1' === $val['seo_auto_keywords']) ? '已开启' : '已关闭'; ?></span>
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>输出 canonical</b><span>告诉搜索引擎当前页面的规范地址</span></div>
            <label class="fm-switch">
              <input type="hidden" name="seo_canonical" value="0">
              <input type="checkbox" name="seo_canonical" value="1" id="in_seo_canonical"<?php echo ('1' === $val['seo_canonical']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmSeoCanonicalTxt"><?php echo ('1' === $val['seo_canonical']) ? '已开启' : '已关闭'; ?></span>
          </div>

          <div class="fm-row">
            <div class="fm-label"><b>Open Graph 标签</b><span>分享到社交平台时显示标题、描述与首图</span></div>
            <label class="fm-switch">
              <input type="hidden" name="seo_og" value="0">
              <input type="checkbox" name="seo_og" value="1" id="in_seo_og"<?php echo ('1' === $val['seo_og']) ? ' checked' : ''; ?>>
              <i></i>
            </label>
            <span class="fm-hint" id="fmSeoOgTxt"><?php echo ('1' === $val['seo_og']) ? '已开启' : '已关闭'; ?></span>
          </div>
        </section>
        </div>

        <div class="fm-submit">
          <button type="submit" class="fm-btn fm-btn-primary" onclick="document.getElementById('fmDo').value='save';return true;">保存设置</button>
          <button type="button" class="fm-btn fm-btn-plain" onclick="return fmReset();">恢复默认</button>
          <span class="fm-hint">保存后前台立即生效，无需清缓存。</span>
        </div>
      </div>

      <div class="fm-preview">
        <h3>实时预览</h3>
        <div class="fm-pv" id="fmPreview" data-bg="<?php echo htmlspecialchars($bg_image_url); ?>"<?php if ('' !== $bg_image_url) { ?> style="background-image:url('<?php echo htmlspecialchars($bg_image_url); ?>');background-size:cover;background-position:center;"<?php } ?>>
          <div class="fm-pv-header">
            <span class="fm-pv-badge"><?php if ('' !== $logo_url) { ?><img src="<?php echo htmlspecialchars($logo_url); ?>" alt=""><?php } else { ?>F<?php } ?></span>
            <span class="fm-pv-title">我的博客</span>
            <span class="fm-pv-search"></span>
          </div>
          <div class="fm-pv-grid">
            <div class="fm-pv-side">
              <span class="fm-pv-avatar"><?php if ('' !== $avatar_url) { ?><img src="<?php echo htmlspecialchars($avatar_url); ?>" alt=""><?php } ?></span>
              <span class="fm-pv-name">作者</span>
              <span class="fm-pv-line"></span>
              <span class="fm-pv-line short"></span>
            </div>
            <div class="fm-pv-post">
              <span class="fm-pv-chip">随笔</span>
              <p class="fm-pv-post-title">在半透明面板后写一点春天</p>
              <span class="fm-pv-line"></span>
              <span class="fm-pv-line short"></span>
            </div>
          </div>
          <div class="fm-pv-foot">
            <span>阅读 <i id="fmPvRead">128</i></span>
            <span>评论 <i>6</i></span>
          </div>
        </div>
        <p class="fm-pv-tip">预览仅示意主色、辅色、底色、背景图与文字色的搭配；透明面板效果请在保存后到前台查看。</p>
      </div>
    </div>
  </form>
</div>
</div>

<script>
(function () {
  var pv = document.getElementById('fmPreview');
  var map = {
    color_accent: '--pv-accent',
    color_accent2: '--pv-accent2',
    color_bg: '--pv-bg',
    color_text: '--pv-text'
  };

  function clampHex(value) {
    return /^#[0-9a-fA-F]{6}$/.test(value) ? value : '';
  }

  function tint(hex) {
    var n = parseInt(hex.slice(1), 16);
    var r = (n >> 16) & 255, g = (n >> 8) & 255, b = n & 255;
    r = Math.round(r + (255 - r) * 0.88);
    g = Math.round(g + (255 - g) * 0.88);
    b = Math.round(b + (255 - b) * 0.88);
    return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
  }

  function paint(key, value) {
    if (!clampHex(value)) {
      return;
    }
    if (map[key]) {
      pv.style.setProperty(map[key], value);
    }
    if (key === 'color_accent') {
      pv.style.setProperty('--pv-weak', tint(value));
    }
  }

  function sync(key, value) {
    var hex = document.getElementById('in_' + key);
    var swatch = document.querySelector('.fm-swatch[data-sync="' + key + '"]');
    if (hex && hex.value.toLowerCase() !== value.toLowerCase()) {
      hex.value = value;
    }
    if (swatch && swatch.value.toLowerCase() !== value.toLowerCase()) {
      swatch.value = value;
    }
    paint(key, value);
  }

  Object.keys(map).forEach(function (key) {
    var input = document.getElementById('in_' + key);
    var swatch = document.querySelector('.fm-swatch[data-sync="' + key + '"]');
    if (input) {
      paint(key, input.value);
      input.addEventListener('input', function () {
        if (clampHex(input.value)) {
          paint(key, input.value);
        }
      });
      input.addEventListener('blur', function () {
        sync(key, clampHex(input.value) || (map[key] && pv.style.getPropertyValue(map[key]).trim()) || '#24455a');
      });
    }
    if (swatch) {
      swatch.addEventListener('input', function () {
        sync(key, swatch.value);
      });
    }
  });

  document.querySelectorAll('.fm-preset').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.fm-preset').forEach(function (b) {
        b.classList.remove('is-active');
      });
      btn.classList.add('is-active');

      sync('color_accent', btn.getAttribute('data-accent'));
      sync('color_accent2', btn.getAttribute('data-accent2'));
      sync('color_bg', btn.getAttribute('data-bg'));
      sync('color_text', btn.getAttribute('data-text'));
    });
  });

  document.querySelectorAll('.fm-range').forEach(function (range) {
    var key = range.getAttribute('data-range');
    var num = document.getElementById('in_' + key);
    range.addEventListener('input', function () {
      if (num) {
        num.value = range.value;
      }
    });
    if (num) {
      num.addEventListener('input', function () {
        range.value = num.value;
      });
    }
  });

  var authorSwitch = document.getElementById('in_author_show');
  var authorTxt = document.getElementById('fmAuthorTxt');
  if (authorSwitch && authorTxt) {
    authorSwitch.addEventListener('change', function () {
      authorTxt.textContent = authorSwitch.checked ? '已显示' : '已隐藏';
    });
  }

  var rainSwitch = document.getElementById('in_rain_show');
  var rainTxt = document.getElementById('fmRainTxt');
  if (rainSwitch && rainTxt) {
    rainSwitch.addEventListener('change', function () {
      rainTxt.textContent = rainSwitch.checked ? '已开启' : '已关闭';
    });
  }

  function bindSwitchText(switchId, textId, onText, offText) {
    var sw = document.getElementById(switchId);
    var txt = document.getElementById(textId);
    if (sw && txt) {
      sw.addEventListener('change', function () {
        txt.textContent = sw.checked ? onText : offText;
      });
    }
  }
  bindSwitchText('in_seo_on', 'fmSeoOnTxt', '已启用', '已关闭');
  bindSwitchText('in_calendar_github', 'fmCalendarGithubTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_auto_desc', 'fmSeoAutoDescTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_auto_keywords', 'fmSeoAutoKeywordsTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_canonical', 'fmSeoCanonicalTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_og', 'fmSeoOgTxt', '已开启', '已关闭');

  var logoFile = document.getElementById('fmLogoFile');
  var logoName = document.getElementById('fmLogoName');
  if (logoFile && logoName) {
    var defaultLogoHint = logoName.textContent;
    logoFile.addEventListener('change', function () {
      var file = logoFile.files && logoFile.files[0];
      if (!file) {
        logoName.textContent = defaultLogoHint;
        return;
      }
      logoName.textContent = file.name + ' · ' + Math.max(1, Math.round(file.size / 1024)) + ' KB';
    });
  }

  var avatarFile = document.getElementById('fmAvatarFile');
  var avatarName = document.getElementById('fmAvatarName');
  if (avatarFile && avatarName) {
    var defaultAvatarHint = avatarName.textContent;
    avatarFile.addEventListener('change', function () {
      var file = avatarFile.files && avatarFile.files[0];
      if (!file) {
        avatarName.textContent = defaultAvatarHint;
        return;
      }
      avatarName.textContent = file.name + ' · ' + Math.max(1, Math.round(file.size / 1024)) + ' KB';
    });
  }

  var bgFile = document.getElementById('fmBgFile');
  var bgName = document.getElementById('fmBgName');
  if (bgFile && bgName) {
    var defaultBgHint = bgName.textContent;
    var bgObjectUrl = '';
    var currentBg = pv.getAttribute('data-bg') || '';
    var releaseBgPreview = function () {
      if (bgObjectUrl) {
        URL.revokeObjectURL(bgObjectUrl);
        bgObjectUrl = '';
      }
      if (currentBg) {
        pv.style.backgroundImage = 'url("' + currentBg + '")';
        pv.style.backgroundSize = 'cover';
        pv.style.backgroundPosition = 'center';
      } else {
        pv.style.backgroundImage = '';
        pv.style.backgroundSize = '';
        pv.style.backgroundPosition = '';
      }
    };
    bgFile.addEventListener('change', function () {
      var file = bgFile.files && bgFile.files[0];
      if (!file) {
        bgName.textContent = defaultBgHint;
        releaseBgPreview();
        return;
      }
      bgName.textContent = file.name + ' · ' + Math.max(1, Math.round(file.size / 1024)) + ' KB';
      releaseBgPreview();
      if (/^image\//.test(file.type)) {
        bgObjectUrl = URL.createObjectURL(file);
        pv.style.backgroundImage = 'url("' + bgObjectUrl + '")';
        pv.style.backgroundSize = 'cover';
        pv.style.backgroundPosition = 'center';
      }
    });
  }
})();

(function () {
  var tabs = document.querySelectorAll('.fm-tab');
  var panels = document.querySelectorAll('.fm-panel');
  if (!tabs.length || !panels.length) {
    return;
  }

  var STORAGE_KEY = 'frosted_theme_tab';

  function activate(name, persist) {
    var matched = false;
    tabs.forEach(function (tab) {
      var on = tab.getAttribute('data-tab') === name;
      tab.classList.toggle('is-active', on);
      tab.setAttribute('aria-selected', on ? 'true' : 'false');
      tab.setAttribute('tabindex', on ? '0' : '-1');
      if (on) {
        matched = true;
      }
    });
    if (!matched) {
      return false;
    }
    panels.forEach(function (panel) {
      panel.classList.toggle('is-active', panel.getAttribute('data-panel') === name);
    });
    if (persist) {
      try {
        localStorage.setItem(STORAGE_KEY, name);
      } catch (e) {}
    }
    return true;
  }

  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function () {
      activate(tab.getAttribute('data-tab'), true);
    });
    tab.addEventListener('keydown', function (e) {
      var step = 0;
      if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
        step = 1;
      } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
        step = -1;
      }
      if (!step) {
        return;
      }
      e.preventDefault();
      var next = tabs[(index + step + tabs.length) % tabs.length];
      activate(next.getAttribute('data-tab'), true);
      next.focus();
    });
  });

  var initial = '';
  if (/(\?|&)(logo|logo_removed|avatar|avatar_removed|bg|bg_removed)=/.test(window.location.search)) {
    initial = 'assets';
  }
  if (!initial) {
    try {
      initial = localStorage.getItem(STORAGE_KEY) || '';
    } catch (e) {}
  }
  if (!initial || !activate(initial, false)) {
    activate('look', false);
  }
})();

function fmReset() {
  if (!confirm('恢复默认配色与面板参数？Logo、作者头像、背景图片、SEO 设置、备案号、备案链接与页脚说明会保留。')) {
    return false;
  }
  document.getElementById('fmDo').value = 'reset';
  document.getElementById('fmForm').submit();
  return false;
}

ActiveLeftMenu('aFrostedTheme');
</script>

<?php
require ZBP_PATH . 'zb_system/admin/admin_footer.php';







