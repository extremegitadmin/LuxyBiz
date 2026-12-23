/* Clean URLs. LuxyUrl.to() turns the old "page?package=x" form into /packages/... and
   LuxyUrl.params() gives the page scripts the same values they used to read from the query string. */
(function (w) {
  'use strict';
  var DB = w.LUXY_DB || { base: '', listing: {}, packages: [] };

  function find(slug) { return DB.packages.filter(function (p) { return p.slug === slug; })[0]; }
  function tierBy(p, field, value) { return ((p && p.tiers) || []).filter(function (t) { return t[field] === value; })[0]; }
  function store(slug, data) { try { w.sessionStorage.setItem('luxy.book.' + slug, JSON.stringify(data)); } catch (e) {} }
  function stored(slug) { try { return JSON.parse(w.sessionStorage.getItem('luxy.book.' + slug)) || {}; } catch (e) { return {}; } }

  function to(url) {
    var parts = url.split('?'), page = parts[0], query = new URLSearchParams(parts[1] || '');
    var slug = query.get('package') || query.get('combo'), p = find(slug);
    var listing = { 'travel-packages': 'travel', 'wellness-packages': 'wellness', 'travel-wellness-combos': 'combo' }[page];
    var tier = query.get('tier'), found = tierBy(p, 'key', tier);

    if (listing) return DB.base + '/packages' + (DB.listing[listing] ? '/' + DB.listing[listing] : '');

    if (page === 'booking' && slug) {
      var extra = {};
      query.forEach(function (value, key) { if (key !== 'package' && key !== 'tier') extra[key] = value; });
      store(slug, extra);
      return DB.base + '/booking/' + encodeURIComponent(slug) + (tier ? '/' + (found ? found.slug : tier) : '');
    }

    if (['package-tiers', 'tour-detail', 'wellness-package', 'combo-package'].indexOf(page) > -1) {
      if (!p) return DB.base + '/packages';
      var path = DB.base + '/packages/' + p.category + '/' + p.slug;
      if (page === 'package-tiers') return path + '/tiers';
      return page === 'tour-detail' && found ? path + '/tiers/' + found.slug : path;
    }

    return DB.base + '/' + url;
  }

  function params() {
    var route = w.LUXY_ROUTE || {}, query = new URLSearchParams(w.location.search);
    Object.keys(route).forEach(function (key) { query.set(key, route[key]); });
    if (route.package) {
      var extra = stored(route.package);
      if (/\/booking\//.test(w.location.pathname)) Object.keys(extra).forEach(function (key) { query.set(key, extra[key]); });
      var tier = tierBy(find(route.package), 'slug', route.tier);
      if (tier) query.set('tier', tier.key);
    }
    return query;
  }

  w.LuxyUrl = { to: to, params: params };
})(window);
