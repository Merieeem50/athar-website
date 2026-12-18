(function () {
  'use strict';

  var staticBase = 'backend/public/index.php?route=';
  var slugByName = {
    'مدرسة الأرقم': 'madrasat-alarqam',
    'البناء المنهجي': 'albina-almanhaji',
    'البناء الفكري': 'albina-alfikri',
    'عالم': 'aalim',
    'مدرسة خديجة': 'madrasat-khadija',
    'أكاديمية الجيل الصاعد': 'akademiat-aljil-alsaed',
    'برد اليقين': 'bard-alyaqeen',
    'أكاديمية الحديث': 'akademiat-alhadith',
    'مشروع العمر للمصلحين': 'mashroo-alomr',
    'البناء الميسر': 'albina-almuyassar',
    'سراة المصلحين': 'surat-almuslihin',
    'الأنشطة العامة': 'alanshita-alamma',
    'مواد الشيخ أحمد': 'mawad-alshaikh-ahmad'
  };

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>'"]/g, function (char) {
      return {'&':'&amp;', '<':'&lt;', '>':'&gt;', "'":'&#039;', '"':'&quot;'}[char];
    });
  }

  function apiUrl(route) {
    var base = window.ATHAR_API_BASE || staticBase;
    return base + String(route || '').replace(/^\//, '');
  }

  function apiFetch(route, options) {
    var requestOptions = Object.assign({credentials: 'include'}, options || {});
    return fetch(apiUrl(route), requestOptions).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (data) {
        if (!response.ok) throw new Error(data.error || 'تعذر الاتصال بالخادم');
        window.atharBackendAvailable = true;
        return data;
      });
    });
  }

  function normalizeProgram(row) {
    var fallback = (window.ATHAR_PROGRAMS || []).find(function (item) { return item.name === row.name; }) || {};
    var normalizedSlug = row.slug || slugByName[row.name] || fallback.slug;
    if (row.name && normalizedSlug) slugByName[row.name] = normalizedSlug;
    return Object.assign({}, fallback, {
      id: row.id || fallback.id,
      slug: normalizedSlug,
      name: row.name || fallback.name,
      category: row.category || fallback.category,
      short: row.short_desc || fallback.short || '',
      full: row.full_desc || fallback.full || '',
      color1: row.color_from || fallback.color1,
      color2: row.color_to || fallback.color2,
      is_active: row.is_active == null ? 1 : Number(row.is_active),
      is_featured: row.is_featured == null ? 0 : Number(row.is_featured),
      requires_activity_name: row.requires_activity_name == null ? Boolean(fallback.requires_activity_name) : Number(row.requires_activity_name) === 1,
      requires_material_name: row.requires_material_name == null ? Boolean(fallback.requires_material_name) : Number(row.requires_material_name) === 1,
      requires_track: row.requires_track == null ? Boolean(fallback.requires_track) : Number(row.requires_track) === 1,
      tracks: row.tracks || []
    });
  }

  function normalizeTrace(row, program) {
    return {
      id: 'db-' + row.id,
      dbId: row.id,
      program: program ? program.name : (row.program_name || ''),
      name: row.participant_name || 'مشارك مجهول',
      batch: row.batch || '',
      date: row.submitted_at || '',
      body: row.body || '',
      likes: 0,
      activity: row.activity_name || '',
      material: row.material_name || '',
      track: row.track_name || ''
    };
  }

  window.atharEscapeHtml = escapeHtml;
  window.atharApiFetch = apiFetch;
  window.atharProgramSlug = function (name) { return slugByName[name] || ''; };
  window.atharNormalizeProgram = normalizeProgram;
  window.atharNormalizeTrace = normalizeTrace;

  window.atharLoadPrograms = function () {
    var fallback = (window.ATHAR_PROGRAMS || []).map(normalizeProgram);
    return apiFetch('/programs').then(function (rows) {
      if (!Array.isArray(rows) || !rows.length) return fallback;
      return rows.map(normalizeProgram);
    }).catch(function () { return fallback; });
  };

  window.atharLoadProgram = function (slug, fallbackProgram) {
    return apiFetch('/programs/' + encodeURIComponent(slug)).then(function (row) {
      return normalizeProgram(row);
    }).catch(function () { return fallbackProgram; });
  };

  window.atharLoadProgramTraces = function (program) {
    if (!program || !program.slug) return Promise.resolve([]);
    return apiFetch('/programs/' + encodeURIComponent(program.slug) + '/traces').then(function (rows) {
      return Array.isArray(rows) ? rows.map(function (row) { return normalizeTrace(row, program); }) : [];
    }).catch(function () { return []; });
  };

  window.atharLoadApprovedTraces = function () {
    return window.atharLoadPrograms().then(function (programs) {
      return Promise.all(programs.map(function (program) {
        return window.atharLoadProgramTraces(program);
      })).then(function (groups) {
        return groups.reduce(function (all, group) { return all.concat(group); }, []);
      });
    });
  };
}());
