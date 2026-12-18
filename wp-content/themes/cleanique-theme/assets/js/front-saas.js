/**
 * Cleanique Laundry — SaaS Front Page Interactions
 */
(function () {
  'use strict';

  document.documentElement.classList.add('cqlp-js');

  var header = document.querySelector('[data-sticky-header]');
  var brand = document.querySelector('[data-page-brand]');
  var backTop = document.querySelector('[data-back-top]');
  var toggleBtn = document.getElementById('cqlp-menu-toggle');
  var drawer = document.getElementById('cqlp-drawer');
  var motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
  var motionTopInset = 72;
  var motionBottomInset = 36;
  var sectionTypingThreshold = 0.55;
  var progressBar = null;

  if (document.body && document.body.classList.contains('home') && !motionPreference.matches) {
    progressBar = document.createElement('div');
    progressBar.className = 'cqlp-scroll-progress';
    progressBar.setAttribute('aria-hidden', 'true');
    document.body.prepend(progressBar);
  }

  if (header && backTop) {
    var scrollFrame = 0;
    var scrollRoot = document.scrollingElement || document.documentElement;

    function syncScrollControls() {
      scrollFrame = 0;
      var offset = Math.max(0, window.scrollY);
      var range = scrollRoot.scrollHeight - scrollRoot.clientHeight;
      var progress = range > 0 ? Math.min(1, offset / range) : 0;
      var remaining = range > 0 ? 100 * (1 - progress) : 100;
      header.classList.toggle('is-floating', offset > 0);
      backTop.classList.toggle('is-visible', offset >= 420);
      backTop.style.setProperty('--cqlp-scroll-offset', remaining.toFixed(2));
      if (progressBar) {
        progressBar.style.setProperty('--cqlp-scroll-progress', progress.toFixed(4));
        progressBar.classList.toggle('is-active', offset > 24);
      }
    }

    function queueScrollControls() {
      if (!scrollFrame) scrollFrame = window.requestAnimationFrame(syncScrollControls);
    }

    syncScrollControls();
    window.addEventListener('scroll', queueScrollControls, { passive: true });
    window.addEventListener('resize', queueScrollControls);
    window.addEventListener('pageshow', queueScrollControls);
    if ('ResizeObserver' in window) {
      new ResizeObserver(queueScrollControls).observe(document.body);
    }
  }

  if (backTop && brand) {
    backTop.addEventListener('click', function (event) {
      if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      if (window.location.hash) {
        window.history.replaceState(window.history.state, '', backTop.hash);
      }
      brand.focus({ preventScroll: true });
      window.scrollTo({ top: 0 });
    });
  }

  if (toggleBtn && drawer && typeof drawer.showModal === 'function') {
    var desktopNav = window.matchMedia('(min-width: 961px)');

    toggleBtn.addEventListener('click', function () {
      if (drawer.open) return;
      // WebKit does not focus the trigger on tap before the dialog takes focus.
      toggleBtn.focus({ preventScroll: true });
      drawer.showModal();
      toggleBtn.setAttribute('aria-expanded', 'true');
      document.body.classList.add('cqlp-drawer-open');
    });

    drawer.addEventListener('click', function (event) {
      if (event.target === drawer || event.target.closest('[data-cqlp-close]')) {
        drawer.close();
      }
    });

    drawer.addEventListener('close', function () {
      toggleBtn.setAttribute('aria-expanded', 'false');
      document.body.classList.remove('cqlp-drawer-open');
    });

    desktopNav.addEventListener('change', function (event) {
      if (event.matches && drawer.open) {
        drawer.close();
        if (brand) brand.focus({ preventScroll: true });
      }
    });
  }

  var searchToggle = document.getElementById('cqlp-search-toggle');
  var searchDialog = document.getElementById('cqlp-search-dialog');
  var searchInput = document.getElementById('cqlp-search-input');
  var searchResults = document.getElementById('cqlp-search-results');
  var searchQuick = document.getElementById('cqlp-search-quick');
  if (searchDialog && typeof searchDialog.showModal === 'function') {
    var searchApi = searchDialog.getAttribute('data-search-api') || '';
    var searchHome = searchDialog.getAttribute('data-search-home') || '/';
    var searchTimer = 0;
    var searchController = null;
    var htmlDecoder = document.createElement('textarea');

    function decodeHtmlText(str) {
      htmlDecoder.innerHTML = str || '';
      return htmlDecoder.value;
    }

    function openSearchPanel() {
      if (drawer && drawer.open) drawer.close();
      if (searchDialog.open) return;
      searchDialog.showModal();
      if (searchToggle) searchToggle.setAttribute('aria-expanded', 'true');
      document.body.classList.add('cqlp-drawer-open');
      if (searchInput) {
        searchInput.focus();
        searchInput.select();
      }
    }

    function clearSearchResults() {
      if (!searchResults || !searchQuick) return;
      searchResults.replaceChildren();
      searchResults.hidden = true;
      searchQuick.hidden = false;
    }

    function renderSearchResults(query, items) {
      if (!searchResults || !searchQuick) return;
      searchResults.replaceChildren();
      searchQuick.hidden = true;
      searchResults.hidden = false;

      var label = document.createElement('p');
      label.className = 'cqlp-search-group-label';
      label.textContent = items.length ? 'Hasil Pencarian' : 'Tidak Ada Hasil Cepat';
      searchResults.appendChild(label);

      if (!items.length) {
        var empty = document.createElement('p');
        empty.className = 'cqlp-search-empty-inline';
        empty.textContent = 'Tidak ada kecocokan untuk "' + query + '". Tekan Enter untuk melihat semua hasil.';
        searchResults.appendChild(empty);
        return;
      }

      var list = document.createElement('div');
      list.className = 'cqlp-search-result-list';
      items.forEach(function (item) {
        var href = typeof item.url === 'string' && /^https?:|^\/(?!\/)/i.test(item.url) ? item.url : '';
        if (!href) return;
        var link = document.createElement('a');
        link.className = 'cqlp-search-result-item';
        link.href = href;

        var title = document.createElement('span');
        title.className = 'cqlp-search-result-title';
        title.textContent = decodeHtmlText(item.title || '');

        var badge = document.createElement('span');
        badge.className = 'cqlp-search-result-type';
        var sub = item.subtype || item.type || '';
        badge.textContent = sub === 'page' ? 'Halaman' : (sub === 'kemitraan' ? 'Kemitraan' : 'Artikel');

        link.append(title, badge);
        list.appendChild(link);
      });
      searchResults.appendChild(list);

      var allLink = document.createElement('a');
      allLink.className = 'cqlp-search-all-link';
      allLink.href = searchHome + (searchHome.indexOf('?') === -1 ? '?s=' : '&s=') + encodeURIComponent(query);
      allLink.textContent = 'Lihat semua hasil untuk "' + query + '" →';
      searchResults.appendChild(allLink);
    }

    if (searchToggle) {
      searchToggle.addEventListener('click', openSearchPanel);
    }

    document.querySelectorAll('[data-cqlp-open-search]').forEach(function (trigger) {
      trigger.addEventListener('click', openSearchPanel);
    });

    searchDialog.addEventListener('click', function (event) {
      if (event.target === searchDialog || event.target.closest('[data-cqlp-search-close]')) {
        searchDialog.close();
      }
    });

    searchDialog.addEventListener('close', function () {
      if (searchToggle) searchToggle.setAttribute('aria-expanded', 'false');
      if (!drawer || !drawer.open) {
        document.body.classList.remove('cqlp-drawer-open');
      }
    });

    document.addEventListener('keydown', function (event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        if (searchDialog.open) searchDialog.close();
        else openSearchPanel();
      }
    });

    if (searchInput && searchApi) {
      searchInput.addEventListener('input', function () {
        var q = searchInput.value.trim();
        window.clearTimeout(searchTimer);
        if (searchController) {
          searchController.abort();
          searchController = null;
        }
        if (q.length < 2) {
          clearSearchResults();
          return;
        }
        searchTimer = window.setTimeout(function () {
          searchController = new AbortController();
          var sep = searchApi.indexOf('?') === -1 ? '?' : '&';
          fetch(searchApi + sep + 'search=' + encodeURIComponent(q) + '&per_page=6', {
            signal: searchController.signal,
            headers: { Accept: 'application/json' },
          })
            .then(function (res) { return res.ok ? res.json() : []; })
            .then(function (data) {
              renderSearchResults(q, Array.isArray(data) ? data : []);
            })
            .catch(function (err) {
              if (err && err.name === 'AbortError') return;
              clearSearchResults();
            });
        }, 220);
      });
    }
  }

  function prepareTyping(node, parts) {
    Array.from(node.childNodes).forEach(function (child) {
      if (child.nodeType === Node.TEXT_NODE) {
        var fragment = document.createDocumentFragment();
        child.data.split(/(\s+)/).forEach(function (word) {
          if (!word.trim()) {
            fragment.append(word);
            return;
          }

          var wrapper = document.createElement('span');
          var letters = document.createElement('span');
          wrapper.className = 'cqlp-typing-word';
          letters.textContent = word;
          wrapper.append(letters);
          fragment.append(wrapper);
          parts.push({ element: wrapper, length: Array.from(word).length });
        });
        child.replaceWith(fragment);
        return;
      }

      if (child.nodeType !== Node.ELEMENT_NODE || child.hasAttribute('data-typewriter-lead')) return;

      if (child.getAttribute('aria-hidden') === 'true') {
        child.classList.add('cqlp-typing-icon');
        parts.push({ element: child, length: 0 });
        return;
      }

      prepareTyping(child, parts);
    });
  }

  function setupTypewriter(title, watchViewport) {
    var copy = title.querySelector('[data-typewriter-copy]');
    var sequence = title.closest('[data-typewriter-sequence], .cqlp-pain-panel');
    if (!copy || !sequence) return null;

    var painPanel = title.closest('.cqlp-pain-panel');
    var isHero = title.tagName === 'H1';
    var visual = null;
    var frame = 0;
    var complete = false;
    var waiting = [];
    var stopWatching;

    function finishTyping() {
      if (complete) return;
      complete = true;
      stopWatching();
      if (frame) window.cancelAnimationFrame(frame);
      frame = 0;
      title.classList.remove('is-typing');
      if (visual) visual.remove();
      visual = null;
      sequence.classList.remove('is-awaiting-type');
      waiting.forEach(function (reveal) { reveal(); });
      waiting = [];
    }

    function startTyping() {
      if (complete || visual) return;
      if (motionPreference.matches) {
        finishTyping();
        return;
      }

      visual = copy.cloneNode(true);
      visual.removeAttribute('data-typewriter-copy');
      visual.classList.add('cqlp-typing-visual');
      visual.setAttribute('aria-hidden', 'true');

      var parts = [];
      prepareTyping(visual, parts);
      var totalLength = parts.reduce(function (length, part) { return length + part.length; }, 0);
      if (!totalLength) {
        finishTyping();
        return;
      }
      sequence.classList.add('is-awaiting-type');
      if (painPanel) painPanel.classList.add('is-active');

      // The visual copy reserves every word's space while the original heading stays accessible.
      title.append(visual);
      title.classList.add('is-typing');

      var duration = Math.min(1760, Math.max(900, totalLength * 22));
      var index = 0;
      var revealedLength = 0;
      var startTime = performance.now();

      function typeFrame(now) {
        var progress = Math.max(0, Math.floor(totalLength * (now - startTime) / duration));
        if (progress >= totalLength || motionPreference.matches) {
          finishTyping();
          return;
        }

        while (index < parts.length && progress >= revealedLength + parts[index].length) {
          var completed = parts[index];
          completed.element.classList.remove('is-caret');
          completed.element.style.removeProperty('--cqlp-typed');
          completed.element.classList.add('is-typed');
          revealedLength += completed.length;
          index += 1;
        }

        var part = parts[index];
        part.element.classList.add('is-caret');
        part.element.style.setProperty('--cqlp-typed', (progress - revealedLength) * 100 / part.length + '%');
        frame = window.requestAnimationFrame(typeFrame);
      }

      frame = window.requestAnimationFrame(typeFrame);
    }

    function waitForHeading(reveal) {
      if (complete) {
        reveal();
        return;
      }
      waiting.push(reveal);
      if (visual) return;

      var bounds = title.getBoundingClientRect();
      var visibleHeight = Math.min(bounds.bottom, window.innerHeight - motionBottomInset) - Math.max(bounds.top, motionTopInset);
      if (visibleHeight > 0 && (isHero || visibleHeight >= bounds.height * sectionTypingThreshold)) {
        startTyping();
      } else {
        // A deep link or fast scroll can land on the cards after skipping the heading.
        finishTyping();
      }
    }

    stopWatching = watchViewport(title, startTyping, finishTyping, isHero ? 0 : sectionTypingThreshold);
    return { element: sequence, wait: waitForHeading, finish: finishTyping };
  }

  var motionStage = document.querySelector('[data-motion-stage]');

  if ('IntersectionObserver' in window) {
    var viewportEffects = new Map();
    var enterObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        var effects = viewportEffects.get(entry.target);
        if (!effects || !entry.isIntersecting) return;
        Array.from(effects).forEach(function (effect) {
          if (entry.intersectionRatio < effect.threshold || effect.active) return;
          effect.active = true;
          if (!effect.leave) effect.stop();
          effect.enter();
        });
      });
    }, { threshold: [0, sectionTypingThreshold], rootMargin: '-' + motionTopInset + 'px 0px -' + motionBottomInset + 'px 0px' });

    var leaveObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        var effects = viewportEffects.get(entry.target);
        if (!effects || entry.isIntersecting) return;
        Array.from(effects).forEach(function (effect) {
          if (!effect.active || !effect.leave) return;
          effect.active = false;
          effect.leave();
        });
      });
    });

    function watchViewport(target, enter, leave, threshold) {
      var effects = viewportEffects.get(target);
      if (!effects) {
        effects = new Set();
        viewportEffects.set(target, effects);
      }
      var hadAny = effects.size > 0;
      var hadLeave = Array.from(effects).some(function (item) { return Boolean(item.leave); });
      var effect = {
        enter: enter,
        leave: leave,
        threshold: threshold || 0,
        active: false,
        stop: stop
      };

      function stop() {
        if (!effects.delete(effect)) return;
        if (!effects.size) {
          enterObserver.unobserve(target);
          leaveObserver.unobserve(target);
          viewportEffects.delete(target);
          return;
        }
        var hasLeave = Array.from(effects).some(function (item) { return Boolean(item.leave); });
        if (!hasLeave) {
          leaveObserver.unobserve(target);
        }
      }

      effects.add(effect);
      if (!hadAny) enterObserver.observe(target);
      if (leave && !hadLeave) leaveObserver.observe(target);
      return stop;
    }

    var landing = document.querySelector('body.home .cqlp-main');
    if (landing && !motionPreference.matches) {
      var sequences = new Map();
      landing.querySelectorAll('[data-typewriter]').forEach(function (title) {
        var sequence = setupTypewriter(title, watchViewport);
        if (sequence) sequences.set(sequence.element, sequence);
      });

      var staggerGroups = new Map();
      var revealCallbacks = [];
      var revealTargets = landing.querySelectorAll([
        '[data-reveal]:not(.cqlp-faq-list)',
        '[data-after-typing]:not(.cqlp-benefits-bento, .cqlp-steps-grid)',
        '.cqlp-story-head', '.cqlp-story-portrait', '.cqlp-story-next',
        '.cqlp-benefits-head',
        '.cqlp-pain-grid > div', '.cqlp-story-card', '.cqlp-benefit-tile', '.cqlp-step-card',
        '.cqlp-ecosystem-item', '.cqlp-pricing-card', '.cqlp-faq-item'
      ].join(','));

      revealTargets.forEach(function (element) {
        if (element.classList.contains('cqlp-reveal')) return;
        var sequence = sequences.get(element.closest('[data-typewriter-sequence], .cqlp-pain-panel'));
        var index = staggerGroups.get(element.parentElement) || 0;
        staggerGroups.set(element.parentElement, index + 1);
        if (index) element.style.setProperty('--cqlp-reveal-delay', Math.min(index, 5) * 75 + 'ms');
        element.classList.add('cqlp-reveal');
        var stop;

        function reveal() {
          stop();
          element.classList.add('is-visible');
        }
        revealCallbacks.push(reveal);

        stop = watchViewport(element, function () {
          if (sequence) sequence.wait(reveal);
          else reveal();
        });
        element.addEventListener('focusin', function () {
          if (sequence) sequence.finish();
          reveal();
        }, { once: true });
      });

      landing.querySelectorAll('.cqlp-bubble-scene').forEach(function (scene) {
        scene.classList.add('is-bubble-paused');
        watchViewport(scene, function () {
          scene.classList.remove('is-bubble-paused');
        }, function () {
          scene.classList.add('is-bubble-paused');
        });
      });

      landing.querySelectorAll('.cqlp-testimonial-stage').forEach(function (stage) {
        stage.classList.add('is-marquee-paused');
        watchViewport(stage, function () {
          stage.classList.remove('is-marquee-paused');
        }, function () {
          stage.classList.add('is-marquee-paused');
        });
      });

      motionPreference.addEventListener('change', function (event) {
        if (!event.matches) return;
        if (progressBar) progressBar.remove();
        sequences.forEach(function (sequence) { sequence.finish(); });
        revealCallbacks.forEach(function (reveal) { reveal(); });
      });
    }

    var story = document.querySelector('[data-laundry-story]');
    var storyScene = story && story.querySelector('[data-story-trigger]');
    if (storyScene) {
      watchViewport(storyScene, function () {
        story.classList.add('is-unfolded');
      }, function () {
        story.classList.remove('is-unfolded');
      });
    }

    if (motionStage) {
      motionStage.classList.add('is-motion-managed');
      watchViewport(motionStage, function () {
        motionStage.classList.add('is-motion-visible');
      }, function () {
        motionStage.classList.remove('is-motion-visible');
      });
    }
  }

  // Subtle pointer parallax on the hero motion stage (fine pointers only).
  var finePointer = window.matchMedia('(pointer: fine)').matches;

  if (motionStage && finePointer) {
    var rafId = 0;
    var targetX = 0;
    var targetY = 0;

    function applyParallax() {
      rafId = 0;
      motionStage.style.setProperty('--mx', targetX.toFixed(2) + 'px');
      motionStage.style.setProperty('--my', targetY.toFixed(2) + 'px');
    }

    motionStage.addEventListener('mousemove', function (event) {
      if (motionPreference.matches) return;
      var rect = motionStage.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      var normX = (event.clientX - rect.left) / rect.width - 0.5;
      var normY = (event.clientY - rect.top) / rect.height - 0.5;
      targetX = normX * 14;
      targetY = normY * 14;
      if (!rafId) {
        rafId = window.requestAnimationFrame(applyParallax);
      }
    });

    motionStage.addEventListener('mouseleave', function () {
      targetX = 0;
      targetY = 0;
      if (!rafId) {
        rafId = window.requestAnimationFrame(applyParallax);
      }
    });
  }
})();
