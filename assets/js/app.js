/* Smart Dustbin — frontend application */
(function () {
  'use strict';

  var BASE = window.BASE_URL || '';
  var POLL_MS = 3000;       // status, alerts, history, analytics
  var FAST_POLL_MS = 1500;  // dashboard (drives the live sorter animation)

  /* ---------------- Helpers ---------------- */
  function api(url, opts) {
    opts = opts || {};
    opts.credentials = 'same-origin';
    opts.headers = Object.assign({ 'Accept': 'application/json' }, opts.headers || {});
    if (opts.body && !(opts.body instanceof FormData) && typeof opts.body === 'object') {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(opts.body);
    }
    return fetch(BASE + url, opts).then(function (res) {
      return res.json().catch(function () { return Promise.reject(new Error('Invalid server response')); })
        .then(function (data) {
          if (res.status === 401 && data.redirect) {
            window.location.href = data.redirect;
          }
          if (!res.ok) {
            var err = new Error(data.error || 'Request failed');
            err.data = data;
            throw err;
          }
          return data;
        });
    });
  }

  function $(id) { return document.getElementById(id); }
  function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function setText(id, text) { var el = $(id); if (el) el.textContent = text; }
  function on(name, fn) { document.addEventListener(name, function (e) { fn(e.detail); }); }
  function emit(name, detail) { document.dispatchEvent(new CustomEvent(name, { detail: detail })); }
  function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : ''; }
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function cssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  }

  function svg(paths) {
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + '</svg>';
  }

  var ICONS = {
    critical: svg('<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>'),
    warning:  svg('<circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>'),
    system:   svg('<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/>'),
    info:     svg('<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>'),
    check:    svg('<path d="M20 6 9 17l-5-5"/>'),
    x:        svg('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>'),
    trash:    svg('<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/>'),
    droplet:  svg('<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/>'),
    box:      svg('<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.29 7 12 12l8.71-5"/><path d="M12 22V12"/>')
  };

  // Count a number up/down to its new value
  function countTo(id, to) {
    var el = $(id);
    if (!el) return;
    var from = parseInt(el.textContent, 10);
    if (isNaN(from) || from === to || reduceMotion) { el.textContent = to; return; }
    var start = performance.now(), dur = 600;
    (function step(now) {
      var p = Math.min(1, (now - start) / dur);
      el.textContent = Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(step);
    })(start);
  }

  function flash(el) {
    if (!el) return;
    el.classList.remove('flash');
    void el.offsetWidth;
    el.classList.add('flash');
  }

  /* ---------------- Theme ---------------- */
  function savedTheme() {
    try { return localStorage.getItem('sd-theme') || 'system'; } catch (e) { return 'system'; }
  }

  function applyTheme(mode) {
    var dark = mode === 'dark' ||
      (mode === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    try { localStorage.setItem('sd-theme', mode); } catch (e) {}
    $$('[data-theme-option]').forEach(function (el) {
      el.classList.toggle('active', el.dataset.themeOption === mode);
    });
    emit('themechange');
  }

  function initTheme() {
    var btn = $('btn-theme');
    if (btn) btn.addEventListener('click', function () {
      applyTheme(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
    });
    $$('[data-theme-option]').forEach(function (el) {
      el.addEventListener('click', function () { applyTheme(el.dataset.themeOption); });
    });
    if (window.matchMedia) {
      var mq = window.matchMedia('(prefers-color-scheme: dark)');
      var onChange = function () { if (savedTheme() === 'system') applyTheme('system'); };
      if (mq.addEventListener) mq.addEventListener('change', onChange); else if (mq.addListener) mq.addListener(onChange);
    }
    applyTheme(savedTheme());
  }

  /* ---------------- Ripple (app-like touch feedback) ---------------- */
  function initRipple() {
    if (reduceMotion) return;
    document.addEventListener('pointerdown', function (e) {
      var host = e.target.closest('.nav-link, .btn, .seg-btn, .chip, .bell-item');
      if (!host) return;
      var r = host.getBoundingClientRect();
      var size = Math.max(r.width, r.height) * 2;
      var dot = document.createElement('span');
      dot.className = 'ripple';
      dot.style.width = dot.style.height = size + 'px';
      dot.style.left = (e.clientX - r.left - size / 2) + 'px';
      dot.style.top = (e.clientY - r.top - size / 2) + 'px';
      host.appendChild(dot);
      setTimeout(function () { dot.remove(); }, 600);
    });
  }

  /* ---------------- Toasts ---------------- */
  var TOAST_TITLES = { critical: 'Bin full', warning: 'Almost full', system: 'Device', info: 'Update' };

  function toast(type, message, title) {
    var box = $('toasts');
    if (!box) return;
    type = ICONS[type] ? type : 'info';
    var el = document.createElement('div');
    el.className = 'toast type-' + type;
    el.setAttribute('role', 'status');
    el.innerHTML = '<span class="toast-ico">' + ICONS[type] + '</span>' +
      '<div class="toast-body"><strong>' + esc(title || TOAST_TITLES[type]) + '</strong><span>' + esc(message) + '</span></div>' +
      '<button type="button" class="icon-btn" aria-label="Dismiss">' + ICONS.x + '</button>';
    var close = function () {
      el.classList.add('out');
      setTimeout(function () { el.remove(); }, 300);
    };
    el.querySelector('button').addEventListener('click', close);
    box.appendChild(el);
    setTimeout(close, type === 'critical' ? 9000 : 6000);
  }

  /* ---------------- Login ---------------- */
  function initLogin() {
    var form = $('login-form');
    if (!form) return;

    var pw = $('login-password'), toggle = $('pw-toggle');
    if (toggle) toggle.addEventListener('click', function () {
      var show = pw.type === 'password';
      pw.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Hide' : 'Show';
      toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = $('login-btn'), errBox = $('login-error');
      errBox.hidden = true;

      if (!form.username.value.trim() || !form.password.value) {
        errBox.textContent = 'Please enter your username and password.';
        errBox.hidden = false;
        return;
      }

      btn.disabled = true;
      btn.textContent = 'Signing in…';

      api('/api/login.php', { method: 'POST', body: {
        username: form.username.value.trim(),
        password: form.password.value
      }}).then(function (data) {
        window.location.href = data.redirect;
      }).catch(function (err) {
        btn.disabled = false;
        btn.textContent = 'Sign in';
        errBox.textContent = err.message;
        errBox.hidden = false;
      });
    });
  }

  /* ==========================================================================
     Live data — one poll feeds every page ("sd:data" event)
     ========================================================================== */
  var lastSeenId = null, lastAlertId = null, lastUnread = null, lastPoll = null;

  function initLive() {
    if (!$('live-pill')) return;
    var interval = $('sorter-scene') ? FAST_POLL_MS : POLL_MS;
    (function loop() {
      poll().then(function () { setTimeout(loop, document.hidden ? POLL_MS * 2 : interval); });
    })();
  }

  function poll() {
    var url = '/api/dashboard.php' + (lastSeenId !== null ? '?since=' + lastSeenId : '?x=1') + (usb.connected ? '&usb=1' : '') + ($('usb-log') ? '&log=1' : '');
    return api(url).then(function (d) {
      var first = lastSeenId === null;
      lastPoll = d;
      if (d.command && usb.connected) usbSend(d.command);   // queued troubleshooting command
      bridgeUpdate(d);
      if ($('usb-badge')) renderUsbCard();   // queued troubleshooting command
      renderLive(d, first);

      // Queue new detections for the animation (dashboard only)
      var fresh = [];
      if (first) {
        lastSeenId = d.latest ? d.latest.id : 0;
      } else if (d.new && d.new.length) {
        d.new.forEach(function (r) { if (r.id > lastSeenId) { lastSeenId = r.id; fresh.push(r); } });
      }

      if ($('sorter-scene')) {
        if (fresh.length) { Array.prototype.push.apply(sortQueue, fresh); runQueue(); }
        renderDashboard(d, first, sorting || sortQueue.length > 0);
      }
      emit('sd:data', { data: d, first: first, fresh: fresh });
    }).catch(function () {
      setPill('offline', 'No connection');
    });
  }

  function setPill(state, text) {
    var pill = $('live-pill');
    if (pill) pill.className = 'status-pill ' + state;
    setText('live-text', text);
  }

  var BIN_LABEL = { full: 'Full', almost: 'Almost full', ok: 'OK', unknown: '' };

  function renderLive(d, first) {
    var sys = d.system || {};
    var on = sys.online;
    if (on) setPill('online', 'Device online');
    else if (usb.connected || usb.otherTab || usb.opening) setPill('waiting', usb.opening ? 'Connecting…' : 'Waiting for Arduino…');
    else if (usb.supported) setPill('connect', 'Connect Arduino');
    else setPill('offline', 'Device offline');
    var side = $('side-device');
    if (side) side.className = 'side-device ' + (on ? 'online' : 'offline');
    setText('side-dev-text', on ? 'Bin online' : 'Bin offline');
    setText('side-dev-last', 'Last signal: ' + (sys.last_seen_ago || 'Never'));

    // Sidebar bin rows
    ['wet', 'dry'].forEach(function (s) {
      var state = (d.bins && d.bins[s]) || 'unknown';
      var row = $('nav-bin-' + s);
      if (row) row.dataset.state = state;
      setText('nav-' + s + '-state', BIN_LABEL[state] || (s === 'wet' ? 'Yellow LED' : 'Green LED'));
      if (d.today) setText('nav-' + s + '-count', d.today[s]);
    });

    // Alerts: badge, bell, toast for anything new
    setBadge(d.unread_alerts);
    var la = d.latest_alert;
    if (first) {
      lastAlertId = la ? la.id : 0;
    } else if (la && la.id > lastAlertId) {
      lastAlertId = la.id;
      toast(la.type, la.message);
      ringBell();
      emit('sd:alerts');
    } else if (lastUnread !== null && d.unread_alerts !== lastUnread) {
      emit('sd:alerts');
    }
    lastUnread = d.unread_alerts;
  }

  function setBadge(n) {
    [$('nav-alerts-badge'), $('bell-badge')].forEach(function (b) {
      if (!b) return;
      b.textContent = n > 99 ? '99+' : n;
      b.hidden = !n;
    });
  }

  /* ---------------- Bell dropdown ---------------- */
  function ringBell() {
    var btn = $('bell-btn');
    if (!btn) return;
    btn.classList.remove('ring');
    void btn.offsetWidth;
    btn.classList.add('ring');
  }

  function initBell() {
    var btn = $('bell-btn'), pop = $('bell-pop'), list = $('bell-list');
    if (!btn) return;

    function load() {
      return api('/api/alerts.php?limit=6').then(function (d) {
        setBadge(d.unread);
        $('bell-mark').disabled = !d.unread;
        if (!d.alerts.length) {
          list.innerHTML = '<li class="empty">No alerts yet.</li>';
          return;
        }
        list.innerHTML = d.alerts.map(function (a) {
          var type = ICONS[a.type] ? a.type : 'info';
          return '<li><button type="button" class="bell-item type-' + type + (a.status === 'unread' ? ' unread' : '') + '" data-id="' + a.id + '">' +
            '<span class="alert-ico">' + ICONS[type] + '</span>' +
            '<span class="bell-text"><strong>' + esc(a.message) + '</strong><small>' + esc(a.ago) + '</small></span>' +
            '</button></li>';
        }).join('');
      }).catch(function () { list.innerHTML = '<li class="empty">Could not load alerts.</li>'; });
    }

    function setOpen(open) {
      pop.hidden = !open;
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) load();
    }

    btn.addEventListener('click', function (e) { e.stopPropagation(); setOpen(pop.hidden); });
    document.addEventListener('click', function (e) { if (!pop.hidden && !$('bell').contains(e.target)) setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });

    list.addEventListener('click', function (e) {
      var item = e.target.closest('[data-id]');
      if (!item || !item.classList.contains('unread')) return;
      api('/api/alerts-marker.php', { method: 'POST', body: { id: parseInt(item.dataset.id, 10) } })
        .then(load).then(function () { emit('sd:alerts'); });
    });
    $('bell-mark').addEventListener('click', function () {
      api('/api/alerts-marker.php', { method: 'POST', body: { id: 0 } })
        .then(load).then(function () { emit('sd:alerts'); });
    });

    on('sd:alerts', function () { if (!pop.hidden) load(); });
  }

  /* ==========================================================================
     Dashboard
     ========================================================================== */
  var counts = { total: 0, wet: 0, dry: 0 };
  var recentMax = null;

  // While an item is mid-animation the counters and latest detection are
  // updated by the animation itself (when the item lands), not by the poll.
  function renderDashboard(d, first, busy) {
    var sys = d.system || {};

    var badge = $('device-badge');
    if (badge) {
      badge.className = 'badge ' + (sys.online ? 'badge-ok' : 'badge-off');
      badge.textContent = sys.online ? 'Online' : 'Offline';
    }
    setText('dev-arduino', sys.online ? 'Online' : 'Offline');
    setText('dev-link', sys.connected ? 'Connected' : 'Waiting');
    setText('dev-last', sys.last_seen_ago || 'Never');
    $('sorter-scene').classList.toggle('live', !!sys.online);   // sonar only while the bin is online

    renderBins(d.bins || {});
    if (busy) return;

    if (d.latest) setNow(d.latest.classification, d.latest.ago);
    else setNow('', null);

    var t = d.today || { total: 0, wet: 0, dry: 0 };
    setCounts(t.total, t.wet, t.dry);
    renderRecent(d.recent || []);

    setLed('led-yellow', 'Yellow LED', sys.yellow_led === 'on');
    setLed('led-green', 'Green LED', sys.green_led === 'on');
    setSceneLeds(sys.yellow_led === 'on', sys.green_led === 'on');
  }

  function renderBins(bins) {
    ['wet', 'dry'].forEach(function (s) {
      var state = bins[s] || 'unknown';
      var bin = $('sbin-' + s), tag = $('sbin-' + s + '-tag'), fill = $('fill-' + s);
      if (bin) {
        bin.classList.toggle('is-full', state === 'full');
        bin.classList.toggle('is-almost', state === 'almost');
      }
      if (tag) {
        tag.hidden = !(state === 'full' || state === 'almost');
        tag.textContent = state === 'full' ? 'FULL' : 'Almost full';
      }
      if (fill) {
        fill.dataset.state = state;
        fill.textContent = state === 'unknown' ? 'No level reading' : (state === 'ok' ? 'Has space' : BIN_LABEL[state]);
      }
    });
  }

  function setNow(cls, ago) {
    var card = $('now-card');
    card.className = 'now ' + (cls === 'WET' ? 'is-wet' : cls === 'DRY' ? 'is-dry' : 'is-none');
    if (!cls) {
      setText('now-title', 'Waiting for waste…');
      setText('now-meta', 'No items sorted yet.');
      return;
    }
    setText('now-title', cls === 'WET' ? 'Wet waste' : 'Dry waste');
    setText('now-meta', 'Sorted into the ' + (cls === 'WET' ? 'wet' : 'dry') + ' bin · ' + (ago || 'Just now'));
  }

  function setCounts(total, wet, dry) {
    counts = { total: total, wet: wet, dry: dry };
    ['today-total', 'today-wet', 'today-dry', 'bin-wet-count', 'bin-dry-count', 'sbin-wet-count', 'sbin-dry-count']
      .forEach(function (id, i) { countTo(id, [total, wet, dry, wet, dry, wet, dry][i]); });
    setText('nav-wet-count', wet);
    setText('nav-dry-count', dry);
    var bar = $('today-bar');
    if (bar) {
      bar.classList.toggle('is-empty', !total);
      $('today-bar-wet').style.flexGrow = total ? wet : 1;
      $('today-bar-dry').style.flexGrow = total ? dry : 1;
    }
  }

  function renderRecent(list) {
    var ul = $('recent-list');
    if (!ul) return;
    if (!list.length) {
      ul.innerHTML = '<li class="empty">No items sorted yet. They appear here the moment the bin sorts them.</li>';
      return;
    }
    var prevMax = recentMax;
    recentMax = list[0].id;
    if (prevMax === recentMax && ul.children.length === list.length) {
      // Only refresh the "x min ago" labels
      list.forEach(function (r, i) { var a = ul.children[i] && ul.children[i].querySelector('.act-ago'); if (a) a.textContent = r.ago; });
      return;
    }
    ul.innerHTML = list.map(function (r) {
      var s = r.classification === 'WET' ? 'wet' : 'dry';
      return '<li class="' + (prevMax !== null && r.id > prevMax ? 'is-new' : '') + '">' +
        '<span class="bin-avatar ' + s + '">' + (s === 'wet' ? 'W' : 'D') + '</span>' +
        '<span class="act-text"><strong>' + (s === 'wet' ? 'Wet waste' : 'Dry waste') + '</strong>' +
        '<small>Sorted into the ' + s + ' bin</small></span>' +
        '<span class="act-ago">' + esc(r.ago) + '</span></li>';
    }).join('');
  }

  function setLed(id, name, isOn) {
    var el = $(id);
    if (!el) return;
    el.dataset.on = isOn ? '1' : '0';
    el.querySelector('.led-label').innerHTML = esc(name) + ' · <b>' + (isOn ? 'On' : 'Off') + '</b>';
  }

  function setSceneLeds(wetOn, dryOn) {
    $('sbin-wet').classList.toggle('led-on', wetOn);
    $('sbin-dry').classList.toggle('led-on', dryOn);
  }

  function setStatus(html) {
    var el = $('scene-status');
    if (el) el.querySelector('span').innerHTML = html;
  }

  /* ---------------- Live sorter animation ---------------- */
  var sortQueue = [], sorting = false;

  function runQueue() {
    if (sorting || !sortQueue.length) return;
    sorting = true;
    animateSort(sortQueue.shift()).catch(function (e) { console.error(e); }).then(function () {
      sorting = false;
      if (sortQueue.length) runQueue();
      else setTimeout(function () { if (!sorting) setStatus('Waiting for the next item'); }, 3000);
    });
  }

  function animateSort(rec) {
    var wet = rec.classification === 'WET';
    var side = wet ? 'wet' : 'dry';
    var scene = $('sorter-scene'), item = $('drop-item'), flap = $('scene-flap');
    var bin = $('sbin-' + side), lid = bin.querySelector('.sbin-lid');
    var name = wet ? 'Wet waste' : 'Dry waste';

    function land(bx, by) {
      setCounts(counts.total + 1, counts.wet + (wet ? 1 : 0), counts.dry + (wet ? 0 : 1));
      setNow(rec.classification, 'Just now');
      setLed('led-yellow', 'Yellow LED', wet);
      setLed('led-green', 'Green LED', !wet);
      setSceneLeds(wet, !wet);
      setStatus('<b class="t-' + side + '">' + (wet ? 'Wet' : 'Dry') + '</b> item sorted into the ' + side + ' bin');
      flash($('bin-card-' + side));
      flash($('today-' + side));
      if (bx !== undefined) burst(bx, by, wet);
    }

    if (reduceMotion || !item.animate) { land(); return showReveal(rec, name); }

    // Geometry in stage units (the stage is scaled to fit, so divide by k)
    var stage = $('scene-stage');
    var s = stage.getBoundingClientRect();
    var k = s.width / STAGE_W || 1;
    var box = function (el) {
      var r = el.getBoundingClientRect();
      return { left: (r.left - s.left) / k, top: (r.top - s.top) / k, width: r.width / k, height: r.height / k, bottom: (r.bottom - s.top) / k };
    };
    var chute = box(stage.querySelector('.scene-chute'));
    var b = box(bin);
    var lidBox = box(lid);
    var size = item.offsetWidth;
    var cx = chute.left + chute.width / 2 - size / 2;
    var bx = b.left + b.width / 2 - size / 2;
    var chuteY = chute.bottom - size + 4;
    var lidY = lidBox.top - size - 4;
    var inY = lidBox.top + 26;
    var spin = wet ? -1 : 1;          // wet falls to the left, dry to the right

    item.className = 'drop-item show ' + side;
    scene.classList.add('active');
    $('now-card').className = 'now is-scan';
    setText('now-title', 'Scanning…');
    setText('now-meta', 'Checking the water sensor');
    setStatus('New item detected — checking the water sensor…');

    // 1. Drop into the chute
    return item.animate([
      { transform: 'translate(' + cx + 'px,-70px) rotate(-25deg) scale(.8)', opacity: 0 },
      { transform: 'translate(' + cx + 'px,' + chuteY + 'px) rotate(6deg) scale(1.05, .92)', opacity: 1, offset: 0.78 },
      { transform: 'translate(' + cx + 'px,' + (chuteY - 10) + 'px) rotate(-3deg) scale(.96, 1.04)', opacity: 1, offset: 0.9 },
      { transform: 'translate(' + cx + 'px,' + (chuteY - 6) + 'px) rotate(0deg)', opacity: 1 }
    ], { duration: 750, easing: 'cubic-bezier(.4,0,.6,1)', fill: 'forwards' }).finished
      // 2. Sensor scans (item wobbles while being read)
      .then(function () {
        scene.classList.add('scanning');
        item.classList.add('wobble');
        return wait(900);
      })
      // 3. Flap tilts, lid opens, item travels to the right bin
      .then(function () {
        scene.classList.remove('scanning');
        item.classList.remove('wobble');
        item.classList.add('classified');
        flap.className = 'scene-flap tilt-' + side;
        bin.classList.add('open');
        $('now-card').className = 'now is-' + side;
        setText('now-title', wet ? 'Wet waste' : 'Dry waste');
        setText('now-meta', 'Opening the ' + side + ' bin…');
        setStatus('<b class="t-' + side + '">' + (wet ? 'Wet' : 'Dry') + '</b> detected — opening the ' + side + ' bin');
        return wait(300);
      })
      .then(function () {
        return item.animate([
          { transform: 'translate(' + cx + 'px,' + (chuteY - 6) + 'px) rotate(0deg)', opacity: 1 },
          { transform: 'translate(' + ((cx + bx) / 2) + 'px,' + (chuteY + 18) + 'px) rotate(' + (90 * spin) + 'deg)', opacity: 1, offset: 0.4 },
          { transform: 'translate(' + bx + 'px,' + lidY + 'px) rotate(' + (170 * spin) + 'deg)', opacity: 1, offset: 0.72 },
          { transform: 'translate(' + bx + 'px,' + inY + 'px) rotate(' + (220 * spin) + 'deg) scale(.5)', opacity: 0 }
        ], { duration: 1050, easing: 'cubic-bezier(.45,0,.55,1)', fill: 'forwards' }).finished;
      })
      // 4. Lid closes, LED lights, burst + +1
      .then(function () {
        bin.classList.remove('open');
        bin.classList.add('bump');
        flap.className = 'scene-flap';
        scene.classList.remove('active');
        item.getAnimations().forEach(function (a) { a.cancel(); });
        item.className = 'drop-item';
        var px = b.left + b.width / 2, py = lidBox.top;
        popPlusOne(px, py - 6);
        land(px, py);
        return wait(650);
      })
      // 5. Big result: WET or DRY
      .then(function () {
        bin.classList.remove('bump');
        return showReveal(rec, name);
      });
  }

  function showReveal(rec, name) {
    var el = $('reveal');
    if (!el) return Promise.resolve();
    var wet = rec.classification === 'WET';
    el.className = 'reveal ' + (wet ? 'is-wet' : 'is-dry');
    setText('reveal-title', wet ? 'Wet waste' : 'Dry waste');
    setText('reveal-sub', 'Sorted into the ' + (wet ? 'wet (yellow)' : 'dry (green)') + ' bin');
    el.hidden = false;
    return wait(reduceMotion ? 1500 : 1900).then(function () {
      el.classList.add('out');
      return wait(350);
    }).then(function () { el.hidden = true; el.classList.remove('out'); });
  }

  // The scene is drawn on a fixed 680×520 stage and scaled to fit its box,
  // so it looks the same in the card, in full view and on phones.
  var STAGE_W = 680, STAGE_H = 520;

  function initStage() {
    var scene = $('sorter-scene');
    if (!scene) return;
    function fit() {
      var k = Math.min(scene.clientWidth / STAGE_W, scene.clientHeight / STAGE_H);
      scene.style.setProperty('--k', Math.max(0.3, k).toFixed(3));
    }
    if (window.ResizeObserver) new ResizeObserver(fit).observe(scene);
    window.addEventListener('resize', fit);
    fit();
  }

  function initFullView() {
    var btn = $('scene-fs'), card = $('live-card');
    if (!btn || !card) return;
    var native = card.requestFullscreen && document.fullscreenEnabled;

    function setFull(full) {
      card.classList.toggle('is-full', full);
      document.body.classList.toggle('scene-full', full);
      btn.setAttribute('aria-label', full ? 'Exit full view' : 'Full view');
      btn.title = full ? 'Exit full view (Esc)' : 'Full view';
    }

    btn.addEventListener('click', function () {
      if (document.fullscreenElement) {
        document.exitFullscreen();
      } else if (card.classList.contains('is-full')) {
        setFull(false);
      } else if (native) {
        // Fall back to the in-page overlay if the browser refuses fullscreen
        card.requestFullscreen().catch(function () { setFull(true); });
      } else {
        setFull(true);
      }
    });
    document.addEventListener('fullscreenchange', function () { setFull(document.fullscreenElement === card); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && card.classList.contains('is-full') && !document.fullscreenElement) setFull(false);
    });
  }

  // Mirrors the Arduino's openBin(): open for 1.5 s, then close
  function sceneServo(side) {
    var flap = $('scene-flap');
    if (!flap || sorting) return;                  // a real sort is already animating it
    var bin = $('sbin-' + side);
    if (!bin) return;
    clearTimeout(sceneServo.t);
    flap.className = 'scene-flap tilt-' + side;
    $('sbin-wet').classList.toggle('open', side === 'wet');
    $('sbin-dry').classList.toggle('open', side === 'dry');
    setStatus('<b class="t-' + side + '">' + (side === 'wet' ? 'Wet' : 'Dry') + '</b> servo moving');
    sceneServo.t = setTimeout(function () {
      flap.className = 'scene-flap';
      bin.classList.remove('open');
      bin.classList.add('bump');
      setTimeout(function () { bin.classList.remove('bump'); }, 550);
      setStatus('Waiting for the next item');
    }, 1500);
  }

  function popPlusOne(x, y) {
    var el = $('plus-one');
    el.style.left = x + 'px';
    el.style.top = y + 'px';
    el.classList.remove('go');
    void el.offsetWidth;
    el.classList.add('go');
  }

  // Confetti (dry) or droplets (wet) bursting out of the bin opening
  function burst(x, y, wet) {
    var host = $('burst');
    if (!host || !host.animate) return;
    var colors = wet ? ['#f2c230', '#e3b20c', '#ffe27a', '#7cc8f0'] : ['#16904f', '#3fcf74', '#8dc63f', '#0f7a45'];
    for (var i = 0; i < 16; i++) {
      var p = document.createElement('span');
      p.className = 'particle' + (wet ? ' drop' : '');
      p.style.left = x + 'px';
      p.style.top = y + 'px';
      p.style.background = colors[i % colors.length];
      host.appendChild(p);
      var ang = (-160 + Math.random() * 140) * Math.PI / 180;
      var dist = 50 + Math.random() * 70;
      var dx = Math.cos(ang) * dist, dy = Math.sin(ang) * dist;
      p.animate([
        { transform: 'translate(-50%,-50%) scale(1)', opacity: 1 },
        { transform: 'translate(calc(-50% + ' + dx + 'px), calc(-50% + ' + dy + 'px)) scale(1) rotate(' + (Math.random() * 360) + 'deg)', opacity: 1, offset: 0.6 },
        { transform: 'translate(calc(-50% + ' + dx * 1.1 + 'px), calc(-50% + ' + (dy + 40) + 'px)) scale(.4)', opacity: 0 }
      ], { duration: 800 + Math.random() * 300, easing: 'cubic-bezier(.2,.7,.4,1)' }).onfinish = (function (el) { return function () { el.remove(); }; })(p);
    }
  }

  /* ==========================================================================
     History
     ========================================================================== */
  function initHistory() {
    var body = $('h-body');
    if (!body) return;

    var state = { range: 'all', from: '', to: '', classification: 'all', page: 1 };
    var knownMax = null, loading = false;

    function params(withPage) {
      var p = new URLSearchParams();
      p.set('range', state.range);
      if (state.range === 'custom') { if (state.from) p.set('from', state.from); if (state.to) p.set('to', state.to); }
      p.set('classification', state.classification);
      if (withPage) p.set('page', state.page);
      return p.toString();
    }

    function load(live) {
      if (loading) return;
      loading = true;
      $('h-export').href = BASE + '/api/history-export.php?' + params(false);
      api('/api/history.php?' + params(true)).then(function (d) {
        var prevMax = knownMax;
        knownMax = d.max_id;
        state.page = d.page;

        countTo('h-total', d.summary.total);
        countTo('h-wet', d.summary.wet);
        countTo('h-dry', d.summary.dry);

        if (!d.records.length) {
          body.innerHTML = '<tr><td colspan="5" class="empty">No records yet. Every item the bin sorts is saved here automatically.</td></tr>';
        } else {
          body.innerHTML = d.records.map(function (r) {
            var s = r.classification === 'WET' ? 'wet' : 'dry';
            var isNew = live && prevMax !== null && r.id > prevMax;
            return '<tr class="' + (isNew ? 'row-new' : '') + '">' +
              '<td class="h-id" data-label="#">' + r.id + '</td>' +
              '<td data-label="Date"><span class="h-date">' + esc(r.date) + '</span>' + (r.today ? '<span class="h-today">Today</span>' : '<small class="muted"> · ' + esc(r.weekday) + '</small>') + '</td>' +
              '<td data-label="Time">' + esc(r.time) + '</td>' +
              '<td data-label="Type"><span class="pill pill-' + s + '">' + (s === 'wet' ? ICONS.droplet + 'Wet' : ICONS.box + 'Dry') + '</span></td>' +
              '<td class="h-act">' + (d.can_delete ? '<button type="button" class="icon-btn h-del" data-id="' + r.id + '" title="Delete record" aria-label="Delete record">' + ICONS.trash + '</button>' : '') + '</td>' +
              '</tr>';
          }).join('');
        }

        var from = d.summary.total ? (d.page - 1) * d.per + 1 : 0;
        var to = Math.min(d.summary.total, d.page * d.per);
        setText('h-range-text', d.summary.total ? 'Showing ' + from + '–' + to + ' of ' + d.summary.total : 'No records');
        setText('h-page', d.page + ' / ' + d.pages);
        $('h-prev').disabled = d.page <= 1;
        $('h-next').disabled = d.page >= d.pages;
      }).catch(function (err) {
        body.innerHTML = '<tr><td colspan="5" class="empty">' + esc(err.message) + '</td></tr>';
      }).then(function () { loading = false; });
    }

    $$('#h-range .seg-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        $$('#h-range .seg-btn').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        state.range = btn.dataset.range;
        $('h-dates').hidden = state.range !== 'custom';
        state.page = 1;
        load();
      });
    });
    ['h-from', 'h-to'].forEach(function (id) {
      $(id).addEventListener('change', function () {
        state[id === 'h-from' ? 'from' : 'to'] = $(id).value;
        state.page = 1;
        load();
      });
    });
    $$('#h-class .chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        $$('#h-class .chip').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        state.classification = chip.dataset.class;
        state.page = 1;
        load();
      });
    });
    $('h-prev').addEventListener('click', function () { state.page--; load(); });
    $('h-next').addEventListener('click', function () { state.page++; load(); });

    body.addEventListener('click', function (e) {
      var btn = e.target.closest('.h-del');
      if (!btn) return;
      if (!window.confirm('Delete record #' + btn.dataset.id + '? This cannot be undone.')) return;
      btn.disabled = true;
      api('/api/history.php', { method: 'POST', body: { action: 'delete', id: parseInt(btn.dataset.id, 10), _token: csrf() } })
        .then(function () {
          var row = btn.closest('tr');
          row.classList.add('row-out');
          setTimeout(load, 300);
          toast('info', 'Record #' + btn.dataset.id + ' was deleted.', 'Deleted');
        })
        .catch(function (err) { btn.disabled = false; toast('warning', err.message, 'Could not delete'); });
    });

    var clearBtn = $('h-clear');
    if (clearBtn) clearBtn.addEventListener('click', function () {
      if (!window.confirm('Delete ALL waste history? Every wet and dry record will be removed. This cannot be undone.')) return;
      clearBtn.disabled = true;
      api('/api/history.php', { method: 'POST', body: { action: 'clear', _token: csrf() } })
        .then(function (r) {
          toast('info', r.deleted + (r.deleted === 1 ? ' record was' : ' records were') + ' deleted.', 'History cleared');
          state.page = 1;
          load();
        })
        .catch(function (err) { toast('warning', err.message, 'Could not clear'); })
        .then(function () { clearBtn.disabled = false; });
    });

    // Live: new detections appear at the top as soon as they are sorted
    on('sd:data', function (e) {
      var latest = e.data.latest;
      if (knownMax !== null && latest && latest.id > knownMax) load(true);
    });

    load();
  }

  /* ==========================================================================
     Analytics
     ========================================================================== */
  var distChart, trendChart, lastAnalytics;

  function initAnalytics() {
    if (!$('chart-distribution')) return;

    var segs = $$('.seg-btn[data-range]');
    var current = 'today', lastLatest = null;

    function load(rebuild) {
      var range = current;
      return api('/api/analytics.php?range=' + range).then(function (d) {
        if (range !== current) return;
        lastAnalytics = d;
        renderAnalytics(d, rebuild);
      }).catch(function (err) { console.error(err); });
    }

    segs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        segs.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        current = btn.dataset.range;
        load(true);
      });
    });

    on('themechange', function () { if (lastAnalytics) renderAnalytics(lastAnalytics, true); });
    // Live: refresh the numbers and charts whenever a new item is sorted
    on('sd:data', function (e) {
      var id = e.data.latest ? e.data.latest.id : 0;
      if (lastLatest !== null && id !== lastLatest) load(false);
      lastLatest = id;
    });
    load(true);
  }

  function renderAnalytics(d, rebuild) {
    var t = d.totals;
    countTo('an-total', t.total);
    countTo('an-wet', t.wet);
    countTo('an-dry', t.dry);

    var peak = null;
    d.trend.forEach(function (b) {
      var sum = b.wet + b.dry;
      if (sum > 0 && (!peak || sum > peak.sum)) peak = { label: b.label, sum: sum };
    });
    setText('an-peak-label', d.range === 'today' ? 'Busiest hour' : 'Busiest day');
    setText('an-peak', peak ? peak.label : '—');
    setText('trend-title', d.range === 'today' ? 'Activity by hour' : 'Activity by day');

    drawDistribution(t, rebuild);
    drawTrend(d.trend, rebuild);
  }

  function chartTheme() {
    return {
      wet: cssVar('--wet'), dry: cssVar('--dry'),
      text: cssVar('--text-2'), grid: cssVar('--line'), surface: cssVar('--surface'),
      font: cssVar('--font').replace(/"/g, '') || 'sans-serif'
    };
  }

  function drawDistribution(t, rebuild) {
    var c = chartTheme();
    var empty = !t.total;
    $('dist-empty').hidden = !empty;
    if (distChart && !rebuild) {
      var ds = distChart.data.datasets[0];
      ds.data = empty ? [1, 1] : [t.wet, t.dry];
      ds.backgroundColor = empty ? [c.grid, c.grid] : [c.wet, c.dry];
      distChart.options.plugins.tooltip.enabled = !empty;
      distChart.update();
      return;
    }
    if (distChart) distChart.destroy();
    distChart = new Chart($('chart-distribution'), {
      type: 'doughnut',
      data: {
        labels: ['Wet', 'Dry'],
        datasets: [{
          data: empty ? [1, 1] : [t.wet, t.dry],
          backgroundColor: empty ? [c.grid, c.grid] : [c.wet, c.dry],
          borderColor: c.surface, borderWidth: 3, hoverOffset: empty ? 0 : 6
        }]
      },
      options: {
        responsive: true, maintainAspectRatio: false, cutout: '72%',
        animation: { animateRotate: true, duration: 900 },
        plugins: {
          legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16, color: c.text, font: { family: c.font, size: 13 } } },
          tooltip: { enabled: !empty, callbacks: { label: function (ctx) { return ' ' + ctx.label + ': ' + ctx.parsed + (ctx.parsed === 1 ? ' item' : ' items'); } } }
        }
      }
    });
  }

  function drawTrend(trend, rebuild) {
    var c = chartTheme();
    if (trendChart && !rebuild) {
      trendChart.data.labels = trend.map(function (b) { return b.label; });
      trendChart.data.datasets[0].data = trend.map(function (b) { return b.wet; });
      trendChart.data.datasets[1].data = trend.map(function (b) { return b.dry; });
      trendChart.update();
      return;
    }
    if (trendChart) trendChart.destroy();
    trendChart = new Chart($('chart-trend'), {
      type: 'bar',
      data: {
        labels: trend.map(function (b) { return b.label; }),
        datasets: [
          { label: 'Wet', data: trend.map(function (b) { return b.wet; }), backgroundColor: c.wet, borderRadius: 4, maxBarThickness: 22 },
          { label: 'Dry', data: trend.map(function (b) { return b.dry; }), backgroundColor: c.dry, borderRadius: 4, maxBarThickness: 22 }
        ]
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        animation: { duration: 700 },
        scales: {
          x: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { color: c.text, font: { family: c.font, size: 11 }, maxRotation: 0, autoSkipPadding: 12 } },
          y: { stacked: true, beginAtZero: true, border: { display: false }, ticks: { precision: 0, color: c.text, font: { family: c.font, size: 11 } }, grid: { color: c.grid } }
        },
        plugins: {
          legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16, color: c.text, font: { family: c.font, size: 13 } } }
        }
      }
    });
  }

  /* ==========================================================================
     Alerts page
     ========================================================================== */
  function initAlerts() {
    var list = $('alerts-list');
    if (!list) return;

    var segs = $$('.seg-btn[data-status]');
    var current = 'all', knownTop = null;

    function load() {
      api('/api/alerts.php?status=' + current).then(function (d) {
        setBadge(d.unread);
        var markAll = $('mark-all');
        if (markAll) markAll.disabled = !d.unread;

        if (!d.alerts.length) {
          list.innerHTML = '<li class="empty">' + (current === 'unread' ? 'You’re all caught up.' : 'No alerts yet.') + '</li>';
          return;
        }
        var prevTop = knownTop;
        knownTop = d.alerts[0].id;
        list.innerHTML = d.alerts.map(function (a) {
          var type = ICONS[a.type] ? a.type : 'info';
          return '<li class="alert-item type-' + type + (a.status === 'unread' ? ' unread' : '') + (prevTop !== null && a.id > prevTop ? ' is-new' : '') + '">' +
            '<span class="alert-ico">' + ICONS[type] + '</span>' +
            '<div class="alert-body"><strong>' + esc(a.message) + '</strong><span>' + esc(a.created_at) + ' · ' + esc(a.ago) + '</span></div>' +
            (a.status === 'unread'
              ? '<button class="icon-btn" data-id="' + a.id + '" title="Mark as read" aria-label="Mark as read">' + ICONS.check + '</button>'
              : '') +
            '</li>';
        }).join('');
      }).catch(function (err) {
        list.innerHTML = '<li class="empty">' + esc(err.message) + '</li>';
      });
    }

    list.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-id]');
      if (!btn) return;
      btn.disabled = true;
      api('/api/alerts-marker.php', { method: 'POST', body: { id: parseInt(btn.dataset.id, 10) } }).then(load);
    });

    segs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        segs.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        current = btn.dataset.status;
        load();
      });
    });

    var markAll = $('mark-all');
    if (markAll) markAll.addEventListener('click', function () {
      api('/api/alerts-marker.php', { method: 'POST', body: { id: 0 } }).then(load);
    });

    on('sd:alerts', load);
    load();
  }

  /* ==========================================================================
     Arduino over USB (Web Serial — Chrome / Edge)
     The page reads the Arduino's JSON lines from the USB port and forwards
     them to the server. After the port is allowed once, it reconnects by
     itself whenever the cable is plugged in.
     ========================================================================== */
  var usb = {
    supported: 'serial' in navigator,
    port: null, reader: null,
    connected: false,     // this tab has the port open
    opening: false,       // an open is in progress (prevents double opens)
    otherTab: false,      // another tab of this site has the port
    release: null,        // frees the cross-tab lock when this tab lets go
    error: '', lines: []
  };
  // Only one tab may hold the port; the others talk to it through this channel.
  var usbChannel = window.BroadcastChannel ? new BroadcastChannel('sd-usb') : null;

  function initUsb() {
    if (!$('live-pill')) return;

    var pill = $('live-pill');
    pill.addEventListener('click', function () {
      if (usb.supported && !usb.connected && !usb.otherTab) usbRequest();
      else if (!usb.supported) toast('info', 'Open this page in Google Chrome or Microsoft Edge to connect the Arduino by USB.', 'USB not supported');
    });

    var b = function (id, fn) { var el = $(id); if (el) el.addEventListener('click', fn); };
    b('usb-connect', usbRequest);
    b('usb-disconnect', function () { usbClose(true); });
    b('usb-test', function () { usbSend('TEST'); });
    b('usb-cal', function () { usbSend('CAL'); toast('info', 'Keep the water sensor empty for a moment.', 'Recalibrating'); });
    b('usb-open-wet', function () { usbSend('OPEN WET'); });
    b('usb-open-dry', function () { usbSend('OPEN DRY'); });
    b('usb-sweep', function () { usbSend('SWEEP'); });
    b('code-copy', function () {
      var code = $('arduino-code').textContent;
      (navigator.clipboard ? navigator.clipboard.writeText(code) : Promise.reject())
        .then(function () { toast('info', 'Paste it into the Arduino IDE and upload.', 'Code copied'); })
        .catch(function () { toast('warning', 'Select the code under “Show code” and copy it manually.', 'Could not copy'); });
    });

    if (!usb.supported) { renderUsb(); return; }

    if (usbChannel) {
      usbChannel.onmessage = function (e) {
        var m = e.data || {};
        if (m.type === 'cmd' && usb.connected) usbSend(m.cmd);
        if (m.type === 'ask' && usb.connected) usbChannel.postMessage({ type: 'state', connected: true });
        if (m.type === 'state') { usb.otherTab = !!m.connected && !usb.connected; renderUsb(); }
        if (m.type === 'log' && !usb.connected) usbLog(m.line, true);
        if (m.type === 'servo') sceneServo(m.side);
        if (m.type === 'sensors') showSensors(m.d, m.w, m.e, m.z);
        if (m.type === 'state' && !m.connected) showSensors(null, null);
      };
      usbChannel.postMessage({ type: 'ask' });
    }

    navigator.serial.addEventListener('connect', function (e) { setTimeout(function () { usbStart(e.target || e.port); }, 1500); });
    navigator.serial.addEventListener('disconnect', function (e) {
      if ((e.target || e.port) === usb.port) usbUnplugged();
    });
    navigator.serial.getPorts().then(function (ports) {
      if (ports.length) usbStart(ports[0]); else renderUsb();
    });

    // If the port was busy (Arduino IDE, an upload, a page change), keep trying
    // quietly every 5 s until it connects — no refresh needed.
    setInterval(function () {
      if (usb.connected || usb.opening || usb.otherTab || usb.bridge || document.hidden) return;
      navigator.serial.getPorts().then(function (ports) {
        if (ports.length && !usb.connected && !usb.opening) usbStart(ports[0], true);
      });
    }, 5000);
  }

  function usbRequest() {
    if (!usb.supported) return;
    if (usb.otherTab) { toast('info', 'The Arduino is already connected in another tab of this site.', 'Already connected'); return; }
    navigator.serial.requestPort().then(function (p) { usbStart(p, false); }).catch(function () { /* user closed the picker */ });
  }

  // Take the cross-tab lock, then open the port. If another tab has it, wait
  // in line and take over automatically when that tab is closed.
  function usbStart(port, quiet) {
    if (!port || usb.connected || usb.opening || usb.bridge) return;
    usb.opening = true;
    usb.quiet = !!quiet;

    var hold = function () {
      return new Promise(function (release) {
        usb.release = release;
        usb.otherTab = false;
        usbOpen(port, usb.quiet ? 1 : 4).then(function (ok) { if (!ok) usbRelease(); });
      });
    };

    if (!navigator.locks) { hold(); return; }
    navigator.locks.request('sd-usb-port', { ifAvailable: true }, function (lock) {
      if (lock) return hold();
      // Another tab holds the port
      usb.opening = false;
      usb.otherTab = true;
      renderUsb();
      navigator.locks.request('sd-usb-port', function () {   // queued
        usb.opening = true;
        return hold();
      });
    });
  }

  function usbRelease() {
    usb.opening = false;
    if (usb.release) { var r = usb.release; usb.release = null; r(); }
  }

  // Resolves true when the port is open. Retries a few times because the
  // previous page may still be letting go of it.
  function usbOpen(port, tries) {
    usb.error = '';
    return port.open({ baudRate: 9600 }).then(function () { return true; }).catch(function (err) {
      if (err.name === 'InvalidStateError' && port.readable) return true;   // already open here
      if (tries > 1) return wait(1200).then(function () { return usbOpen(port, tries - 1); });
      if (!usb.quiet) {
        usb.error = err.name === 'NetworkError' || /failed to open|busy|access/i.test(err.message)
          ? 'Another program is using the Arduino’s USB port. Close the Arduino IDE completely (not only the Serial Monitor), unplug and plug the cable back in, then click Connect Arduino.'
          : err.message;
      }
      return false;
    }).then(function (ok) {
      usb.opening = false;
      if (ok) {
        usb.port = port;
        usb.connected = true;
        usbLog('— Connected. The Arduino restarts when the port opens; data starts in a few seconds.');
        if (usbChannel) usbChannel.postMessage({ type: 'state', connected: true });
        usbReadLoop(port);
      }
      renderUsb();
      return ok;
    });
  }

  function usbReadLoop(port) {
    var decoder = new TextDecoder(), buffer = '';
    var reader = port.readable.getReader();
    usb.reader = reader;
    (function pump() {
      reader.read().then(function (r) {
        if (r.done) return;
        buffer += decoder.decode(r.value, { stream: true });
        var lines = buffer.split(/\r?\n/);
        buffer = lines.pop();
        lines.forEach(function (l) { l = l.trim(); if (l) usbLine(l); });
        pump();
      }).catch(function () { /* port closed or unplugged */ });
    })();
  }

  function usbLine(line) {
    usbLog(line);
    if (line.charAt(0) === '#' || line.indexOf('"hello"') !== -1) {   // keep a copy on the server for troubleshooting
      api('/api/device-usb.php', { method: 'POST', body: { kind: 'log', line: line, _token: csrf() } }).catch(function () {});
    }
    // Mirror every real servo movement on the scene, at the moment it happens:
    //  - "# Item detected by U1, water=… -> WET" is printed just before the servo tilts
    //  - the self-test prints a line right before each servo moves
    //  - "hello" means the Arduino just restarted (servos snap back to closed)
    var det = /Item detected by U1.*-> (WET|DRY)/.exec(line);
    if (det) emitServo(det[1].toLowerCase());
    else if (/Servo tilts LEFT|Servo S1 \(WET\)/.test(line)) emitServo('wet');
    else if (/Servo tilts RIGHT|Servo S2 \(DRY\)/.test(line)) emitServo('dry');
    if (line.charAt(0) !== '{') return;
    var m;
    try { m = JSON.parse(line); } catch (e) { return; }
    if (m.t !== 'status' && m.t !== 'detect') return;
    if (m.d !== undefined) emitSensors(m.d, m.w, m.e, m.z);

    api('/api/device-usb.php', { method: 'POST', body: {
      kind: m.t,
      u1: m.d, w1: m.w, u1_empty: m.e, w1_dry: m.z,
      classification: m.c || '',
      wet_capacity: m.wet,
      dry_capacity: m.dry,
      green_led: m.g ? 'on' : 'off',
      yellow_led: m.y ? 'on' : 'off',
      _token: csrf()
    }}).then(function () {
      if (m.t === 'detect') poll();   // animate right away
    }).catch(function (err) { usbLog('! Server: ' + err.message); });
  }

  function usbSend(cmd) {
    // The sketch prints "# Servo tilts LEFT/RIGHT" for these, which drives the scene
    if (!usb.connected) {
      if (usb.otherTab && usbChannel) usbChannel.postMessage({ type: 'cmd', cmd: cmd });
      // Also queue it on the server: the tab that holds the port picks it up on its next poll
      api('/api/device-usb.php', { method: 'POST', body: { kind: 'cmd', cmd: cmd, _token: csrf() } })
        .then(function () { usbLog('> ' + cmd + ' (sent to the tab connected to the Arduino)'); })
        .catch(function (err) { usbLog('! ' + err.message); });
      return;
    }
    var writer = usb.port.writable.getWriter();
    writer.write(new TextEncoder().encode(cmd + '\n')).then(function () {
      usbLog('> ' + cmd);
    }).finally(function () { writer.releaseLock(); });
  }

  // PC USB bridge running: leave the port to it and mirror what it reports
  var lastServoEvent = null;
  function bridgeUpdate(d) {
    var was = usb.bridge;
    usb.bridge = !!d.bridge;
    if (usb.bridge && usb.connected) {           // hand the port over to the bridge
      usbLog('— The PC bridge is running: it now talks to the Arduino.');
      usbClose(false);
    }
    if (usb.bridge && d.sensors) showSensors(d.sensors.d, d.sensors.w, d.sensors.e, d.sensors.z);
    if (d.servo_event) {
      var ev = d.servo_event.split(':');
      if (lastServoEvent !== null && ev[0] !== lastServoEvent && ev[1]) sceneServo(ev[1]);
      lastServoEvent = ev[0];
    }
    if (usb.bridge && d.log && $('usb-log')) {
      usb.lines = d.log.slice(-80);
      $('usb-log').textContent = usb.lines.join(String.fromCharCode(10)) || 'Waiting for messages from the Arduino…';
    }
    if (was !== usb.bridge && $('usb-badge')) renderUsb(true);
  }

  // Live U1 / W1 readings from the status lines, shown in the Device card
  function emitSensors(d, w, e, z) {
    showSensors(d, w, e, z);
    if (usbChannel) usbChannel.postMessage({ type: 'sensors', d: d, w: w, e: e, z: z });
  }

  // d = U1 now, e = U1 when empty, w = W1 now, z = W1 when dry
  function showSensors(d, w, e, z) {
    if (d === null || d === undefined) { setText('dev-u1', '—'); setText('dev-w1', '—'); return; }
    setText('dev-u1', (d > 0 ? d + ' cm' : 'No echo — check D2 / D3') + (e ? ' · empty ' + e + ' cm' : ''));
    setText('dev-w1', w + (z !== undefined ? ' · dry ' + z : ''));
  }

  // A real servo just opened a bin: move the flap and lid in every open tab
  function emitServo(side) {
    sceneServo(side);
    if (usbChannel) usbChannel.postMessage({ type: 'servo', side: side });
  }

  function usbClose(manual) {
    var port = usb.port;
    usb.connected = false;
    usb.port = null;
    var done = function () {
      usbRelease();
      if (usbChannel) usbChannel.postMessage({ type: 'state', connected: false });
      renderUsb();
      if (manual) {
        api('/api/device-usb.php', { method: 'POST', body: { kind: 'disconnect', _token: csrf() } }).then(poll).catch(function () {});
        if (port && port.forget) port.forget();   // stop auto-connecting until chosen again
      }
    };
    var r = usb.reader;
    usb.reader = null;
    (r ? r.cancel().catch(function () {}) : Promise.resolve())
      .then(function () { if (r) r.releaseLock(); })
      .then(function () { return port ? port.close() : null; })
      .catch(function () {})
      .then(done);
  }

  function usbUnplugged() {
    usbLog('— USB cable unplugged.');
    showSensors(null, null);
    usb.connected = false;
    usb.port = null;
    usb.reader = null;
    usbRelease();
    if (usbChannel) usbChannel.postMessage({ type: 'state', connected: false });
    renderUsb();
    api('/api/device-usb.php', { method: 'POST', body: { kind: 'disconnect', _token: csrf() } }).then(poll).catch(function () {});
  }

  function usbLog(line, remote) {
    if (!remote && usb.connected && usbChannel) usbChannel.postMessage({ type: 'log', line: line });
    usb.lines.push(line);
    if (usb.lines.length > 80) usb.lines.shift();
    var box = $('usb-log');
    if (box) {
      box.textContent = usb.lines.join('\n');
      box.scrollTop = box.scrollHeight;
    }
  }

  function renderUsb(skipLive) {
    var badge = $('usb-badge');
    // Online through another tab (or another window) counts as connected here too
    var elsewhere = !usb.connected && (usb.otherTab || usb.bridge || !!(lastPoll && lastPoll.system && lastPoll.system.online));
    var linked = usb.connected || elsewhere;
    if (badge) {
      badge.className = 'badge ' + (linked ? 'badge-ok' : 'badge-off');
      badge.textContent = usb.connected ? 'Connected' : usb.bridge ? 'Connected (PC bridge)' : elsewhere ? 'Connected (other tab)' : usb.opening ? 'Connecting…' : 'Not connected';
    }
    var c = $('usb-connect'), d = $('usb-disconnect');
    if (c) { c.hidden = linked; c.disabled = !usb.supported || usb.opening; }
    if (d) d.hidden = !usb.connected;
    ['usb-test', 'usb-cal', 'usb-open-wet', 'usb-open-dry', 'usb-sweep'].forEach(function (id) { var el = $(id); if (el) el.disabled = !linked; });
    var note = $('usb-note');
    if (note && !usb.supported) note.innerHTML = '<b>This browser can’t use USB.</b> Open the dashboard in Google Chrome or Microsoft Edge on this computer.';
    if (usb.error) { usbLog('! ' + usb.error); toast('warning', usb.error, 'Could not connect'); usb.error = ''; }
    if (lastPoll && !skipLive) renderLive(lastPoll, false);
  }

  // Lightweight refresh of the Settings USB card (no toasts / pill re-render)
  function renderUsbCard() { renderUsb(true); }

  /* ---------------- Settings ---------------- */
  function initSettings() {
    if (!$('st-arduino')) return;
    on('sd:data', function (e) {
      var s = e.data.system || {};
      var badge = $('st-badge');
      badge.className = 'badge ' + (s.online ? 'badge-ok' : 'badge-off');
      badge.textContent = s.online ? 'Online' : 'Offline';
      setText('st-arduino', s.online ? 'Online' : 'Offline');
      setText('st-comm', s.connected ? 'Connected' : 'Waiting');
      setText('st-last', s.last_seen_ago || 'Never');
    });
  }

  /* ---------------- Sidebar (Classroom-style) ---------------- */
  // Desktop: the menu button collapses the drawer to an icon rail (remembered).
  // Tablet / phone: it opens the drawer over the page.
  function initSidebar() {
    var toggle = $('nav-toggle'), backdrop = $('sidebar-backdrop');
    if (!toggle) return;
    var root = document.documentElement;
    var isMobile = function () { return window.innerWidth <= 960; };

    function setDrawer(open) {
      document.body.classList.toggle('nav-open', open);
      backdrop.hidden = !open;
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggle.addEventListener('click', function () {
      if (isMobile()) {
        setDrawer(!document.body.classList.contains('nav-open'));
      } else {
        var mini = root.classList.toggle('nav-mini');
        try { localStorage.setItem('sd-nav', mini ? 'mini' : 'full'); } catch (e) {}
      }
    });
    backdrop.addEventListener('click', function () { setDrawer(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setDrawer(false); });
    window.addEventListener('resize', function () { if (!isMobile()) setDrawer(false); });

    // Close the account menu when clicking elsewhere
    var menu = document.querySelector('.account-menu');
    if (menu) document.addEventListener('click', function (e) { if (!menu.contains(e.target)) menu.removeAttribute('open'); });
  }

  /* ---------------- Landing: subtle nav shadow on scroll ---------------- */
  function initLanding() {
    var nav = document.querySelector('.lp-nav');
    if (!nav) return;
    var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  document.addEventListener('DOMContentLoaded', function () {
    initTheme();
    initRipple();
    initSidebar();
    initBell();
    initLanding();
    initLogin();
    initHistory();
    initAnalytics();
    initAlerts();
    initSettings();
    initStage();
    initFullView();
    initUsb();
    initLive();
  });
})();
