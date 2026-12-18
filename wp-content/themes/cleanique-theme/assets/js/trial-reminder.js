(function () {
  'use strict';

  var key = window.cleaniqueTrialReminderKey;
  if (!key) return;

  var week = 7 * 24 * 60 * 60 * 1000;
  var startedAt;
  var nodes = Array.from(document.querySelectorAll('[data-trial-reminder]')).map(function (timer) {
    return {
      timer: timer,
      digits: ['days', 'hours', 'minutes', 'seconds'].map(function (unit) {
        return timer.querySelector('[data-trial-unit="' + unit + '"]');
      })
    };
  });

  function readStart() {
    try {
      return Number(window.localStorage.getItem(key));
    } catch (error) {
      // Browsers that block storage can keep the reminder for this visit.
      return startedAt;
    }
  }

  var hasRendered = false;

  function update() {
    var now = Date.now();
    if (!Number.isSafeInteger(startedAt) || startedAt <= 0 || startedAt > now || now - startedAt >= week) {
      startedAt = now;
      try {
        window.localStorage.setItem(key, String(startedAt));
      } catch (error) {
        // Storage is optional. The registration link stays available.
      }
    }

    var seconds = Math.ceil((startedAt + week - now) / 1000);
    var times = [Math.floor(seconds / 86400), Math.floor(seconds / 3600) % 24, Math.floor(seconds / 60) % 60, seconds % 60];
    nodes.forEach(function (item) {
      item.digits.forEach(function (digit, index) {
        if (digit) {
          var text = String(times[index]).padStart(2, '0');
          if (digit.textContent !== text) {
            digit.textContent = text;
            if (hasRendered) {
              digit.classList.remove('is-tick');
              void digit.offsetWidth;
              digit.classList.add('is-tick');
            }
          }
        }
      });
      item.timer.hidden = false;
    });
    hasRendered = true;
  }

  function sync() {
    startedAt = readStart();
    update();
  }

  sync();

  if (nodes.length) {
    window.setInterval(update, 1000);
    window.addEventListener('pageshow', sync);
    window.addEventListener('storage', function (event) {
      if (event.key === key || event.key === null) sync();
    });
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) sync();
    });
  }

  initFloatingTrialBar();

  function initFloatingTrialBar() {
    var slot = document.querySelector('[data-trial-slot]');
    var panel = slot && slot.querySelector('[data-trial-panel]');
    if (!slot || !panel) return;

    var closeBtn = panel.querySelector('[data-trial-close]');
    var isFloating = false;
    var dockedByUser = false;
    var rafId = 0;

    function dockPanel() {
      if (!isFloating) return;
      isFloating = false;
      panel.classList.remove('is-floating');
      if (closeBtn) closeBtn.hidden = true;
      slot.style.minHeight = '';
      document.body.classList.remove('cqlp-has-floating-trial');
      document.body.style.removeProperty('--cqlp-floating-trial-height');
    }

    function floatPanel() {
      if (!isFloating) {
        var dockedHeight = Math.ceil(panel.getBoundingClientRect().height);
        if (dockedHeight > 0) {
          slot.style.minHeight = dockedHeight + 'px';
        }
        isFloating = true;
        panel.classList.add('is-floating', 'is-visible');
        if (closeBtn) closeBtn.hidden = false;
        document.body.classList.add('cqlp-has-floating-trial');
      }
      var floatingHeight = Math.ceil(panel.getBoundingClientRect().height);
      if (floatingHeight > 0) {
        document.body.style.setProperty('--cqlp-floating-trial-height', floatingHeight + 'px');
      }
    }

    function syncFloatingState() {
      rafId = 0;
      if (dockedByUser) {
        dockPanel();
        return;
      }

      var rect = slot.getBoundingClientRect();
      if (rect.bottom <= 76) {
        floatPanel();
      } else {
        dockPanel();
      }
    }

    function queueSync() {
      if (!rafId) {
        rafId = window.requestAnimationFrame(syncFloatingState);
      }
    }

    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        dockedByUser = true;
        dockPanel();
      });
    }

    window.addEventListener('scroll', queueSync, { passive: true });
    window.addEventListener('resize', function () {
      if (isFloating) {
        dockPanel();
      }
      queueSync();
    });
    window.addEventListener('pageshow', queueSync);
    syncFloatingState();
  }
})();
