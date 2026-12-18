// أثر — Shared front-end behaviour
document.addEventListener('DOMContentLoaded', function () {

  /* Subtle hero parallax that follows the pointer */
  var hero = document.querySelector('.hero');
  if (hero) {
    var heroArt = hero.querySelector('.hero-art');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduceMotion) {
      hero.addEventListener('pointermove', function (event) {
        var rect = hero.getBoundingClientRect();
        var px = Math.max(0, Math.min(1, (event.clientX - rect.left) / rect.width));
        var py = Math.max(0, Math.min(1, (event.clientY - rect.top) / rect.height));
        hero.style.setProperty('--hero-x', (49.25 + px * 1.5) + '%');
        hero.style.setProperty('--hero-y', (49.25 + py * 1.5) + '%');
        hero.style.setProperty('--spot-x', (px * 100) + '%');
        hero.style.setProperty('--spot-y', (py * 100) + '%');
        if (heroArt) {
          heroArt.style.setProperty('--art-rx', ((0.5 - py) * 3) + 'deg');
          heroArt.style.setProperty('--art-ry', ((px - 0.5) * 3) + 'deg');
          heroArt.style.setProperty('--art-x', ((px - 0.5) * 8) + 'px');
          heroArt.style.setProperty('--art-y', ((py - 0.5) * 8) + 'px');
        }
      });
      hero.addEventListener('pointerleave', function () {
        hero.style.setProperty('--hero-x', '50%');
        hero.style.setProperty('--hero-y', '50%');
        hero.style.setProperty('--spot-x', '68%');
        hero.style.setProperty('--spot-y', '42%');
        if (heroArt) {
          heroArt.style.setProperty('--art-rx', '0deg');
          heroArt.style.setProperty('--art-ry', '0deg');
          heroArt.style.setProperty('--art-x', '0px');
          heroArt.style.setProperty('--art-y', '0px');
        }
      });
    }
  }

  /* Header shadow/blur on scroll */
  var header = document.querySelector('.site-header');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('is-scrolled', window.scrollY > 8);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* Mobile nav toggle */
  var navToggle = document.querySelector('.nav-toggle');
  var navMain = document.querySelector('.nav-main');
  if (navToggle && navMain) {
    navToggle.addEventListener('click', function () {
      navMain.classList.toggle('open-mobile');
    });
  }

  /* Scroll reveal */
  var revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          io.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    revealEls.forEach(function (el) { io.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('in-view'); });
  }

  /* Program logo fallback: try the usual folders, then show the first letter */
  window.atharLogoFallback = window.atharLogoFallback || function (img) {
    var tries = Number(img.dataset.tries || 0);
    var orig = img.dataset.orig || img.getAttribute('src') || '';
    img.dataset.orig = orig;
    var file = orig.split('?')[0].split('/').pop();
    var alts = ['assets/images/' + file, 'images/' + file];
    if (file && tries < alts.length) { img.dataset.tries = tries + 1; img.src = alts[tries]; return; }
    img.onerror = null;
    var shell = img.parentNode;
    var name = img.getAttribute('data-name') || '';
    shell.classList.add('is-fallback');
    shell.textContent = name.trim().charAt(0) || 'أ';
  };

  /* Automatic looping program carousel (home page) */
  var track = document.querySelector('.strip-track');
  if (track) {
    var programCarouselPaused = false;
    track.addEventListener('mouseenter', function () { programCarouselPaused = true; });
    track.addEventListener('mouseleave', function () { programCarouselPaused = false; });
    track.addEventListener('focusin', function () { programCarouselPaused = true; });
    track.addEventListener('focusout', function (event) {
      if (!track.contains(event.relatedTarget)) programCarouselPaused = false;
    });
    track.addEventListener('touchstart', function () { programCarouselPaused = true; }, { passive: true });
    track.addEventListener('touchend', function () {
      window.setTimeout(function () { programCarouselPaused = false; }, 1200);
    }, { passive: true });
    function prepareProgramCard(card) {
      var description = card.querySelector('.program-card-desc');
      var toggle = card.querySelector('.program-read-more');
      if (!description || !toggle) return;
      var measure = description.cloneNode(true);
      var descriptionStyle = getComputedStyle(description);
      measure.classList.remove('is-expanded');
      measure.style.cssText = 'position:fixed;left:-10000px;top:0;width:' + description.clientWidth + 'px;height:auto;min-height:0;max-height:none;overflow:visible;display:block;flex:none;-webkit-line-clamp:unset;line-clamp:unset;visibility:hidden;line-height:' + descriptionStyle.lineHeight + ';';
      document.body.appendChild(measure);
      var exceedsClamp = measure.getBoundingClientRect().height > description.clientHeight + 2;
      measure.remove();
      toggle.style.visibility = exceedsClamp ? 'visible' : 'hidden';
      toggle.tabIndex = exceedsClamp ? 0 : -1;
      toggle.setAttribute('aria-hidden', String(!exceedsClamp));
    }
    function prepareProgramCards(root) {
      root.querySelectorAll('.program-card').forEach(prepareProgramCard);
    }
    prepareProgramCards(track);
    track.addEventListener('click', function (event) {
      var toggle = event.target.closest('.program-read-more');
      if (!toggle) return;
      var card = toggle.closest('.program-card');
      var description = card && card.querySelector('.program-card-desc');
      if (!description) return;
      var expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));
      description.classList.toggle('is-expanded', !expanded);
      toggle.textContent = expanded ? 'اقرأ المزيد' : 'إخفاء';
    });
    /* ---- Arrows + smooth auto-advance (native scroll, RTL-aware) ---- */
    var stripWrap = track.closest('.programs-strip');
    var stripPrev = stripWrap && stripWrap.querySelector('.strip-arrow.prev');
    var stripNext = stripWrap && stripWrap.querySelector('.strip-arrow.next');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var scrollMode = reduceMotion ? 'auto' : 'smooth';
    var manualUntil = 0;
    function stripSign() { return getComputedStyle(track).direction === 'rtl' ? -1 : 1; }
    function stripStep() {
      var card = track.querySelector('.program-card');
      if (!card) return 0;
      var cs = getComputedStyle(track);
      var gap = Number.parseFloat(cs.columnGap || cs.gap) || 0;
      return card.getBoundingClientRect().width + gap;
    }
    function stripMax() { return track.scrollWidth - track.clientWidth; }
    function stripAtStart() { return Math.abs(track.scrollLeft) <= 2; }
    function stripAtEnd() { return Math.abs(track.scrollLeft) >= stripMax() - 2; }
    function stripGo(direction) {
      track.scrollBy({ left: stripSign() * direction * stripStep(), behavior: scrollMode });
    }
    function updateStripArrows() {
      var scrollable = stripMax() > 4;
      if (stripPrev) { stripPrev.disabled = !scrollable || stripAtStart(); stripPrev.style.display = scrollable ? '' : 'none'; }
      if (stripNext) { stripNext.disabled = !scrollable || stripAtEnd();   stripNext.style.display = scrollable ? '' : 'none'; }
    }
    if (stripPrev) stripPrev.addEventListener('click', function () { manualUntil = Date.now() + 8000; stripGo(-1); });
    if (stripNext) stripNext.addEventListener('click', function () { manualUntil = Date.now() + 8000; stripGo(1); });
    track.addEventListener('scroll', updateStripArrows, { passive: true });
    track.addEventListener('wheel', function () { manualUntil = Date.now() + 8000; }, { passive: true });
    window.addEventListener('resize', updateStripArrows);
    updateStripArrows();
    window.setInterval(function () {
      if (document.hidden || programCarouselPaused || Date.now() < manualUntil || track.children.length < 2 || stripMax() <= 4) return;
      if (track.querySelector('.program-read-more[aria-expanded="true"]')) return;
      if (stripAtEnd()) track.scrollTo({ left: 0, behavior: scrollMode });   // عودة سلسة للبداية
      else stripGo(1);
    }, 4000);
  }

  /* Home program strip: use active/featured programs when the database is online */
  if (track && window.atharLoadPrograms) {
    window.atharLoadPrograms().then(function (programs) {
      if (!window.atharBackendAvailable || !programs.length) return;
      var visiblePrograms = programs.filter(function (program) { return Number(program.is_active) !== 0; });
      var featuredPrograms = visiblePrograms.filter(function (program) { return Number(program.is_featured) === 1; });
      var cards = (featuredPrograms.length ? featuredPrograms : visiblePrograms).slice(0, 6);
      if (!cards.length) return;
      var esc = window.atharEscapeHtml || function (value) { return String(value || ''); };
      track.innerHTML = cards.map(function (program) {
        var logo = program.logo || 'assets/images/logo_athar.png';
        return '<div class="card-athar program-card"><div class="logo program-logo-shell"><img src="' + esc(logo) + '" alt="شعار ' + esc(program.name) + '" class="program-logo-img" data-name="' + esc(program.name) + '" onerror="atharLogoFallback(this)"></div><h3>' + esc(program.name) + '</h3><p class="program-card-desc">' + esc(program.short) + '</p><button type="button" class="program-read-more" aria-expanded="false" aria-hidden="true" tabindex="-1">اقرأ المزيد</button><a href="program.html?p=' + encodeURIComponent(program.name) + '" class="btn-athar btn-outline btn-sm">عرض الآثار</a></div>';
      }).join('');
      prepareProgramCards(track);
      track.dispatchEvent(new Event('scroll'));
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { prepareProgramCards(track); });
    });
  }

  /* Animated stat counters */
  var stats = document.querySelectorAll('.stat-num[data-count]');
  if (stats.length && 'IntersectionObserver' in window) {
    var counted = new WeakSet();
    var statsIo = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting && !counted.has(entry.target)) {
          counted.add(entry.target);
          animateCount(entry.target);
        }
      });
    }, { threshold: 0.4 });
    stats.forEach(function (el) { statsIo.observe(el); });
  }
  function animateCount(el) {
    var target = parseInt(el.getAttribute('data-count'), 10);
    var suffix = el.getAttribute('data-suffix') || '';
    var duration = 1400;
    var start = null;
    function step(ts) {
      if (!start) start = ts;
      var progress = Math.min((ts - start) / duration, 1);
      var eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.floor(eased * target).toLocaleString('ar') + suffix;
      if (progress < 1) requestAnimationFrame(step);
      else el.textContent = target.toLocaleString('ar') + suffix;
    }
    requestAnimationFrame(step);
  }

  /* Share form: conditional fields + real API submit with static fallback */
  var programSelect = document.querySelector('#programSelect');
  if (programSelect) {
    var activityField = document.querySelector('#activityField');
    var materialField = document.querySelector('#materialField');
    var trackField = document.querySelector('#trackField');
    var conditionalInputs = {
      'الأنشطة العامة': { field: activityField, input: document.querySelector('#activityName'), requiredKey: 'requiresActivityName' },
      'مواد الشيخ أحمد': { field: materialField, input: document.querySelector('#materialName'), requiredKey: 'requiresMaterialName' },
      'أكاديمية الجيل الصاعد': { field: trackField, input: document.querySelector('#trackSelect'), requiredKey: 'requiresTrack' }
    };
    var updateConditional = function () {
      var val = programSelect.value;
      [activityField, materialField, trackField].forEach(function (f) { if (f) f.classList.remove('show'); });
      Object.keys(conditionalInputs).forEach(function (programName) {
        var config = conditionalInputs[programName];
        if (!config.field || !config.input) return;
        var visible = val === programName;
        var option = programSelect.options[programSelect.selectedIndex];
        var isRequired = visible && option && option.dataset[config.requiredKey] === '1';
        config.field.classList.toggle('show', visible);
        config.input.required = Boolean(isRequired);
        var mark = config.field.querySelector('.required-mark');
        if (mark) mark.hidden = !isRequired;
      });
    };
    programSelect.addEventListener('change', updateConditional);
    updateConditional();

    var shareForm = document.querySelector('#shareForm');
    var successBox = document.querySelector('#successBox');
    var shareReview = document.querySelector('#shareReview');
    var reviewList = document.querySelector('#reviewList');
    var confirmShare = document.querySelector('#confirmShare');
    var backToEdit = document.querySelector('#backToEdit');
    var formStep = document.querySelector('.share-form-head .form-step');
    var shareSteps = document.querySelectorAll('.share-step');
    var setShareStep = function (step) {
      if (formStep) formStep.textContent = step === 3 ? 'تم الإرسال بنجاح' : ('الخطوة ' + (step === 1 ? '١' : '٢') + ' من ٢');
      shareSteps.forEach(function (item, index) {
        item.classList.toggle('active', index < step);
      });
    };
    if (shareForm && successBox && shareReview && reviewList && confirmShare && backToEdit) {
      var getSharePayload = function () {
        return {
          program_slug: window.atharProgramSlug ? window.atharProgramSlug(programSelect.value) : '',
          participant_name: (document.querySelector('#fullName') || {}).value || '',
          batch: 'الدفعة ' + (document.querySelector('#batch') || {}).value,
          body: (document.querySelector('#traceBody') || {}).value || '',
          activity_name: (document.querySelector('#activityName') || {}).value || '',
          material_name: (document.querySelector('#materialName') || {}).value || '',
          track_name: (document.querySelector('#trackSelect') || {}).value || ''
        };
      };
      var showReviewValue = function (label, value) {
        var term = document.createElement('dt');
        var description = document.createElement('dd');
        term.textContent = label;
        description.textContent = value;
        reviewList.appendChild(term);
        reviewList.appendChild(description);
      };
      var showReview = function (payload) {
        reviewList.replaceChildren();
        showReviewValue('الاسم', payload.participant_name.trim() || 'مشارك دون اسم');
        showReviewValue('البرنامج', programSelect.value);
        if (payload.activity_name.trim()) showReviewValue('اسم النشاط', payload.activity_name.trim());
        if (payload.material_name.trim()) showReviewValue('اسم المادة', payload.material_name.trim());
        if (payload.track_name.trim()) showReviewValue('المسار', payload.track_name.trim());
        showReviewValue('رقم الدفعة', payload.batch);
        showReviewValue('الأثر', payload.body.trim());
        shareForm.hidden = true;
        shareReview.hidden = false;
        setShareStep(2);
        shareReview.scrollIntoView({ behavior: 'smooth', block: 'center' });
      };
      shareForm.addEventListener('submit', function (e) {
        e.preventDefault();
        showReview(getSharePayload());
      });
      backToEdit.addEventListener('click', function () {
        shareReview.hidden = true;
        shareForm.hidden = false;
        setShareStep(1);
      });
      confirmShare.addEventListener('click', function () {
        var payload = getSharePayload();
        if (!payload.program_slug || !window.atharApiFetch) {
          showShareError('تعذر الاتصال بالخادم، حاول مرة أخرى.');
          return;
        }
        confirmShare.disabled = true;
        confirmShare.textContent = 'جارٍ الإرسال...';
        window.atharApiFetch('/traces', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        }).then(function () {
          showShareSuccess();
        }).catch(function (error) {
          confirmShare.disabled = false;
          confirmShare.textContent = 'تأكيد الإرسال';
          showShareError(error.message || 'تعذر إرسال الأثر، حاول مرة أخرى.');
        });
      });
      function showShareError(message) {
        var errorBox = shareReview.querySelector('.share-error');
        if (!errorBox) {
          errorBox = document.createElement('p');
          errorBox.className = 'share-error';
          shareReview.insertBefore(errorBox, reviewList);
        }
        errorBox.textContent = message;
      }
      function showShareSuccess() {
        shareForm.reset();
        updateConditional();
        shareForm.hidden = true;
        shareReview.hidden = true;
        successBox.hidden = false;
        successBox.classList.add('show');
        setShareStep(3);
        successBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  }

  /* Show only the year of a trace (drop day, month and time) */
  function traceYear(value) {
    if (!value) return '';
    var text = String(value).replace(/[\u0660-\u0669]/g, function (d) { return String(d.charCodeAt(0) - 0x0660); })
                            .replace(/[\u06F0-\u06F9]/g, function (d) { return String(d.charCodeAt(0) - 0x06F0); });
    var match = text.match(/(?:19|20)\d{2}/);
    if (match) return match[0];
    var parsed = new Date(value);
    return isNaN(parsed.getTime()) ? '' : String(parsed.getFullYear());
  }
  window.atharTraceYear = traceYear;

  /* Dynamic traces on home page */
  function buildTraceCard(trace) {
    var program = ATHAR_PROGRAMS.find(function (p) { return p.name === trace.program; }) || ATHAR_PROGRAMS[0];
    var card = document.createElement('article');
    card.className = 'home-trace-slide';
    var comments = getTraceComments(trace.id);
    var liked = isLiked(trace.id);
    var likes = Number(trace.likes || 0);
    var traceUrl = 'program.html?p=' + encodeURIComponent(program.name) + '#' + trace.id;
    var cardHtml =
      '<article class="card-athar trace-card" id="' + trace.id + '" data-trace-url="' + traceUrl + '">' +
        '<div class="trace-card-inner">' +
          '<div class="meta"><span class="chip">' + (program.name || trace.program) + '</span><span class="chip">' + (trace.batch || '') + '</span></div>' +
          '<div class="trace-card-main">' +
            '<p class="body trace-text">' + (trace.body || '') + '</p>' +
            '<button class="read-more-toggle" type="button" aria-expanded="false"><span class="toggle-icon">↵</span><span class="read-text">اقرأ المزيد</span></button>' +
          '</div>' +
          '<div class="who"><div class="avatar">' + (trace.name || 'م').trim().charAt(0) + '</div><div><div class="name">' + (trace.name || 'مشارك') + '</div><div class="date">' + traceYear(trace.date) + '</div></div></div>' +
          '<div class="trace-actions">' +
            '<button class="mini-action' + (liked ? ' is-liked' : '') + '" type="button" data-trace-like="' + trace.id + '"><span class="icon">' + (liked ? '♥' : '♡') + '</span><span class="like-count">' + likes + '</span></button>' +
            '<button class="mini-action" type="button" data-trace-comment="' + trace.id + '"><span class="icon">💬</span><span class="comment-count">' + comments.length + '</span></button>' +
          '</div>' +
          '<div class="comments-panel" data-comments-panel="' + trace.id + '">' +
            '<div class="comments-list">' + comments.map(function (c) { return '<div class="comment-item">' + c + '</div>'; }).join('') + '</div>' +
            '<div class="comment-form"><textarea aria-label="اكتب تعليقًا" placeholder="اكتب تعليقًا بسيطًا..."></textarea><div class="comment-actions"><button type="button" data-comment-submit="' + trace.id + '">إضافة</button></div></div>' +
          '</div>' +
        '</div>' +
      '</article>';
    card.innerHTML = cardHtml;
    return card;
  }

  function randomHomeTraces() {
    if (!window.ATHAR_TRACES || !window.ATHAR_TRACES.length) return [];
    var shuffled = window.ATHAR_TRACES.slice();
    for (var i = shuffled.length - 1; i > 0; i--) {
      var j = Math.floor(Math.random() * (i + 1));
      var tmp = shuffled[i];
      shuffled[i] = shuffled[j];
      shuffled[j] = tmp;
    }
    return shuffled.slice(0, 8);
  }

  function getTraceComments(traceId) {
    try {
      var comments = JSON.parse(localStorage.getItem('athar-comments') || '{}');
      return Array.isArray(comments[traceId]) ? comments[traceId] : [];
    } catch (e) {
      return [];
    }
  }

  function setTraceComments(traceId, comments) {
    try {
      var all = JSON.parse(localStorage.getItem('athar-comments') || '{}');
      all[traceId] = comments;
      localStorage.setItem('athar-comments', JSON.stringify(all));
    } catch (e) {
      // ignore browser storage write failures gracefully
    }
  }

  function isLiked(traceId) {
    try {
      var liked = JSON.parse(localStorage.getItem('athar-liked-traces') || '[]');
      return liked.indexOf(traceId) !== -1;
    } catch (e) {
      return false;
    }
  }

  function toggleLike(traceId) {
    try {
      var liked = JSON.parse(localStorage.getItem('athar-liked-traces') || '[]');
      var idx = liked.indexOf(traceId);
      if (idx === -1) {
        liked.push(traceId);
      } else {
        liked.splice(idx, 1);
      }
      localStorage.setItem('athar-liked-traces', JSON.stringify(liked));
    } catch (e) {}
  }

  var homeGrid = document.getElementById('homeTracesGrid');
  var homeTrack = null;
  var homeCarouselPaused = false;
  var homeCarouselTimer = null;
  function renderHomeTraces(traces) {
    if (!homeGrid) return;
    homeTrack = document.createElement('div');
    homeTrack.className = 'home-traces-track';
    traces.forEach(function (trace) {
      var card = buildTraceCard(trace);
      homeTrack.appendChild(card);
      applyReadMoreVisibility(card);
    });
    homeGrid.replaceChildren(homeTrack);
    homeGrid.scrollLeft = 0;
    window.setTimeout(function () { homeGrid.dispatchEvent(new Event('scroll')); }, 50);
    if (!homeCarouselTimer) homeCarouselTimer = window.setInterval(rotateHomeTraces, 4500);
  }
  if (homeGrid && window.ATHAR_TRACES) {
    renderHomeTraces(randomHomeTraces());
    if (window.atharLoadPrograms && window.atharLoadApprovedTraces) {
      window.atharLoadPrograms().then(function (programs) {
        if (programs.length) window.ATHAR_PROGRAMS = programs;
        return window.atharLoadApprovedTraces();
      }).then(function (publishedTraces) {
        if (window.atharBackendAvailable && publishedTraces.length) {
          var combinedTraces = publishedTraces.slice();
          (window.ATHAR_TRACES || []).forEach(function (trace) {
            if (combinedTraces.length < 8 && !combinedTraces.some(function (item) { return item.id === trace.id; })) {
              combinedTraces.push(trace);
            }
          });
          window.ATHAR_TRACES = combinedTraces;
          renderHomeTraces(randomHomeTraces());
        }
      });
    }
  }

  function applyReadMoreVisibility(card) {
    if (!card) return;
    var text = card.querySelector('.trace-text');
    var toggle = card.querySelector('.read-more-toggle');
    if (!text || !toggle) return;
    if (text.scrollHeight > text.clientHeight + 2) {
      toggle.style.display = 'inline-flex';
    } else {
      toggle.style.display = 'none';
    }
  }

  /* ---- Traces carousel: native scroll, RTL-aware, arrows + smooth auto-advance ---- */
  var tracesWrap = homeGrid && homeGrid.closest('.home-traces-wrap');
  var tracesPrev = tracesWrap && tracesWrap.querySelector('.traces-arrow.prev');
  var tracesNext = tracesWrap && tracesWrap.querySelector('.traces-arrow.next');
  var tracesScrollMode = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
  var tracesManualUntil = 0;
  function tracesSign() { return getComputedStyle(homeGrid).direction === 'rtl' ? -1 : 1; }
  function tracesStep() {
    var slide = homeGrid.querySelector('.home-trace-slide');
    if (!slide) return 0;
    var cs = getComputedStyle(homeGrid);
    var gap = Number.parseFloat(cs.columnGap || cs.gap) || 0;
    return slide.getBoundingClientRect().width + gap;
  }
  function tracesMax() { return homeGrid.scrollWidth - homeGrid.clientWidth; }
  function tracesAtStart() { return Math.abs(homeGrid.scrollLeft) <= 2; }
  function tracesAtEnd() { return Math.abs(homeGrid.scrollLeft) >= tracesMax() - 2; }
  function tracesGo(direction) {
    homeGrid.scrollBy({ left: tracesSign() * direction * tracesStep(), behavior: tracesScrollMode });
  }
  function updateTracesArrows() {
    if (!homeGrid) return;
    var scrollable = tracesMax() > 4;
    if (tracesPrev) { tracesPrev.disabled = !scrollable || tracesAtStart(); tracesPrev.style.display = scrollable ? '' : 'none'; }
    if (tracesNext) { tracesNext.disabled = !scrollable || tracesAtEnd();   tracesNext.style.display = scrollable ? '' : 'none'; }
  }
  if (homeGrid) {
    if (tracesPrev) tracesPrev.addEventListener('click', function () { tracesManualUntil = Date.now() + 8000; tracesGo(-1); });
    if (tracesNext) tracesNext.addEventListener('click', function () { tracesManualUntil = Date.now() + 8000; tracesGo(1); });
    homeGrid.addEventListener('scroll', updateTracesArrows, { passive: true });
    homeGrid.addEventListener('wheel', function () { tracesManualUntil = Date.now() + 8000; }, { passive: true });
    window.addEventListener('resize', updateTracesArrows);
    window.setTimeout(updateTracesArrows, 0);
  }

  function rotateHomeTraces() {
    if (!homeGrid || document.hidden || homeCarouselPaused || Date.now() < tracesManualUntil) return;
    if (homeGrid.children.length < 1 || tracesMax() <= 4) return;
    if (homeGrid.querySelector('.trace-text.is-expanded')) return;
    if (tracesAtEnd()) homeGrid.scrollTo({ left: 0, behavior: tracesScrollMode });   // عودة سلسة للبداية
    else tracesGo(1);
  }

  if (homeGrid) {
    homeGrid.addEventListener('mouseenter', function () { homeCarouselPaused = true; });
    homeGrid.addEventListener('mouseleave', function () { homeCarouselPaused = false; });
    homeGrid.addEventListener('touchstart', function () { homeCarouselPaused = true; }, { passive: true });
    homeGrid.addEventListener('touchend', function () {
      window.setTimeout(function () { homeCarouselPaused = false; }, 1200);
    }, { passive: true });
  }

  document.addEventListener('click', function (event) {
    var likeBtn = event.target.closest('[data-trace-like]');
    if (likeBtn) {
      event.stopPropagation();
      var traceId = likeBtn.getAttribute('data-trace-like');
      var trace = (window.ATHAR_TRACES || []).find(function (x) { return x.id === traceId; });
      if (!trace) return;
      toggleLike(traceId);
      var liked = isLiked(traceId);
      likeBtn.classList.toggle('is-liked', liked);
      likeBtn.querySelector('span.icon').textContent = liked ? '♥' : '♡';
      var countNode = likeBtn.querySelector('span.like-count');
      var current = parseInt(countNode.textContent || '0', 10);
      countNode.textContent = String(liked ? current + 1 : Math.max(0, current - 1));
    }

    var commentToggle = event.target.closest('[data-trace-comment]');
    if (commentToggle) {
      event.stopPropagation();
      var panel = commentToggle.closest('.trace-card').querySelector('[data-comments-panel]');
      if (panel) {
        panel.classList.toggle('show');
      }
    }

    var commentSubmit = event.target.closest('[data-comment-submit]');
    if (commentSubmit) {
      event.stopPropagation();
      var card = commentSubmit.closest('.trace-card');
      var traceId = commentSubmit.getAttribute('data-comment-submit');
      var textarea = card.querySelector('textarea');
      var value = (textarea.value || '').trim();
      if (!value) return;
      var comments = getTraceComments(traceId);
      comments.push(value);
      setTraceComments(traceId, comments);
      var commentsList = card.querySelector('.comments-list');
      var commentDiv = document.createElement('div');
      commentDiv.className = 'comment-item';
      commentDiv.textContent = value;
      commentsList.appendChild(commentDiv);
      var countNode = card.querySelector('[data-trace-comment] .comment-count');
      if (countNode) countNode.textContent = String(comments.length);
      textarea.value = '';
    }

    var readToggle = event.target.closest('.read-more-toggle');
    if (readToggle) {
      event.stopPropagation();
      event.preventDefault();
      var card = readToggle.closest('.trace-card');
      var text = card.querySelector('.trace-text');
      if (!text) return;
      var isOpen = readToggle.getAttribute('aria-expanded') === 'true';
      if (isOpen) {
        text.classList.remove('is-expanded');
        readToggle.setAttribute('aria-expanded', 'false');
        readToggle.querySelector('.read-text').textContent = 'اقرأ المزيد';
        readToggle.querySelector('.toggle-icon').textContent = '↵';
      } else {
        text.classList.add('is-expanded');
        readToggle.setAttribute('aria-expanded', 'true');
        readToggle.querySelector('.read-text').textContent = 'إخفاء';
        readToggle.querySelector('.toggle-icon').textContent = '↑';
      }
      if (homeGrid && card && homeGrid.contains(card)) homeCarouselPaused = isOpen;
    }

    var card = event.target.closest('.trace-card');
    if (card && !event.target.closest('button') && !event.target.closest('textarea')) {
      var url = card.getAttribute('data-trace-url');
      if (url) {
        window.location.href = url;
      }
    }
  });

  /* Programs grid filter (all-programs page) */
  var chips = document.querySelectorAll('.filter-chip');
  var gridCards = document.querySelectorAll('[data-category]');
  if (chips.length && gridCards.length) {
    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        chips.forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        var cat = chip.getAttribute('data-filter');
        gridCards.forEach(function (card) {
          var show = cat === 'الكل' || card.getAttribute('data-category') === cat;
          card.style.display = show ? '' : 'none';
        });
      });
    });
  }
});