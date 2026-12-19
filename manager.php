<?php
/**
 * Concise 主题设置页
 * 入口：后台 → 外观/主题管理 → 主题设置（左侧菜单同名项）
 *
 * @package concise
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

if (!$zbp->CheckPlugin('Concise')) {
    $zbp->ShowError(48, __FILE__, __LINE__);
    die();
}

$defaults = concise_defaults();
$cfg = $zbp->Config('Concise');
$error = '';
$force_tab = '';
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
function concise_admin_upload_image($file, $prefix, $label, &$error)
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
function concise_admin_upload_logo($file, &$error)
{
    return concise_admin_upload_image($file, 'logo', 'Logo', $error);
}

/**
 * 接收并保存作者头像上传，成功返回相对路径，失败返回空字符串并写入错误。
 *
 * @param array|null $file  $_FILES 中的单文件数组
 * @param string     $error 错误信息
 *
 * @return string
 */
function concise_admin_upload_avatar($file, &$error)
{
    return concise_admin_upload_image($file, 'avatar', '头像', $error);
}

/**
 * 接收并保存背景图片上传，成功返回相对路径，失败返回空字符串并写入错误。
 *
 * @param array|null $file  $_FILES 中的单文件数组
 * @param string     $error 错误信息
 *
 * @return string
 */
function concise_admin_upload_bg($file, &$error)
{
    return concise_admin_upload_image($file, 'bg', '背景', $error);
}

if ('POST' === strtoupper($_SERVER['REQUEST_METHOD'])) {
    CheckIsRefererValid();

    $do = (string) GetVars('do', 'POST');

    if ('friend_check' === $do) {
        $friend_id = (isset($_POST['friend_id']) && !is_array($_POST['friend_id'])) ? (string) $_POST['friend_id'] : '';
        $result = concise_friends_check_item($friend_id);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    if ('friend_check_done' === $do) {
        $now = time();
        $cfg->friends_last_check = (string) $now;
        $cfg->Save();
        $zbp->SaveCache();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => true, 'last_check' => $now, 'time_text' => date('Y-m-d H:i', $now)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ('reset' === $do) {
        // 恢复默认只重置配色与面板参数，保留 Logo、作者头像、背景图片、SEO 设置、备案信息与页脚说明。
        $keep = array('logo', 'brand_mode', 'author_avatar', 'bg_image', 'beian', 'beian_url', 'footer_text', 'friends_data', 'friends_enabled', 'friends_auto_approve', 'friends_check_enabled', 'friends_last_check', 'friends_label', 'friends_intro', 'friends_apply_desc', 'seo_on', 'seo_title_sep', 'seo_keywords', 'seo_description', 'seo_auto_desc', 'seo_auto_keywords', 'seo_canonical', 'seo_og');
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
    } elseif ('friend_add' === $do || 'friend_approve' === $do || 'friend_delete' === $do) {
        $force_tab = 'friends';
        if ('friend_add' === $do) {
            $friend_input = array(
                'name'   => (isset($_POST['friend_name']) && !is_array($_POST['friend_name'])) ? (string) $_POST['friend_name'] : '',
                'url'    => (isset($_POST['friend_url']) && !is_array($_POST['friend_url'])) ? (string) $_POST['friend_url'] : '',
                'desc'   => (isset($_POST['friend_desc']) && !is_array($_POST['friend_desc'])) ? (string) $_POST['friend_desc'] : '',
                'avatar' => (isset($_POST['friend_avatar']) && !is_array($_POST['friend_avatar'])) ? (string) $_POST['friend_avatar'] : '',
            );
            $friend_error = '';
            $friend_fields = concise_friends_validate($friend_input, $friend_error);
            if ($friend_fields === false) {
                $error = $friend_error;
            } elseif (concise_friends_exists($friend_fields['url'])) {
                $error = '该网站已经存在，无需重复添加。';
            } else {
                concise_friends_add($friend_fields, 'approved');
                header('Location: manager.php?friend_added=1');
                exit;
            }
        } elseif ('friend_approve' === $do) {
            $friend_id = (isset($_POST['friend_id']) && !is_array($_POST['friend_id'])) ? (string) $_POST['friend_id'] : '';
            if ($friend_id !== '' && concise_friends_set_status($friend_id, 'approved')) {
                header('Location: manager.php?friend_approved=1');
                exit;
            }
            $error = '没有找到对应的待审核申请。';
        } else {
            $friend_id = (isset($_POST['friend_id']) && !is_array($_POST['friend_id'])) ? (string) $_POST['friend_id'] : '';
            if ($friend_id !== '' && concise_friends_delete($friend_id)) {
                header('Location: manager.php?friend_deleted=1');
                exit;
            }
            $error = '没有找到要删除的友情链接。';
        }
    } elseif ('upload_logo' === $do) {
        $uploadError = '';
        $uploaded = concise_admin_upload_logo(isset($_FILES['logo_file']) ? $_FILES['logo_file'] : null, $uploadError);

        if ($uploaded === '') {
            $error = $uploadError;
        } else {
            $oldLogo = (string) $cfg->logo;
            $cfg->logo = $uploaded;
            $cfg->Save();
            concise_logo_delete($oldLogo);
            $zbp->SaveCache();
            header('Location: manager.php?logo=1');
            exit;
        }
    } elseif ('remove_logo' === $do) {
        concise_logo_delete();
        $cfg->logo = '';
        $cfg->Save();
        $zbp->SaveCache();
        header('Location: manager.php?logo_removed=1');
        exit;
    } elseif ('upload_avatar' === $do) {
        $uploadError = '';
        $uploaded = concise_admin_upload_avatar(isset($_FILES['avatar_file']) ? $_FILES['avatar_file'] : null, $uploadError);

        if ($uploaded === '') {
            $error = $uploadError;
        } else {
            $oldAvatar = (string) $cfg->author_avatar;
            $cfg->author_avatar = $uploaded;
            $cfg->Save();
            concise_author_avatar_delete($oldAvatar);
            $zbp->SaveCache();
            header('Location: manager.php?avatar=1');
            exit;
        }
    } elseif ('remove_avatar' === $do) {
        concise_author_avatar_delete();
        $cfg->author_avatar = '';
        $cfg->Save();
        $zbp->SaveCache();
        header('Location: manager.php?avatar_removed=1');
        exit;
    } elseif ('upload_bg' === $do) {
        $uploadError = '';
        $uploaded = concise_admin_upload_bg(isset($_FILES['bg_file']) ? $_FILES['bg_file'] : null, $uploadError);

        if ($uploaded === '') {
            $error = $uploadError;
        } else {
            $oldBg = (string) $cfg->bg_image;
            $cfg->bg_image = $uploaded;
            $cfg->Save();
            concise_bg_image_delete($oldBg);
            $zbp->SaveCache();
            header('Location: manager.php?bg=1');
            exit;
        }
    } elseif ('remove_bg' === $do) {
        concise_bg_image_delete();
        $cfg->bg_image = '';
        $cfg->Save();
        $zbp->SaveCache();
        header('Location: manager.php?bg_removed=1');
        exit;
    } else {
        foreach ($defaults as $key => $value) {
            if ('logo' === $key || 'author_avatar' === $key || 'bg_image' === $key || 'friends_data' === $key || 'friends_last_check' === $key) {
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
                || 'friends_enabled' === $key || 'friends_auto_approve' === $key || 'friends_check_enabled' === $key
                || 'seo_on' === $key || 'seo_auto_desc' === $key || 'seo_auto_keywords' === $key
                || 'seo_canonical' === $key || 'seo_og' === $key) {
                $input = ('1' === $input) ? '1' : '0';
            } elseif ('brand_mode' === $key) {
                $input = in_array($input, array('logo', 'title', 'both'), true) ? $input : $value;
            } elseif ('seo_title_sep' === $key) {
                $input = preg_replace('/[\r\n\t]+/', ' ', strip_tags($raw));
                if (trim($input) === '') {
                    $input = $value;
                } elseif (function_exists('mb_substr')) {
                    $input = mb_substr($input, 0, 8, 'UTF-8');
                } else {
                    $input = substr($input, 0, 8);
                }
            } elseif ('friends_intro' === $key || 'friends_apply_desc' === $key) {
                $input = trim(strip_tags($raw));
                $input = preg_replace("/\r\n?/", "\n", $input);
                $input = preg_replace("/\n{3,}/", "\n\n", $input);
                if (function_exists('mb_substr')) {
                    $input = mb_substr($input, 0, 300, 'UTF-8');
                } else {
                    $input = substr($input, 0, 300);
                }
            } elseif ('friends_label' === $key) {
                $input = trim(strip_tags($input));
                if (function_exists('mb_substr')) {
                    $input = mb_substr($input, 0, 20, 'UTF-8');
                } else {
                    $input = substr($input, 0, 20);
                }
            } elseif ('seo_keywords' === $key) {
                $input = concise_join_keywords(array(trim(strip_tags($input))));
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
$val['brand_mode'] = concise_opt('brand_mode');
$logo_url = concise_logo_url();
$avatar_url = concise_author_avatar_url();
$bg_image_url = concise_bg_image_url();
$founder = concise_author();
$founder_name = $founder ? $founder->StaticName : $zbp->name;
$friends_all = concise_friends_load();
$friends_pending = array();
$friends_approved = array();
foreach ($friends_all as $friend_item) {
    if ('approved' === $friend_item['status']) {
        $friends_approved[] = $friend_item;
    } else {
        $friends_pending[] = $friend_item;
    }
}
$friends_last_check = (int) concise_opt('friends_last_check');
$friends_check_due = concise_friends_check_enabled() && count($friends_approved) > 0 && (time() - $friends_last_check >= 7 * 86400);
$friends_last_check_text = ($friends_last_check > 0) ? ('上次检测：' . date('Y-m-d H:i', $friends_last_check)) : '';
$friend_check_labels = array('ok' => '正常', 'missing' => '未检测到本站链接', 'error' => '检测失败');

$fields = array(
    'color_accent'  => array('主色', '按钮、链接、分类标签、强调元素'),
    'color_accent2' => array('辅色', '次要按钮、标签与悬停态'),
    'color_bg'      => array('页面底色', '半透明面板背后的衬色'),
    'color_text'    => array('文字颜色', '标题与正文的基础色'),
);

require ZBP_PATH . 'zb_system/admin/admin_header.php';
require ZBP_PATH . 'zb_system/admin/admin_top.php';
?>
<link rel="stylesheet" href="<?php echo concise_esc($zbp->host . 'zb_users/theme/Concise/style/admin.css?v=1.0.16'); ?>">

<div id="divMain" class="fm-page">
<div id="fmPage"<?php echo ('' !== $force_tab) ? ' data-initial-tab="' . concise_esc($force_tab) . '"' : ''; ?> data-friend-check-due="<?php echo $friends_check_due ? '1' : '0'; ?>">
  <div class="fm-head">
    <h1>Concise 主题设置 <span class="fm-version">V<?php echo concise_esc(CONCISE_VERSION); ?></span></h1>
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
  if (isset($_GET['friend_added'])) {
      $zbp->ShowHint('good', '友情链接已添加并显示在前台');
  }
  if (isset($_GET['friend_approved'])) {
      $zbp->ShowHint('good', '友情链接申请已通过审核');
  }
  if (isset($_GET['friend_deleted'])) {
      $zbp->ShowHint('good', '友情链接已删除');
  }
  ?>

  <form method="post" id="fmForm" autocomplete="off" enctype="multipart/form-data">
    <input type="hidden" name="csrfToken" value="<?php echo $zbp->GetCSRFToken(); ?>">
    <input type="hidden" name="do" value="save" id="fmDo">
    <input type="hidden" name="friend_id" value="" id="fmFriendId">

    <div class="fm-grid">
      <div>
        <div class="fm-tabbar" role="tablist" aria-label="设置分类">
          <button type="button" class="fm-tab is-active" role="tab" id="fmTabAssets" aria-selected="true" aria-controls="fmPanelAssets" data-tab="assets">Logo 与背景</button>
          <button type="button" class="fm-tab" role="tab" id="fmTabLook" aria-selected="false" aria-controls="fmPanelLook" data-tab="look">配色与面板</button>
          <button type="button" class="fm-tab" role="tab" id="fmTabLayout" aria-selected="false" aria-controls="fmPanelLayout" data-tab="layout">布局与页脚</button>
          <button type="button" class="fm-tab" role="tab" id="fmTabSeo" aria-selected="false" aria-controls="fmPanelSeo" data-tab="seo">SEO 设置</button>
          <button type="button" class="fm-tab" role="tab" id="fmTabFriends" aria-selected="false" aria-controls="fmPanelFriends" data-tab="friends">友情链接<?php echo count($friends_pending) > 0 ? '（' . count($friends_pending) . '）' : ''; ?></button>
        </div>

        <div class="fm-panel is-active" id="fmPanelAssets" role="tabpanel" aria-labelledby="fmTabAssets" data-panel="assets">
        <section class="fm-card">
          <h2>站点 Logo</h2>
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
          <div class="fm-row fm-row-brand-mode">
            <div class="fm-label" id="fmBrandModeLabel"><b>页头品牌展示</b><span>自由选择页头显示 Logo、站点标题，或两者同时显示；未上传 Logo 时用站点首字徽标代替</span></div>
            <div class="fm-modes" role="radiogroup" aria-labelledby="fmBrandModeLabel">
              <label class="fm-mode"><input type="radio" name="brand_mode" value="logo"<?php echo ('logo' === $val['brand_mode']) ? ' checked' : ''; ?>><span>仅 Logo</span></label>
              <label class="fm-mode"><input type="radio" name="brand_mode" value="title"<?php echo ('title' === $val['brand_mode']) ? ' checked' : ''; ?>><span>仅标题</span></label>
              <label class="fm-mode"><input type="radio" name="brand_mode" value="both"<?php echo ('both' === $val['brand_mode']) ? ' checked' : ''; ?>><span>Logo + 标题</span></label>
            </div>
          </div>
        </section>

        <section class="fm-card">
          <h2>作者头像</h2>
          <p class="fm-sub">显示在左侧作者名片的圆形头像，上传后立即替换。支持 PNG / JPG / WebP / GIF，2 MB 以内；建议上传 200 × 200 px 以上的正方形图片，非正方形会自动裁切居中显示。移除后恢复为站点创始人（ID 1）的头像。</p>
          <div class="fm-avatar-row">
            <div class="fm-avatar-preview<?php echo ('' !== $avatar_url) ? ' has-avatar' : ''; ?>">
              <?php if ('' !== $avatar_url) { ?>
              <img src="<?php echo htmlspecialchars($avatar_url); ?>" alt="当前作者头像">
              <?php } else { ?>
              <span aria-hidden="true"><?php echo concise_esc(concise_initial($founder_name)); ?></span>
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
          <h2>背景图片与下雨特效</h2>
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

        <div class="fm-panel" id="fmPanelLook" role="tabpanel" aria-labelledby="fmTabLook" data-panel="look">
        <section class="fm-card">
          <h2>配色与面板</h2>
          <p class="fm-sub">统一管理默认配色、主题颜色与透明面板参数；颜色会写入 CSS 变量，深浅底与标签底色由主色自动派生。</p>

          <div class="fm-block">
            <h3 class="fm-block-title">默认配色</h3>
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
            <h3 class="fm-block-title">主题颜色</h3>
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
            <h3 class="fm-block-title">透明面板与圆角</h3>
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
          <h2>作者名片与页脚</h2>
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
          <h2>侧栏日历</h2>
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
          <h2>SEO 设置</h2>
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

        <div class="fm-panel" id="fmPanelFriends" role="tabpanel" aria-labelledby="fmTabFriends" data-panel="friends">
        <section class="fm-card">
          <h2>功能开关</h2>
          <p class="fm-sub">控制前台友情链接入口、自动审核与每周检测；关闭启用开关后前台入口和页面会隐藏，已有数据仍会保留。</p>
          <div class="fm-friend-switches">
            <div class="fm-friend-switch-item">
              <div class="fm-friend-switch-top">
                <b>启用友情链接</b>
                <span class="fm-friend-switch-state" id="fmFriendsEnabledTxt"><?php echo ('1' === $val['friends_enabled']) ? '已启用' : '已关闭'; ?></span>
                <label class="fm-switch">
                  <input type="hidden" name="friends_enabled" value="0">
                  <input type="checkbox" name="friends_enabled" value="1" id="in_friends_enabled"<?php echo ('1' === $val['friends_enabled']) ? ' checked' : ''; ?>>
                  <i></i>
                </label>
              </div>
              <span class="fm-friend-switch-desc">关闭后前台入口隐藏，访问 /links 跳回首页</span>
            </div>
            <div class="fm-friend-switch-item">
              <div class="fm-friend-switch-top">
                <b>自动审核</b>
                <span class="fm-friend-switch-state" id="fmFriendsAutoApproveTxt"><?php echo ('1' === $val['friends_auto_approve']) ? '已开启' : '已关闭'; ?></span>
                <label class="fm-switch">
                  <input type="hidden" name="friends_auto_approve" value="0">
                  <input type="checkbox" name="friends_auto_approve" value="1" id="in_friends_auto_approve"<?php echo ('1' === $val['friends_auto_approve']) ? ' checked' : ''; ?>>
                  <i></i>
                </label>
              </div>
              <span class="fm-friend-switch-desc">对方页面包含本站链接时自动通过审核</span>
            </div>
            <div class="fm-friend-switch-item">
              <div class="fm-friend-switch-top">
                <b>每周自动检测</b>
                <span class="fm-friend-switch-state" id="fmFriendsCheckTxt"><?php echo ('1' === $val['friends_check_enabled']) ? '已开启' : '已关闭'; ?></span>
                <label class="fm-switch">
                  <input type="hidden" name="friends_check_enabled" value="0">
                  <input type="checkbox" name="friends_check_enabled" value="1" id="in_friends_check_enabled"<?php echo ('1' === $val['friends_check_enabled']) ? ' checked' : ''; ?>>
                  <i></i>
                </label>
              </div>
              <span class="fm-friend-switch-desc">每周自动检测友链是否保留本站链接</span>
            </div>
          </div>
        </section>

        <section class="fm-card">
          <h2>页面文字</h2>
          <p class="fm-sub">自定义前台页面显示的名称、介绍文字和申请说明，留空则使用默认文案；文字支持换行，仅保存纯文本。</p>
          <div class="fm-friend-form">
            <div class="fm-friend-field">
              <label for="fmFriendsLabel">前台名称</label>
              <input class="fm-text" type="text" id="fmFriendsLabel" name="friends_label" maxlength="20" value="<?php echo concise_esc($val['friends_label']); ?>" placeholder="朋友">
            </div>
            <div class="fm-friend-field fm-friend-field-full">
              <label for="fmFriendsIntro">页面介绍</label>
              <textarea class="fm-text" id="fmFriendsIntro" name="friends_intro" rows="2" placeholder="<?php echo concise_esc(concise_friends_intro()); ?>"><?php echo concise_esc($val['friends_intro']); ?></textarea>
            </div>
            <div class="fm-friend-field fm-friend-field-full">
              <label for="fmFriendsApplyDesc">申请说明</label>
              <textarea class="fm-text" id="fmFriendsApplyDesc" name="friends_apply_desc" rows="2" placeholder="<?php echo concise_esc(concise_friends_apply_desc()); ?>"><?php echo concise_esc($val['friends_apply_desc']); ?></textarea>
            </div>
          </div>
          <p><button type="submit" class="fm-btn fm-btn-primary" onclick="document.getElementById('fmDo').value='save';document.getElementById('fmFriendId').value='';return true;">保存页面文字</button></p>
        </section>

        <section class="fm-card">
          <h2>添加友情链接</h2>
          <p class="fm-sub">站长可直接添加已审核通过的友情链接，保存后立即显示在前台页面。网站地址和头像地址均支持 http:// 或 https:// 链接。</p>
          <div class="fm-friend-form">
            <div class="fm-friend-field">
              <label for="fmFriendName">网站名称<span class="fm-req">*</span></label>
              <input class="fm-text" type="text" id="fmFriendName" name="friend_name" maxlength="60" placeholder="例如：knmo 的博客">
            </div>
            <div class="fm-friend-field">
              <label for="fmFriendUrl">网站地址<span class="fm-req">*</span></label>
              <input class="fm-text" type="text" id="fmFriendUrl" name="friend_url" maxlength="300" placeholder="https://example.com">
            </div>
            <div class="fm-friend-field">
              <label for="fmFriendDesc">网站介绍</label>
              <input class="fm-text" type="text" id="fmFriendDesc" name="friend_desc" maxlength="200" placeholder="一句话介绍这个网站">
            </div>
            <div class="fm-friend-field">
              <label for="fmFriendAvatar">头像地址</label>
              <input class="fm-text" type="text" id="fmFriendAvatar" name="friend_avatar" maxlength="500" placeholder="https://example.com/avatar.png（选填）">
            </div>
          </div>
          <p><button type="submit" class="fm-btn fm-btn-primary" onclick="document.getElementById('fmDo').value='friend_add';document.getElementById('fmFriendId').value='';return true;">添加友情链接</button></p>
        </section>

        <section class="fm-card">
          <h2>待审核申请<?php echo count($friends_pending) > 0 ? '（' . count($friends_pending) . '）' : ''; ?></h2>
          <p class="fm-sub">访客在前台页面提交的申请会出现在这里，审核通过后才会公开显示。</p>
          <?php if (count($friends_pending) === 0) { ?>
          <p class="fm-friend-empty">暂无待审核申请。</p>
          <?php } else { ?>
          <ul class="fm-friend-list">
            <?php foreach ($friends_pending as $friend) { ?>
            <li class="fm-friend-item">
              <span class="fm-friend-avatar">
                <span aria-hidden="true"><?php echo concise_esc(concise_initial($friend['name'])); ?></span>
                <?php if ('' !== $friend['avatar']) { ?>
                <img src="<?php echo htmlspecialchars($friend['avatar']); ?>" alt="" loading="lazy" data-fr-hide-on-error="1">
                <?php } ?>
              </span>
              <div class="fm-friend-main">
                <b><a href="<?php echo htmlspecialchars($friend['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo concise_esc($friend['name']); ?></a></b>
                <span class="fm-friend-url"><?php echo concise_esc($friend['url']); ?></span>
                <?php if ('' !== $friend['desc']) { ?><span class="fm-friend-desc"><?php echo concise_esc($friend['desc']); ?></span><?php } ?>
                <?php if (!empty($friend['backlink'])) { ?><span class="fm-friend-url">友链页面：<?php echo concise_esc($friend['backlink']); ?></span><?php } ?>
                <?php if ($friend['time'] > 0) { ?><span class="fm-friend-time">提交于 <?php echo date('Y-m-d H:i', $friend['time']); ?></span><?php } ?>
              </div>
              <div class="fm-friend-actions">
                <button type="submit" class="fm-btn fm-btn-primary fm-btn-sm" onclick="document.getElementById('fmDo').value='friend_approve';document.getElementById('fmFriendId').value='<?php echo concise_esc($friend['id']); ?>';return true;">通过</button>
                <button type="submit" class="fm-btn fm-btn-plain fm-btn-sm" onclick="return fmFriendAction('friend_delete','<?php echo concise_esc($friend['id']); ?>');">删除</button>
              </div>
            </li>
            <?php } ?>
          </ul>
          <?php } ?>
        </section>

        <section class="fm-card">
          <div class="fm-friend-head">
            <div>
              <h2>已收录的友情链接<?php echo count($friends_approved) > 0 ? '（' . count($friends_approved) . '）' : ''; ?></h2>
              <p class="fm-sub">以下友情链接正在前台显示；可手动检测对方页面是否仍保留本站链接，检测结果仅作提醒，不会自动删除。</p>
            </div>
            <?php if (count($friends_approved) > 0) { ?>
            <button type="button" class="fm-btn fm-btn-plain fm-btn-sm" id="fmFriendCheckAll">立即检测</button>
            <?php } ?>
          </div>
          <p class="fm-hint" id="fmFriendCheckMsg" aria-live="polite"><?php echo concise_esc($friends_last_check_text); ?></p>
          <?php if (count($friends_approved) === 0) { ?>
          <p class="fm-friend-empty">还没有已收录的友情链接。</p>
          <?php } else { ?>
          <ul class="fm-friend-list">
            <?php foreach ($friends_approved as $friend) { ?>
            <?php
            $check_status = $friend['check_status'];
            $check_label = isset($friend_check_labels[$check_status]) ? $friend_check_labels[$check_status] : '未检测';
            $check_class = ('' !== $check_status) ? ' is-' . $check_status : '';
            ?>
            <li class="fm-friend-item" data-friend-id="<?php echo concise_esc($friend['id']); ?>" data-friend-name="<?php echo concise_esc($friend['name']); ?>">
              <span class="fm-friend-avatar">
                <span aria-hidden="true"><?php echo concise_esc(concise_initial($friend['name'])); ?></span>
                <?php if ('' !== $friend['avatar']) { ?>
                <img src="<?php echo htmlspecialchars($friend['avatar']); ?>" alt="" loading="lazy" data-fr-hide-on-error="1">
                <?php } ?>
              </span>
              <div class="fm-friend-main">
                <b><a href="<?php echo htmlspecialchars($friend['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo concise_esc($friend['name']); ?></a></b>
                <span class="fm-friend-url"><?php echo concise_esc($friend['url']); ?></span>
                <?php if ('' !== $friend['desc']) { ?><span class="fm-friend-desc"><?php echo concise_esc($friend['desc']); ?></span><?php } ?>
                <?php if (!empty($friend['backlink'])) { ?><span class="fm-friend-url">友链页面：<?php echo concise_esc($friend['backlink']); ?></span><?php } ?>
                <span class="fm-friend-check-line">
                  <span class="fm-friend-status<?php echo $check_class; ?>" data-friend-status title="<?php echo concise_esc($friend['check_url']); ?>"><?php echo concise_esc($check_label); ?></span>
                  <span class="fm-friend-time" data-friend-checktime><?php echo ($friend['check_time'] > 0) ? ('检测于 ' . date('Y-m-d H:i', $friend['check_time'])) : '尚未检测'; ?></span>
                  <span class="fm-friend-time" data-friend-checkmsg><?php echo concise_esc($friend['check_message']); ?></span>
                </span>
              </div>
              <div class="fm-friend-actions">
                <button type="button" class="fm-btn fm-btn-plain fm-btn-sm" data-friend-check-one="<?php echo concise_esc($friend['id']); ?>">检测</button>
                <button type="submit" class="fm-btn fm-btn-plain fm-btn-sm" onclick="return fmFriendAction('friend_delete','<?php echo concise_esc($friend['id']); ?>');">删除</button>
              </div>
            </li>
            <?php } ?>
          </ul>
          <?php } ?>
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
  bindSwitchText('in_friends_enabled', 'fmFriendsEnabledTxt', '已启用', '已关闭');
  bindSwitchText('in_friends_auto_approve', 'fmFriendsAutoApproveTxt', '已开启', '已关闭');
  bindSwitchText('in_friends_check_enabled', 'fmFriendsCheckTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_on', 'fmSeoOnTxt', '已启用', '已关闭');
  bindSwitchText('in_calendar_github', 'fmCalendarGithubTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_auto_desc', 'fmSeoAutoDescTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_auto_keywords', 'fmSeoAutoKeywordsTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_canonical', 'fmSeoCanonicalTxt', '已开启', '已关闭');
  bindSwitchText('in_seo_og', 'fmSeoOgTxt', '已开启', '已关闭');

  var brandModes = document.querySelectorAll('input[name="brand_mode"]');
  var pvBadge = document.querySelector('.fm-pv-badge');
  var pvTitle = document.querySelector('.fm-pv-title');
  if (brandModes.length && pvTitle) {
    var syncPvBrand = function () {
      var mode = 'both';
      brandModes.forEach(function (radio) {
        if (radio.checked) {
          mode = radio.value;
        }
      });
      if (pvBadge) {
        pvBadge.style.display = (mode === 'title') ? 'none' : '';
      }
      pvTitle.style.display = (mode === 'logo') ? 'none' : '';
    };
    brandModes.forEach(function (radio) {
      radio.addEventListener('change', syncPvBrand);
    });
    syncPvBrand();
  }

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

  var STORAGE_KEY = 'concise_theme_tab_v2';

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

  var initial = document.getElementById('fmPage').getAttribute('data-initial-tab') || '';
  if (!initial && /(\?|&)(logo|logo_removed|avatar|avatar_removed|bg|bg_removed)=/.test(window.location.search)) {
    initial = 'assets';
  }
  if (!initial && /(\?|&)(friend_added|friend_approved|friend_deleted)=/.test(window.location.search)) {
    initial = 'friends';
  }
  if (!initial) {
    try {
      initial = localStorage.getItem(STORAGE_KEY) || '';
    } catch (e) {}
  }
  if (!initial || !activate(initial, false)) {
    activate('assets', false);
  }
})();

(function () {
  var page = document.getElementById('fmPage');
  var tokenInput = document.querySelector('#fmForm input[name="csrfToken"]');
  if (!page || !tokenInput) {
    return;
  }
  var checkAllBtn = document.getElementById('fmFriendCheckAll');
  var msg = document.getElementById('fmFriendCheckMsg');
  var token = tokenInput.value;
  var running = false;
  var statusText = { ok: '正常', missing: '未检测到本站链接', error: '检测失败' };

  function setMsg(text) {
    if (msg) {
      msg.textContent = text || '';
    }
  }

  function updateItem(data) {
    var item = document.querySelector('.fm-friend-item[data-friend-id="' + data.id + '"]');
    if (!item) {
      return;
    }
    var st = item.querySelector('[data-friend-status]');
    if (st) {
      st.textContent = statusText[data.status] || '未检测';
      st.className = 'fm-friend-status' + (data.status ? ' is-' + data.status : '');
      if (data.url) {
        st.title = data.url;
      }
    }
    var tm = item.querySelector('[data-friend-checktime]');
    if (tm && data.time_text) {
      tm.textContent = '检测于 ' + data.time_text;
    }
    var cm = item.querySelector('[data-friend-checkmsg]');
    if (cm) {
      cm.textContent = data.check_message || '';
    }
  }

  function postAction(doName, friendId) {
    var body = new URLSearchParams();
    body.append('do', doName);
    body.append('csrfToken', token);
    if (friendId) {
      body.append('friend_id', friendId);
    }
    return fetch('manager.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body.toString()
    }).then(function (resp) {
      return resp.text();
    }).then(function (text) {
      try {
        return JSON.parse(text);
      } catch (e) {
        throw new Error('返回数据无效');
      }
    });
  }

  function checkOne(item) {
    var id = item.getAttribute('data-friend-id');
    var name = item.getAttribute('data-friend-name') || '';
    if (!id) {
      return Promise.resolve({ ok: false, status: 'error' });
    }
    return postAction('friend_check', id).then(function (res) {
      if (res && res.ok) {
        updateItem(res);
        return res;
      }
      throw new Error((res && res.message) || '检测失败');
    }).catch(function (err) {
      if (name) {
        setMsg('“' + name + '”检测失败：' + (err && err.message ? err.message : '网络异常'));
      }
      return { ok: false, status: 'error' };
    });
  }

  function runCheck(items, mode) {
    if (running || !items.length) {
      return;
    }
    running = true;
    if (checkAllBtn) {
      checkAllBtn.disabled = true;
    }
    var stats = { ok: 0, missing: 0, error: 0 };
    var index = 0;
    var next = function () {
      if (index >= items.length) {
        running = false;
        if (checkAllBtn) {
          checkAllBtn.disabled = false;
        }
        postAction('friend_check_done', '').catch(function () {});
        setMsg('检测完成：正常 ' + stats.ok + '，未检测到本站链接 ' + stats.missing + '，检测失败 ' + stats.error);
        return;
      }
      var item = items[index];
      var name = item.getAttribute('data-friend-name') || '';
      setMsg((mode === 'auto' ? '每周自动检测中：' : '正在检测：') + (index + 1) + ' / ' + items.length + '（' + name + '）');
      checkOne(item).then(function (res) {
        if (res && res.ok) {
          if (res.status === 'ok') {
            stats.ok++;
          } else if (res.status === 'missing') {
            stats.missing++;
          } else {
            stats.error++;
          }
        } else {
          stats.error++;
        }
        index++;
        next();
      });
    };
    next();
  }

  var approvedItems = Array.prototype.slice.call(document.querySelectorAll('.fm-friend-item[data-friend-id]'));
  if (checkAllBtn) {
    checkAllBtn.addEventListener('click', function () {
      runCheck(approvedItems, 'manual');
    });
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-friend-check-one]'), function (btn) {
    btn.addEventListener('click', function () {
      if (running) {
        return;
      }
      var id = btn.getAttribute('data-friend-check-one');
      var item = document.querySelector('.fm-friend-item[data-friend-id="' + id + '"]');
      if (!item) {
        return;
      }
      running = true;
      var name = item.getAttribute('data-friend-name') || '';
      setMsg('正在检测（' + name + '）…');
      checkOne(item).then(function (res) {
        running = false;
        if (res && res.ok) {
          setMsg('检测完成：' + (statusText[res.status] || '未知'));
        }
      });
    });
  });
  if (page.getAttribute('data-friend-check-due') === '1' && approvedItems.length) {
    setTimeout(function () {
      runCheck(approvedItems, 'auto');
    }, 400);
  }
})();

function fmFriendAction(doName, id) {
  if (!confirm('确定删除这个友情链接吗？')) {
    return false;
  }
  document.getElementById('fmDo').value = doName;
  document.getElementById('fmFriendId').value = id;
  return true;
}

function fmReset() {
  if (!confirm('恢复默认配色与面板参数？Logo、作者头像、背景图片、SEO 设置、备案号、备案链接与页脚说明会保留。')) {
    return false;
  }
  document.getElementById('fmDo').value = 'reset';
  document.getElementById('fmForm').submit();
  return false;
}

ActiveTopMenu('topmenu_concise');
</script>

<?php
require ZBP_PATH . 'zb_system/admin/admin_footer.php';







