/**
 * Concise 主题前台脚本
 * 页头滚动阴影、回到顶部按钮、背景下雨特效。
 * 采用原生 JS，无第三方依赖。
 */
(function () {
  'use strict';

  var header = document.querySelector('.fr-header');
  var backtop = document.querySelector('.fr-backtop');
  var ticking = false;

  function update() {
    var offset = window.pageYOffset || document.documentElement.scrollTop || 0;

    if (header) {
      header.classList.toggle('is-scrolled', offset > 8);
    }

    if (backtop) {
      var visible = offset > 420;
      backtop.classList.toggle('is-show', visible);
      backtop.setAttribute('aria-hidden', visible ? 'false' : 'true');
      backtop.tabIndex = visible ? 0 : -1;
    }

    ticking = false;
  }

  function onScroll() {
    if (ticking) {
      return;
    }
    ticking = true;
    window.requestAnimationFrame(update);
  }

  if (backtop) {
    backtop.hidden = false;
    backtop.setAttribute('aria-hidden', 'true');
    backtop.tabIndex = -1;

    backtop.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  update();
})();

/**
 * 背景下雨特效：仅当 body 带有 .fr-rain-on（后台「下雨特效」开关）时启动。
 * 在固定画布上绘制斜向雨丝，位于背景图之上、半透明面板之下；
 * 颜色取主题辅色 --fr-accent-2；系统开启「减少动态效果」时自动停用。
 */
(function () {
  'use strict';

  var body = document.body;
  if (!body || !body.classList.contains('fr-rain-on')) {
    return;
  }
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }
  if (!window.requestAnimationFrame) {
    return;
  }

  var canvas = document.createElement('canvas');
  canvas.className = 'fr-rain';
  canvas.setAttribute('aria-hidden', 'true');
  body.appendChild(canvas);
  var ctx = canvas.getContext && canvas.getContext('2d');
  if (!ctx) {
    body.removeChild(canvas);
    return;
  }

  function rainRgb() {
    var hex = '';
    try {
      hex = window.getComputedStyle(document.documentElement).getPropertyValue('--fr-accent-2').trim();
    } catch (e) {
      hex = '';
    }
    var m = /^#([0-9a-f]{6})$/i.exec(hex || '');
    if (!m) {
      return '70,100,122';
    }
    var n = parseInt(m[1], 16);
    return ((n >> 16) & 255) + ',' + ((n >> 8) & 255) + ',' + (n & 255);
  }

  var rgb = rainRgb();
  var wind = 0.18;
  var dpr = 1;
  var width = 0;
  var height = 0;
  var drops = [];

  function randomSpeed() {
    return 520 + Math.random() * 620;
  }

  function makeDrop(initial) {
    return {
      x: Math.random() * (width + height * wind),
      y: initial ? Math.random() * height : -Math.random() * height * 0.6,
      len: 12 + Math.random() * 22,
      speed: randomSpeed(),
      width: Math.random() < 0.75 ? 1 : 1.5,
      alpha: 0.1 + Math.random() * 0.26
    };
  }

  function resize() {
    width = window.innerWidth || document.documentElement.clientWidth || 0;
    height = window.innerHeight || document.documentElement.clientHeight || 0;
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    var count = Math.round(Math.min(170, Math.max(36, (width * height) / 13000)));
    drops = [];
    for (var i = 0; i < count; i++) {
      drops.push(makeDrop(true));
    }
  }

  var last = 0;

  function tick(now) {
    var dt = last ? Math.min(0.05, (now - last) / 1000) : 0.016;
    last = now;

    ctx.clearRect(0, 0, width, height);
    ctx.lineCap = 'round';

    for (var i = 0; i < drops.length; i++) {
      var d = drops[i];
      var fall = d.speed * dt;
      d.y += fall;
      d.x -= fall * wind;

      if (d.y - d.len > height || d.x + d.len < -20) {
        d.y = -d.len - Math.random() * 40;
        d.x = Math.random() * (width + height * wind);
        d.speed = randomSpeed();
      }

      ctx.strokeStyle = 'rgba(' + rgb + ',' + d.alpha.toFixed(3) + ')';
      ctx.lineWidth = d.width;
      ctx.beginPath();
      ctx.moveTo(d.x, d.y);
      ctx.lineTo(d.x + d.len * wind, d.y - d.len);
      ctx.stroke();
    }

    window.requestAnimationFrame(tick);
  }

  var resizeTimer = 0;
  window.addEventListener('resize', function () {
    window.clearTimeout(resizeTimer);
    resizeTimer = window.setTimeout(resize, 150);
  }, { passive: true });

  resize();
  window.requestAnimationFrame(tick);
})();

/**
 * GitHub 风格文章日历：默认滚动到最近一周，并为格子提供自定义悬浮提示。
 */
(function () {
  'use strict';

  var calendars = document.querySelectorAll('[data-fr-heatmap]');
  if (!calendars.length) {
    return;
  }

  Array.prototype.forEach.call(calendars, function (root) {
    var scroller = root.querySelector('.fr-hm-scroll');
    var grid = root.querySelector('.fr-hm-grid');
    var tip = root.querySelector('.fr-hm-tip');
    if (!grid) {
      return;
    }

    if (scroller) {
      scroller.scrollLeft = scroller.scrollWidth;
    }

    if (!tip) {
      return;
    }

    function hideTip() {
      tip.hidden = true;
    }

    function showTip(cell) {
      var date = cell.getAttribute('data-date');
      var count = parseInt(cell.getAttribute('data-count'), 10) || 0;
      if (!date) {
        return;
      }

      tip.textContent = date + (count > 0 ? ' · 发布 ' + count + ' 篇文章' : ' · 没有发布文章');
      tip.hidden = false;

      var rootRect = root.getBoundingClientRect();
      var cellRect = cell.getBoundingClientRect();
      var tipW = tip.offsetWidth;
      var tipH = tip.offsetHeight;
      var left = cellRect.left - rootRect.left + cellRect.width / 2;
      var minLeft = tipW / 2 + 4;
      var maxLeft = rootRect.width - tipW / 2 - 4;
      if (maxLeft < minLeft) {
        minLeft = maxLeft = rootRect.width / 2;
      }
      left = Math.max(minLeft, Math.min(maxLeft, left));

      var top = cellRect.top - rootRect.top - tipH - 6;
      if (top < 0) {
        top = cellRect.bottom - rootRect.top + 6;
      }

      tip.style.left = left + 'px';
      tip.style.top = top + 'px';
    }

    function cellFrom(target) {
      while (target && target !== grid) {
        if (target.classList && target.classList.contains('fr-hm-cell')) {
          return target.classList.contains('is-future') ? null : target;
        }
        target = target.parentNode;
      }
      return null;
    }

    grid.addEventListener('mouseover', function (e) {
      var cell = cellFrom(e.target);
      if (cell) {
        showTip(cell);
      }
    });

    grid.addEventListener('mouseout', function (e) {
      var cell = cellFrom(e.target);
      if (cell && cellFrom(e.relatedTarget) !== cell) {
        hideTip();
      }
    });

    grid.addEventListener('focusin', function (e) {
      var cell = cellFrom(e.target);
      if (cell) {
        showTip(cell);
      }
    });

    grid.addEventListener('focusout', function () {
      hideTip();
    });

    if (scroller) {
      scroller.addEventListener('scroll', hideTip, { passive: true });
      scroller.addEventListener('mouseleave', hideTip);
    }
  });
})();

/**
 * 评论区与图片交互：不使用内联事件属性，统一通过事件委托绑定。
 */
(function () {
  'use strict';

  // 头像加载失败时移除破损图片，保留文字首字/图标兜底。
  document.addEventListener('error', function (e) {
    var img = e.target;
    if (img && img.tagName === 'IMG' && img.getAttribute('data-fr-hide-on-error') === '1' && img.parentNode) {
      img.parentNode.removeChild(img);
    }
  }, true);

  // 评论「回复」按钮：调用 Z-Blog 评论接口并阻止默认跳转。
  document.addEventListener('click', function (e) {
    var target = e.target;
    var reply = target && target.closest ? target.closest('[data-fr-reply]') : null;
    if (!reply) {
      return;
    }
    if (window.zbp && zbp.comment && typeof zbp.comment.reply === 'function') {
      e.preventDefault();
      zbp.comment.reply(reply.getAttribute('data-fr-reply'));
    }
  });

  // 点击验证码图片刷新。
  document.addEventListener('click', function (e) {
    var img = e.target;
    if (img && img.tagName === 'IMG' && img.classList && img.classList.contains('fr-verify-img')) {
      var base = img.getAttribute('data-fr-verify-url') || img.getAttribute('src') || '';
      if (base) {
        img.src = base + ((base.indexOf('?') >= 0) ? '&' : '?') + 'tm=' + Math.random();
      }
    }
  });

  // 评论表单提交：交给 Z-Blog 评论接口处理。
  var form = document.getElementById('frmSumbit');
  if (form) {
    form.addEventListener('submit', function (e) {
      if (window.zbp && zbp.comment && typeof zbp.comment.post === 'function') {
        e.preventDefault();
        zbp.comment.post();
      }
    });
  }
})();